<?php

namespace App\Http;

use App\Domain\Access;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

final class BreakPhotoController
{
    public function __invoke(Request $request, string $id): Response
    {
        $viewer = $request->user();
        abort_unless(Access::canViewOperations($viewer), 403);
        $scoped = Access::scope(DB::table('sessions_work as s'), $viewer, 's.');
        $encoded = $scoped->join('events as e', 'e.session_id', '=', 's.id')
            ->join('break_evidence as p', 'p.event_id', '=', 'e.id')
            ->where('p.event_id', $id)->value('p.jpeg_base64');
        abort_unless(is_string($encoded), 404);
        $bytes = base64_decode($encoded, true);
        abort_if($bytes === false, 404);

        return response($bytes, 200, [
            'Content-Type'=>'image/jpeg',
            'Cache-Control'=>'private, no-store',
            'X-Content-Type-Options'=>'nosniff',
        ]);
    }
}
