<?php

namespace App\Http;

use App\Domain\TeamKpi;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class OfficerWorkOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()->hasAnyRole(TeamKpi::PARTICIPANT_ROLES), 403, 'Menu ini khusus peserta KPI.');
        return $next($request);
    }
}
