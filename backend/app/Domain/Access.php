<?php
namespace App\Domain;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class Access {
    public static function today(): string {return now('Asia/Makassar')->toDateString();}
    public static function id(): string {return (string)Str::ulid();}
    public static function teams(User $user, ?string $date=null): array {
        $date ??= self::today();
        return DB::table('assignments')->where('user_id',$user->id)->where('starts_on','<=',$date)
            ->where(fn($q)=>$q->whereNull('ends_on')->orWhere('ends_on','>=',$date))->pluck('team_id')->all();
    }
    public static function team(User $user, string $date): int {
        $teams=self::teams($user,$date);
        abort_unless(count($teams)===1,403,'Penugasan petugas belum aktif untuk tanggal ini.');
        return (int)$teams[0];
    }
    public static function canRecordBreak(?User $user): bool
    {
        return $user?->active && $user->hasAnyRole(['petugas', 'kepala', 'manajemen', 'admin']);
    }
    public static function attendanceTeam(User $user, string $date): ?int
    {
        if ($user->hasRole('petugas')) {
            return self::team($user, $date);
        }
        $teams = array_values(array_unique(self::teams($user, $date)));
        return count($teams) === 1 ? (int) $teams[0] : null;
    }
    public static function activityTeams(User $user, string $date): array
    {
        abort_unless(self::canRecordBreak($user), 403);
        return $user->hasRole('petugas') ? [self::team($user, $date)] : self::teams($user, $date);
    }
    public static function canViewOperations(User $u): bool {
        return $u->active && $u->hasAnyRole(['admin','kepala','manajemen']);
    }
    public static function read(User $u, object $row): bool {
        if (!$u->active) return false;
        if ($u->hasRole('admin')) return true;
        return $u->hasRole('petugas') ? $u->id==(int)$row->user_id : ($u->hasRole('manajemen') || self::review($u,$row));
    }
    public static function review(User $u, object $row): bool {
        return $u->active && !$u->hasRole('admin') && $u->hasRole('kepala') && in_array($row->team_id,self::teams($u)) && $u->id!=(int)$row->user_id;
    }
    public static function scope($q, User $u, string $prefix='') {
        abort_unless($u->active,403);
        return match(true){
            $u->hasRole('admin')=>$q,
            $u->hasRole('petugas')=>$q->where($prefix.'user_id',$u->id),
            $u->hasRole('kepala')=>$q->whereIn($prefix.'team_id',self::teams($u)),
            $u->hasRole('manajemen')=>$q,default=>$q->whereRaw('1=0')};
    }
    public static function forPeriod(Builder $query, array $filters, string $prefix = ''): Builder
    {
        $query->whereBetween($prefix.'work_date', [$filters['from'], $filters['to']]);
        foreach (['team_id', 'user_id'] as $column) {
            if (!empty($filters[$column])) $query->where($prefix.$column, $filters[$column]);
        }
        return $query;
    }
    public static function audit(User $u,string $action,string|int $id): void {
        activity('monitoring')->causedBy($u)->withProperties(['reference'=>(string)$id])->log($action);
    }
    public static function once(User $u,string $operation,string $key,array $payload,callable $work): array {
        abort_unless(Str::isUuid($key),422,'Idempotency-Key wajib berupa UUID.');
        $hash=hash('sha256',json_encode($payload,JSON_THROW_ON_ERROR|JSON_PRESERVE_ZERO_FRACTION));
        return DB::transaction(function()use($u,$operation,$key,$hash,$work){
            $actor=User::lockForUpdate()->findOrFail($u->id);
            $allowed = (in_array($operation, ['attendance', 'correction'], true) || str_starts_with($operation, 'report:'))
                ? self::canRecordBreak($actor)
                : $actor->active && $actor->hasRole('petugas');
            abort_unless($allowed, 403);
            $query=DB::table('requests')->where(['user_id'=>$u->id,'operation'=>$operation,'client_key'=>$key]);
            if ($old=$query->first()){
                abort_unless(hash_equals($old->fingerprint,$hash),409,'ID pengiriman telah digunakan untuk isi lain.');
                return json_decode($old->result,true,flags:JSON_THROW_ON_ERROR);
            }
            $result=$work();
            DB::table('requests')->insert(['user_id'=>$u->id,'operation'=>$operation,'client_key'=>$key,'fingerprint'=>$hash,'result'=>json_encode($result,JSON_THROW_ON_ERROR)]);
            return $result;
        },3);
    }
}
