<?php

namespace App\Http;

use App\Domain\Access;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class OfficerOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless(Access::canRecordBreak($user), 403, 'Halaman ini khusus pegawai aktif.');
        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('Referrer-Policy', 'same-origin');
        return $response;
    }
}
