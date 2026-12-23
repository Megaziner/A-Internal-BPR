<?php
namespace App\Http;
use App\Domain\Access;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
class Input {
    public static function period(Request $r): array {
        $today=Access::today();$f=['from'=>$r->input('from')?:$today,'to'=>$r->input('to')?:$today,'team_id'=>$r->input('team_id'),'user_id'=>$r->input('user_id')];
        $f=Validator::make($f,['from'=>'required|date_format:Y-m-d','to'=>'required|date_format:Y-m-d|after_or_equal:from','team_id'=>'nullable|integer','user_id'=>'nullable|integer'])->validate();
        abort_if((strtotime($f['to'])-strtotime($f['from']))/86400>92,422,'Pilih periode hingga 93 hari.');return $f;
    }
    public static function defaultToLastSevenDays(Request $r): void
    {
        if (!$r->filled('from') && !$r->filled('to')) {
            $today = now('Asia/Makassar');
            $r->merge(['from'=>$today->copy()->subDays(6)->toDateString(), 'to'=>$today->toDateString()]);
        }
    }

    public static function breakPeriod(Request $r): array
    {
        self::defaultToLastSevenDays($r);
        $status = $r->validate(['break_status'=>'nullable|in:active,unfinished,complete']);
        return self::period($r) + [
            'weekdays'=>$r->boolean('weekdays'),
            'break_status'=>$status['break_status'] ?? null,
        ];
    }
    public static function page($q,Request $r): array {
        $page=$q->paginate(30,['*'],'page',max(1,(int)$r->input('page',1)));
        return ['data'=>$page->items(),'meta'=>['page'=>$page->currentPage(),'last_page'=>$page->lastPage(),'total'=>$page->total()]];
    }
    public static function emptyPage(Request $r): array
    {
        return ['data' => [], 'meta' => ['page' => max(1, (int) $r->input('page', 1)), 'last_page' => 1, 'total' => 0]];
    }
}
