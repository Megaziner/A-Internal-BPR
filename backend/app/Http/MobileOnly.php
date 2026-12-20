<?php
namespace App\Http;
use App\Domain\Access;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
class MobileOnly {
    public function handle(Request $r, Closure $next) {
        $u=$r->user();
        abort_unless(Access::canRecordBreak($u) && $u->currentAccessToken() instanceof PersonalAccessToken
            && $u->tokenCan('mobile'),403);
        return $next($r);
    }
}
