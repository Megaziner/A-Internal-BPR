<?php

namespace App\Http;

use App\Domain\AtkReport;
use App\Support\AtkWorkbook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use RuntimeException;
use Throwable;

final class AtkReportController
{
    public function __invoke(Request $request, AtkReport $report, AtkWorkbook $workbook)
    {
        Gate::authorize('manage-catalog');
        $current=now('Asia/Makassar')->year;
        $year=(int)($request->validate(['year'=>"nullable|integer|min:2020|max:{$current}"])['year']??$current);
        $temp=tempnam(sys_get_temp_dir(),'atk_');
        if ($temp===false) throw new RuntimeException('Ekspor ATK tidak dapat dibuat.');
        try {
            $workbook->write($temp,$report->data($year),$year);
            return response()->download($temp,"Database_ATK_Koordinator_{$year}.xlsx",[
                'Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control'=>'private, no-store',
            ])->deleteFileAfterSend();
        } catch (Throwable $e) {
            unlink($temp);
            throw $e;
        }
    }
}
