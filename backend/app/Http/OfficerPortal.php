<?php

namespace App\Http;

use App\Domain\{Access, Attendance, Reports, Shift, TeamKpi};
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, Hash, RateLimiter};
use Illuminate\Validation\ValidationException;

final class OfficerPortal
{
    public function loginPage(Request $request)
    {
        if (Access::canRecordBreak(Auth::guard('officer')->user())) {
            return redirect()->route('petugas.home');
        }
        return response()->view('petugas.login')->header('Cache-Control', 'private, no-store');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['username' => 'required|string|max:120', 'password' => 'required|string|max:200']);
        $key = 'officer-web:'.hash('sha256', $request->ip().'|'.mb_strtolower($data['username']));
        abort_if(RateLimiter::tooManyAttempts($key, 5), 429, 'Tunggu sebelum mencoba masuk lagi.');
        $user = User::where('username', $data['username'])->first();
        if (!$user || !Hash::check($data['password'], $user->password) || !Access::canRecordBreak($user)) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['username' => 'Nama pengguna atau sandi tidak sesuai.']);
        }
        RateLimiter::clear($key);
        if ($user->hasRole('petugas') && count(Access::teams($user)) !== 1) {
            throw ValidationException::withMessages(['username' => 'Penugasan tim belum aktif. Hubungi Admin.']);
        }

        Auth::guard('officer')->login($user);
        $request->session()->regenerate();
        return redirect()->route('petugas.home');
    }

    public function logout(Request $request)
    {
        Auth::guard('officer')->logoutCurrentDevice();
        $request->session()->regenerate(true);
        return $request->expectsJson()
            ? response()->json(['ok' => true])
            : redirect()->route('petugas.login');
    }

    public function manifest()
    {
        return response()->json([
            'id' => route('petugas.home', absolute: false), 'name' => 'Petugas BPR Kotabaru',
            'short_name' => 'Petugas BPR', 'lang' => 'id', 'start_url' => route('petugas.home', absolute: false),
            'scope' => route('petugas.home', absolute: false), 'display' => 'standalone',
            'background_color' => '#f2f5f8', 'theme_color' => '#f2f5f8',
            'icons' => array_map(fn ($size) => [
                // Resolve next to the portal on the origin that served the manifest.
                'src' => '../images/petugas-app-'.$size.'.png',
                'sizes' => $size.'x'.$size, 'type' => 'image/png', 'purpose' => 'any',
            ], [192, 512]),
        ], headers: ['Content-Type' => 'application/manifest+json', 'Cache-Control' => 'public, max-age=3600']);
    }

    public function home()
    {
        return view('petugas.app');
    }

    public function kpi(Request $request, TeamKpi $kpi, string $metric)
    {
        $filters = $request->validate([
            'month' => 'nullable|date_format:Y-m', 'source_page' => 'nullable|integer|min:1|max:100000',
        ]);
        $team = Access::team($request->user(), Access::today());
        $month = $filters['month'] ?? substr(Access::today(), 0, 7);
        $source = $kpi->sources($request->user(), $team, $month, $metric, null, (int) ($filters['source_page'] ?? 1));
        return view('petugas.kpi', compact('source', 'month'));
    }

    public function activities()
    {
        return view('petugas.app', ['screen' => 'activities']);
    }

    public function activity(Request $request, MobileController $mobile, string $type)
    {
        $mobile->form($request, $type, newReport: true);

        return view('petugas.app', ['screen' => 'form', 'selected' => $type]);
    }

    public function revision(Request $request, OfficerWebData $data, MobileController $mobile, Reports $reports, string $id)
    {
        $data->revision($request, $mobile, $reports, $id);

        return view('petugas.app', ['screen' => 'revision', 'selected' => $id]);
    }

    public function history(Request $request, MobileController $mobile, Attendance $attendance)
    {
        if (!$request->user()->hasRole('petugas') || !$request->hasAny(['mode', 'from', 'to', 'page'])) {
            return view('petugas.app', ['screen' => 'history']);
        }
        $mode = $request->validate(['mode' => 'nullable|in:kegiatan,istirahat,koreksi'])['mode'] ?? 'kegiatan';
        $today = now('Asia/Makassar');
        if ($mode === 'istirahat' && !$request->filled('from') && !$request->filled('to')) {
            $request->merge(['from' => $today->copy()->subDays(13)->toDateString(), 'to' => $today->toDateString()]);
        }
        $results = match ($mode) {
            'istirahat' => $mobile->history($request, $attendance),
            'koreksi' => $mobile->corrections($request, $attendance),
            default => $mobile->listReports($request),
        };
        return view('petugas.history', [
            'mode' => $mode, 'results' => $results, 'from' => $request->input('from'), 'to' => $request->input('to'),
        ]);
    }

    public function report(Request $request, Reports $reports, string $id)
    {
        $reports->detail($request->user(), $id, personal: true);

        return view('petugas.app', ['screen' => 'report', 'selected' => $id]);
    }

    public function correction(Request $request)
    {
        $fields = $request->validate([
            'work_date' => 'nullable|date_format:Y-m-d', 'event_id' => 'nullable|ulid',
            'action' => 'nullable|in:'.implode(',', Shift::BREAK_ACTIONS),
        ]);
        return view('petugas.correction', compact('fields'));
    }

    public function atk(Request $request)
    {
        $status = $request->validate(['status' => 'nullable|in:Menunggu,Disetujui,Ditolak'])['status'] ?? '';

        return view('petugas.app', ['screen' => 'stationery', 'selected' => $status]);
    }
}
