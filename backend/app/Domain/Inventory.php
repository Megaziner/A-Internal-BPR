<?php

namespace App\Domain;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class Inventory
{
    public const PENDING = 'Menunggu';
    public const APPROVED = 'Disetujui';
    public const REJECTED = 'Ditolak';
    public const REQUEST_LIMIT = 30;
    public const STOCK_LIMIT = 1000000000;

    public static function canRequest(User $user): bool
    {
        return $user->active && !$user->hasRole('admin') && $user->hasAnyRole(['petugas', 'kepala', 'manajemen']);
    }

    public function items()
    {
        return DB::table('atk_items')->orderBy('name')->orderBy('id');
    }

    public function requests(User $user, bool $personal = false)
    {
        abort_unless($user->active && ($user->hasRole('admin') || self::canRequest($user)), 403);

        return DB::table('atk_requests as r')
            ->join('users as u', 'u.id', '=', 'r.user_id')
            ->leftJoin('users as approver', 'approver.id', '=', 'r.decided_by')
            ->when($personal || !$user->hasRole('admin'), fn($query) => $query->where('r.user_id', $user->id))
            ->select('r.id', 'r.status', 'r.note', 'r.decision_note', 'r.created_at', 'r.decided_at','r.unit_name',
                'u.name as requester', 'approver.name as reviewer')
            ->orderByDesc('r.created_at')->orderByDesc('r.id');
    }

    public function attachItems(array $requests): array
    {
        $lines = DB::table('atk_request_items as r')
            ->join('atk_items as i', 'i.id', '=', 'r.item_id')
            ->whereIn('r.request_id', array_column($requests, 'id'))
            ->orderBy('i.name')->get(['r.request_id', 'r.item_id', 'i.code', 'i.name', 'i.category', 'i.unit', 'i.stock', 'r.quantity'])
            ->groupBy('request_id');

        return array_map(function ($request) use ($lines) {
            return array_replace((array)$request,[
                'created_at'=>CarbonImmutable::parse($request->created_at,'UTC')->toIso8601String(),
                'decided_at'=>$request->decided_at ? CarbonImmutable::parse($request->decided_at,'UTC')->toIso8601String() : null,
                'items'=>$lines->get($request->id, collect())->all(),
            ]);
        }, $requests);
    }

