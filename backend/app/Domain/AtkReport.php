<?php

namespace App\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class AtkReport
{
    private const UNKNOWN_UNIT = 'Unit belum tercatat';

    public function data(int $year): array
    {
        $yearStart=CarbonImmutable::create($year,1,1,0,0,0,'Asia/Makassar');
        $cutoff=CarbonImmutable::now('Asia/Makassar')->min($yearStart->addYear()->subSecond());
        $startUtc=$yearStart->utc();
        $endUtc=$cutoff->utc();

        return DB::transaction(function () use ($yearStart,$startUtc,$endUtc,$cutoff) {
            $items=DB::table('atk_items')->where(fn($q)=>$q->whereNull('created_at')->orWhere('created_at','<=',$endUtc))
                ->orderBy('code')->get()->keyBy('id');
            $initial=DB::table('atk_movements')->where('created_at','<',$startUtc)->groupBy('item_id')
                ->selectRaw('item_id,SUM(delta) AS opening')->pluck('opening','item_id')->all();
            $budgets=DB::table('atk_budgets')->whereBetween('month',[$yearStart->toDateString(),$yearStart->addMonths(11)->toDateString()])
                ->orderBy('month')->get()->keyBy('month');
            $ledger=DB::table('atk_movements as m')->join('users as u','u.id','=','m.user_id')
                ->leftJoin('atk_requests as r','r.id','=','m.request_id')
                ->whereBetween('m.created_at',[$startUtc,$endUtc])->orderBy('m.created_at')->orderBy('m.id')
                ->get(['m.*','u.name as actor','r.unit_name','r.user_id as requester_id','r.created_at as requested_at','r.note as request_note']);

            $uncategorized=$ledger->whereNotNull('requester_id')->whereNull('unit_name')->pluck('requester_id')->unique()->values();
            $assignments=DB::table('assignments as a')->join('teams as t','t.id','=','a.team_id')
                ->whereIn('a.user_id',$uncategorized)->get(['a.user_id','a.starts_on','a.ends_on','t.name'])->groupBy('user_id');
            $today=$cutoff->toDateString();
            $headcounts=DB::table('assignments as a')->join('teams as t','t.id','=','a.team_id')->join('users as u','u.id','=','a.user_id')
                ->where('u.active',true)->where('a.starts_on','<=',$today)
                ->where(fn($q)=>$q->whereNull('a.ends_on')->orWhere('a.ends_on','>=',$today))
                ->groupBy('t.name')->selectRaw('t.name,COUNT(DISTINCT a.user_id) AS employees')->pluck('employees','t.name')->all();

            $usage=$purchases=$grouped=[];
            foreach ($ledger as $entry) {
                $when=CarbonImmutable::parse($entry->created_at,'UTC')->tz('Asia/Makassar');
                $month=$when->startOfMonth()->toDateString();
                $item=$items[$entry->item_id];
                $quantity=abs((int)$entry->delta);
                $price=$entry->unit_price===null ? null : (int)$entry->unit_price;
                $group=&$grouped[$month][$item->id];
                $group??=['opening'=>0,'bought'=>0,'used'=>0,'paid'=>0,'missing'=>0];
                if ($entry->delta<0) {
                    $unit=$entry->unit_name ?: $this->historicalUnit($entry,$assignments->get($entry->requester_id,collect()));
                    $usage[]=compact('entry','item','when','month','quantity','price','unit');
                    $headcounts[$unit]??=0;
                    $group['used']+=$quantity;
                } elseif ($entry->operation_key===null && $entry->note==='Stok awal') {
                    $group['opening']+=$quantity;
                } else {
                    $purchases[]=compact('entry','item','when','month','quantity','price');
                    $group['bought']+=$quantity;
                    $group['paid']+=$quantity*($price??0);
                    $group['missing']+=(int)($price===null);
                }
                unset($group);
            }
            ksort($headcounts,SORT_NATURAL|SORT_FLAG_CASE);

            $stock=[];
            $balances=$initial;
            foreach ($items as $item) {
                $first=CarbonImmutable::parse($item->created_at??$yearStart->utc(),'UTC')->tz('Asia/Makassar')->startOfMonth();
                for ($month=$yearStart->max($first); $month<=$cutoff; $month=$month->addMonth()) {
                    $key=$month->toDateString();
                    $row=$grouped[$key][$item->id]??['opening'=>0,'bought'=>0,'used'=>0,'paid'=>0,'missing'=>0];
                    $row['opening']+=(int)($balances[$item->id]??0);
                    $row['close']=$row['opening']+$row['bought']-$row['used'];
                    $balances[$item->id]=$row['close'];
                    $stock[$key][$item->id]=$row+['item'=>$item,'month'=>$key];
                }
            }
            ksort($stock);
            $stock=array_merge([], ...array_map('array_values',array_values($stock)));

            return compact('items','headcounts','budgets','usage','purchases','stock','balances','cutoff','yearStart');
        });
    }

    private function historicalUnit(object $entry, iterable $assignments): string
    {
        if (!$entry->requested_at) return self::UNKNOWN_UNIT;
        $day=CarbonImmutable::parse($entry->requested_at,'UTC')->tz('Asia/Makassar')->toDateString();
        $units=[];
        foreach ($assignments as $assignment) {
            if ($assignment->starts_on<=$day && ($assignment->ends_on===null || $assignment->ends_on>=$day)) {
                $units[$assignment->name]=true;
            }
        }
        return count($units)===1 ? (string)array_key_first($units) : self::UNKNOWN_UNIT;
    }
}
