<?php

namespace App\Http;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class OfficerWorkOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()->hasRole('petugas'), 403, 'Menu ini khusus Petugas.');
        return $next($request);
    }
}
