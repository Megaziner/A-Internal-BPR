<?php
namespace App\Http;

use App\Domain\{Access,AttendanceReports};
use App\Support\AttendanceWorkbook;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

final class AttendanceDesk
{
    public function download(Request $request, AttendanceReports $reports, AttendanceWorkbook $workbook)
    {
        $viewer = $request->user();
        $f = Input::breakPeriod($request);
        $r = $reports->load($viewer,$f);
        $book = $workbook->make($r,$f);
        $name = 'Rekap-Istirahat-'.$f['from'].'-'.$f['to'].'.xlsx';
        Access::audit($viewer,'Unduh rekap istirahat',$f['from'].':'.$f['to']);
        return response()->streamDownload(function()use($book){
            try {(new Xlsx($book))->save('php://output');}
            finally {$book->disconnectWorksheets();}
        },$name,['Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet','Cache-Control'=>'private, no-store']);
    }
}