    public function submit(User $user, array $input, string $key, bool $personal = false): array
    {
        abort_unless(Str::isUuid($key), 422, 'ID pengajuan ATK wajib berupa UUID.');
        $items = collect($input['items'])->map(fn($item) => [
            'item_id'=>(int)$item['item_id'], 'quantity'=>(int)$item['quantity'],
        ])->sortBy('item_id')->values()->all();
        abort_unless($items && count($items)<=self::REQUEST_LIMIT && min(array_column($items,'quantity'))>0,422,'Isi barang dan jumlah ATK yang valid.');
        $note = $input['note'] ?? null;
        $fingerprint = hash('sha256', json_encode([$items, $note], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($user, $items, $note, $key, $fingerprint, $personal) {
            $actor = User::lockForUpdate()->findOrFail($user->id);
            abort_unless($personal ? Access::canRecordBreak($actor) : self::canRequest($actor), 403);
            $previous = DB::table('atk_requests')->where(['user_id'=>$actor->id, 'client_key'=>$key])->first();
            if ($previous) {
                abort_unless(hash_equals($previous->fingerprint, $fingerprint), 409, 'ID pengajuan sudah dipakai untuk isi lain.');
                return ['id'=>$previous->id, 'status'=>$previous->status];
            }
            $ids = array_column($items, 'item_id');
            $active = DB::table('atk_items')->whereIn('id', $ids)->where('active', true)->count();
            abort_unless($active===count($items), 422, 'Pilih barang ATK yang masih aktif.');

            $teams = Access::teams($actor);
            $unit = count($teams) === 1 ? DB::table('teams')->where('id',$teams[0])->value('name') : null;
            $id = Access::id();
            DB::table('atk_requests')->insert([
                'id'=>$id, 'user_id'=>$actor->id, 'client_key'=>$key, 'fingerprint'=>$fingerprint,
                'status'=>self::PENDING, 'note'=>$note, 'created_at'=>now('UTC'), 'unit_name'=>$unit,
            ]);
            DB::table('atk_request_items')->insert(array_map(fn($item) => ['request_id'=>$id]+$item, $items));
            Access::audit($actor, 'Ajukan ATK', $id);

            return ['id'=>$id, 'status'=>self::PENDING];
        }, 3);
    }

    public function decide(User $admin, string $id, bool $approve, ?string $note): void
    {
        DB::transaction(function () use ($admin, $id, $approve, $note) {
            $actor = $this->lockAdmin($admin);
            $request = DB::table('atk_requests')->where('id', $id)->lockForUpdate()->first();
            abort_unless($request, 404);
            $status = $approve ? self::APPROVED : self::REJECTED;
            if ($request->status === $status) return;
            abort_unless($request->status === self::PENDING, 409, 'Pengajuan ATK sudah diputuskan.');
            abort_if((int)$request->user_id === (int)$actor->id, 403, 'Admin lain harus memutuskan pengajuan ini.');

            if ($approve) {
                $lines = DB::table('atk_request_items')->where('request_id', $id)->orderBy('item_id')->get();
                abort_if($lines->isEmpty(), 422, 'Pengajuan tidak memiliki barang.');
                $items = DB::table('atk_items')->whereIn('id', $lines->pluck('item_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                foreach ($lines as $line) {
                    $item = $items[$line->item_id];
                    if (!$item->active || (int)$item->stock < (int)$line->quantity) {
                        throw ValidationException::withMessages([
                            'stock'=>'Stok '.$item->name.' tidak mencukupi atau barang nonaktif. Pengajuan masih menunggu.',
                        ]);
                    }
                }
                foreach ($lines as $line) {
                    $item = $items[$line->item_id];
                    $this->move($actor, $item, -(int)$line->quantity, $id, null, null, $item->reference_price === null ? null : (int)$item->reference_price);
                }
            }

            DB::table('atk_requests')->where('id', $id)->update([
                'status'=>$status, 'decision_note'=>$note, 'decided_by'=>$actor->id, 'decided_at'=>now('UTC'),
            ]);
            Access::audit($actor, 'ATK '.$status, $id);
        }, 3);
    }

    public function createItem(User $admin, array $input): void
    {
        try {
            DB::transaction(function () use ($admin, $input) {
                $actor = $this->lockAdmin($admin);
                $id = DB::table('atk_items')->insertGetId([
                    'code'=>strtoupper($input['code']), 'name'=>$input['name'], 'unit'=>$input['unit'],
                    'stock'=>0, 'created_at'=>now('UTC'), 'updated_at'=>now('UTC'),
                    'category'=>$input['category']??null, 'reference_price'=>$input['reference_price']??null,
                ]);
                $opening = (int)($input['stock'] ?? 0);
                if ($opening > 0) {
                    $this->move($actor, (object)['id'=>$id, 'stock'=>0], $opening, null, null, 'Stok awal');
                }
                Access::audit($actor, 'Tambah barang ATK', $id);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['code'=>'Kode barang ATK sudah digunakan.']);
        }
    }

    public function updateCatalogue(User $admin, int $id, array $input): void
    {
        DB::transaction(function () use ($admin,$id,$input) {
            $actor = $this->lockAdmin($admin);
            $item = DB::table('atk_items')->where('id',$id)->lockForUpdate()->first();
            abort_unless($item,404);
            DB::table('atk_items')->where('id',$id)->update([
                'category'=>$input['category']??null, 'reference_price'=>$input['reference_price']??null,
                'updated_at'=>now('UTC'),
            ]);
            Access::audit($actor,'Perbarui kategori dan harga ATK',$id);
        },3);
    }

    public function saveBudget(User $admin, string $month, int $amount, ?string $note): void
    {
        DB::transaction(function () use ($admin,$month,$amount,$note) {
            $actor = $this->lockAdmin($admin);
            DB::table('atk_budgets')->upsert([['month'=>$month, 'amount'=>$amount, 'note'=>$note]],['month'],['amount','note']);
            Access::audit($actor,'Simpan anggaran ATK',$month);
        },3);
    }

    public function receive(User $admin, int $id, int $quantity, ?string $note, string $key, ?int $unitPrice=null, ?string $document=null): void
    {
        abort_unless($quantity>0 && Str::isUuid($key),422,'Jumlah atau ID stok masuk tidak valid.');
        try {
            DB::transaction(function () use ($admin, $id, $quantity, $note, $key, $unitPrice, $document) {
                $actor = $this->lockAdmin($admin);
                $item = DB::table('atk_items')->where('id', $id)->lockForUpdate()->first();
                abort_unless($item, 404);
                $prior = DB::table('atk_movements')->where('operation_key', $key)->first();
                if ($prior) {
                    abort_unless((int)$prior->item_id===$id && (int)$prior->user_id===(int)$actor->id
                        && (int)$prior->delta===$quantity && $prior->note===$note
                        && ($prior->unit_price===null?null:(int)$prior->unit_price)===$unitPrice && $prior->document_no===$document, 409, 'ID stok masuk sudah digunakan.');
                    return;
                }
                $this->move($actor, $item, $quantity, null, $key, $note, $unitPrice, $document);
                Access::audit($actor, 'Stok masuk ATK', $id);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            abort(409, 'ID stok masuk sudah digunakan. Segarkan halaman untuk melihat stok.');
        }
    }

    private function move(User $actor, object $item, int $delta, ?string $request, ?string $key, ?string $note, ?int $unitPrice=null, ?string $document=null): void
    {
        $balance = (int)$item->stock + $delta;
        if ($balance < 0 || $balance > self::STOCK_LIMIT) {
            throw ValidationException::withMessages(['stock'=>'Jumlah stok di luar batas yang dapat disimpan.']);
        }
        DB::table('atk_items')->where('id', $item->id)->update(['stock'=>$balance, 'updated_at'=>now('UTC')]);
        DB::table('atk_movements')->insert([
            'id'=>Access::id(), 'item_id'=>$item->id, 'request_id'=>$request, 'operation_key'=>$key,
            'delta'=>$delta, 'balance'=>$balance, 'note'=>$note, 'user_id'=>$actor->id, 'created_at'=>now('UTC'),
            'unit_price'=>$unitPrice, 'document_no'=>$document,
        ]);
    }

    private function lockAdmin(User $user): User
    {
        $actor = User::lockForUpdate()->findOrFail($user->id);
        abort_unless($actor->active && $actor->hasRole('admin'), 403);
        return $actor;
    }
}
