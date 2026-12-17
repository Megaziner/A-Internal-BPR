<?php

namespace App\Http;

use App\Domain\{Access, Attendance, Inventory, Reports, Shift, TeamKpi};
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, Hash, RateLimiter};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class OfficerPortal
{
    public function loginPage(Request $request)
    {
        if ($request->user()?->active && $request->user()->hasRole('petugas')) {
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
        if (!$user || !Hash::check($data['password'], $user->password) || !$user->active || !$user->hasRole('petugas')) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['username' => 'Nama pengguna atau sandi tidak sesuai.']);
        }
        RateLimiter::clear($key);
        if (count(Access::teams($user)) !== 1) {
            throw ValidationException::withMessages(['username' => 'Penugasan tim belum aktif. Hubungi Admin.']);
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        return redirect()->route('petugas.home');
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('petugas.login');
    }

    public function manifest()
    {
        return response()->json([
            'id' => route('petugas.home', absolute: false), 'name' => 'Petugas BPR Kotabaru',
            'short_name' => 'Petugas BPR', 'lang' => 'id', 'start_url' => route('petugas.home', absolute: false),
            'scope' => route('petugas.home', absolute: false), 'display' => 'standalone',
            'background_color' => '#f3f7fb', 'theme_color' => '#112e50',
            'icons' => array_map(fn ($size) => [
                'src' => asset('images/petugas-app-'.$size.'.png'), 'sizes' => $size.'x'.$size, 'type' => 'image/png',
            ], [192, 512]),
        ], headers: ['Content-Type' => 'application/manifest+json', 'Cache-Control' => 'public, max-age=3600']);
    }

    public function home(Request $request, MobileController $mobile, Attendance $attendance, TeamKpi $kpi)
    {
        return view('petugas.home', $mobile->home($request, $attendance, $kpi));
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

    public function activities(Request $request, MobileController $mobile)
    {
        return view('petugas.activities', ['types' => $mobile->types($request)['data']]);
    }

    public function activity(Request $request, MobileController $mobile, string $type)
    {
        return view('petugas.activity', [
            'form' => $mobile->form($request, $type, newReport: true), 'report' => null, 'values' => [],
            'draftId' => (string) Str::uuid(),
        ]);
    }

    public function revision(Request $request, MobileController $mobile, Reports $reports, string $id)
    {
        $report = $reports->detail($request->user(), $id);
        abort_unless($report['status'] === Reports::REVISION_REQUIRED, 409, 'Laporan tidak sedang menunggu revisi.');
        return view('petugas.activity', [
            'form' => $mobile->form($request, $report['type_id']), 'report' => $report,
            'values' => $report['revisions']->first()->payload, 'draftId' => $report['client_draft_id'],
        ]);
    }

    public function history(Request $request, MobileController $mobile, Attendance $attendance)
    {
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
        return view('petugas.report', ['report' => $reports->detail($request->user(), $id)]);
    }

    public function correction(Request $request)
    {
        $fields = $request->validate([
            'work_date' => 'nullable|date_format:Y-m-d', 'event_id' => 'nullable|ulid',
            'action' => 'nullable|in:'.implode(',', Shift::BREAK_ACTIONS),
        ]);
        return view('petugas.correction', compact('fields'));
    }

    public function atk(Request $request, Inventory $inventory, InventoryController $controller)
    {
        return view('petugas.atk', [
            'items' => $inventory->items()->where('active', true)->get(['id', 'name', 'code', 'stock', 'unit']),
            'results' => $controller->mobileRequests($request, $inventory), 'status' => $request->query('status'),
        ]);
    }
}
