<?php
namespace App\Http;
use Closure;
use Illuminate\Http\Request;
class MobileOnly {
    public function handle(Request $r, Closure $next) {
        $u=$r->user();
        abort_unless($u && $u->active && $u->hasRole('petugas') && $r->bearerToken() && $u->tokenCan('mobile'),403);
        return $next($r);
    }
}
