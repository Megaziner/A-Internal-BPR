<?php

namespace App\Http;

use App\Domain\Reports;
use Illuminate\Http\Request;

final class OfficerWebData
{
    public function form(Request $request, MobileController $mobile, string $type): array
    {
        return $mobile->form($request, $type, newReport: true);
    }

    public function revision(Request $request, MobileController $mobile, Reports $reports, string $id): array
    {
        $report = $reports->detail($request->user(), $id, personal: true);
        abort_unless($report['status'] === Reports::REVISION_REQUIRED, 409, 'Laporan tidak sedang menunggu revisi.');

        return ['report' => $report, 'form' => $mobile->form($request, $report['type_id'])];
    }

    public function preview(Request $request, Reports $reports, string $id)
    {
        return $reports->file($request->user(), $id, inline: true, personal: true);
    }
}
