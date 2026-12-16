<?php
namespace App\Http;

use App\Domain\{Attendance,FaceRecognition};
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class FaceController
{
    private const PHOTO = 'required|file|image|mimes:jpg,jpeg,png|max:3072|dimensions:min_width=160,min_height=160,max_width=2400,max_height=2400';

    public function verify(Request $r,FaceRecognition $face,Attendance $attendance)
    {
        $p=$r->validate([
            'action'=>'required|in:break_start,break_end',
            'work_date'=>'required|date_format:Y-m-d','attendance_version'=>'required|integer|min:0','face'=>self::PHOTO,
        ]);
        return $face->issue($r->user(),$p,$r->file('face'),$attendance);
    }

    public function enroll(Request $r,string $id,FaceRecognition $face)
    {
        Gate::authorize('manage-catalog');
        abort_unless(config('monitoring.face.required'),409);
        $r->validate(['face'=>self::PHOTO]);
        $face->enroll($r->user(),User::findOrFail($id),$r->file('face'));
        return back()->with('notice','Wajah petugas berhasil didaftarkan.');
    }

    public function remove(Request $r,string $id,FaceRecognition $face)
    {
        Gate::authorize('manage-catalog');
        $face->remove($r->user(),User::findOrFail($id));
        return back()->with('notice','Pendaftaran wajah petugas dihapus.');
    }
}
