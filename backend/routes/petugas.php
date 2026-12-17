<?php

use App\Http\{FaceController, InventoryController, MobileController, OfficerOnly, OfficerPortal};
use Illuminate\Support\Facades\Route;

Route::prefix('petugas')->name('petugas.')->group(function () {
    Route::get('masuk', [OfficerPortal::class, 'loginPage'])->name('login');
    Route::post('masuk', [OfficerPortal::class, 'login'])->middleware('throttle:30,1')->name('login.submit');
    Route::get('manifest.webmanifest', [OfficerPortal::class, 'manifest'])->name('manifest');

    Route::middleware(['auth:web', 'auth.session', OfficerOnly::class, 'throttle:120,1'])->group(function () {
        Route::get('/', [OfficerPortal::class, 'home'])->name('home');
        Route::post('keluar', [OfficerPortal::class, 'logout'])->name('logout');
        Route::get('kpi/{metric}', [OfficerPortal::class, 'kpi'])->where('metric', 'dpk|[0-9]+')->name('kpi.source');
        Route::post('istirahat', [MobileController::class, 'event'])->name('attendance.submit');
        Route::post('istirahat/wajah', [FaceController::class, 'verify'])->middleware('throttle:8,1')->name('attendance.face');
        Route::get('kegiatan', [OfficerPortal::class, 'activities'])->name('activities');
        Route::get('kegiatan/{type}', [OfficerPortal::class, 'activity'])->whereUlid('type')->name('activity');
        Route::post('kegiatan/kirim', [MobileController::class, 'submit'])->name('activity.submit');
        Route::get('riwayat', [OfficerPortal::class, 'history'])->name('history');
        Route::get('laporan/{id}', [OfficerPortal::class, 'report'])->whereUlid('id')->name('report');
        Route::get('laporan/{id}/revisi', [OfficerPortal::class, 'revision'])->whereUlid('id')->name('revision');
        Route::post('laporan/{id}/revisi', [MobileController::class, 'submit'])->whereUlid('id')->name('revision.submit');
        Route::get('bukti/{id}', [MobileController::class, 'file'])->whereUlid('id')->name('file');
        Route::get('koreksi', [OfficerPortal::class, 'correction'])->name('correction');
        Route::post('koreksi', [MobileController::class, 'corrections'])->name('correction.submit');
        Route::get('atk', [OfficerPortal::class, 'atk'])->name('atk');
        Route::post('atk', [InventoryController::class, 'mobileSubmit'])->name('atk.submit');
    });
});
