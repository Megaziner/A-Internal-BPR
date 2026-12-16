<?php

namespace App\Domain;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class BreakEvidence
{
    public const MAX_KIB = 1500;
    private const MAX_FIX_AGE = 30;
    private const MAX_CAPTURE_AGE = 300;

    public static function prepare(array $capture, ?UploadedFile $file): array
    {
        $isoTime = '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:Z|[+-]\d{2}:\d{2})$/D';
        $data = Validator::make(['capture'=>$capture, 'photo'=>$file], [
            'photo'=>'required|file|mimes:jpg,jpeg|max:'.self::MAX_KIB,
            'capture'=>'required|array:source,captured_at,lat,lon,accuracy,fix_at',
            'capture.source'=>'required|in:camera',
            'capture.captured_at'=>['required','date','regex:'.$isoTime],
            'capture.fix_at'=>['required','date','regex:'.$isoTime],
            'capture.lat'=>'required|numeric|between:-90,90',
            'capture.lon'=>'required|numeric|between:-180,180',
            'capture.accuracy'=>'required|numeric|gt:0|max:100',
        ], [
            'photo.required'=>'Ambil foto melalui kamera aplikasi untuk mencatat istirahat.',
            'capture.required'=>'Foto istirahat harus memiliki lokasi dan waktu pengambilan.',
            'capture.accuracy.max'=>'Tunggu lokasi dengan akurasi GPS 100 meter atau lebih baik.',
        ])->validate()['capture'];

        $bytes = file_get_contents($file->getRealPath());
        $info = $bytes === false ? false : @getimagesizefromstring($bytes);
        if (!$info || $info[2] !== IMAGETYPE_JPEG) {
            throw ValidationException::withMessages(['photo'=>'Foto kamera harus berupa JPEG yang dapat dibaca.']);
        }
        $captured = CarbonImmutable::parse($data['captured_at'])->utc();
        $fix = CarbonImmutable::parse($data['fix_at'])->utc();

        return [
            'sha256'=>hash('sha256', $bytes), 'jpeg_base64'=>base64_encode($bytes),
            'latitude'=>(float)$data['lat'], 'longitude'=>(float)$data['lon'], 'accuracy'=>(float)$data['accuracy'],
            'captured_at'=>$captured->toDateTimeString(), 'fix_at'=>$fix->toDateTimeString(),
        ];
    }

    public static function checkFresh(array $data, CarbonImmutable $now, string $workDate): void
    {
        $captured = CarbonImmutable::parse($data['captured_at'], 'UTC');
        $fix = CarbonImmutable::parse($data['fix_at'], 'UTC');
        $age = $now->getTimestamp() - $captured->getTimestamp();

        if ($age > self::MAX_CAPTURE_AGE || $age < -self::MAX_FIX_AGE
            || $captured->setTimezone('Asia/Makassar')->toDateString() !== $workDate
            || abs($captured->getTimestamp() - $fix->getTimestamp()) > self::MAX_FIX_AGE) {
            throw ValidationException::withMessages(['capture'=>'Foto atau koordinat sudah kedaluwarsa. Aktifkan waktu otomatis dan ambil foto baru.']);
        }
    }

    public static function store(User $user, string $eventId, array $data): void
    {
        if (DB::table('break_evidence')->where(['user_id'=>$user->id, 'sha256'=>$data['sha256']])->exists()) {
            throw ValidationException::withMessages(['photo'=>'Ambil foto baru untuk setiap tindakan istirahat.']);
        }
        DB::table('break_evidence')->insert(['event_id'=>$eventId, 'user_id'=>$user->id] + $data);
    }
}
