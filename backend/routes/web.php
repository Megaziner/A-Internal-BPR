<?php
use App\Http\DeskController as D;
use App\Http\{AttendanceDesk,AtkReportController,BreakPhotoController,FaceController,InventoryController,KpiController};
use Illuminate\Support\Facades\Route;
Route::redirect('/','/panel');
require __DIR__.'/petugas.php';
Route::middleware(['auth:web','auth.session'])->prefix('operasi')->group(function(){
    Route::get('rekap/istirahat',[AttendanceDesk::class,'download'])->middleware('throttle:6,1');
    Route::get('istirahat/foto/{id}',BreakPhotoController::class)->whereUlid('id')->middleware('throttle:60,1');
    Route::post('wajah/{id}',[FaceController::class,'enroll'])->middleware('throttle:8,1');
    Route::post('wajah/{id}/hapus',[FaceController::class,'remove']);
    Route::get('bukti/{id}',[D::class,'file']);Route::get('bukti/{id}/lihat',[D::class,'previewFile']);Route::post('koreksi/{id}',[D::class,'correct']);
    Route::post('atk/pengajuan',[InventoryController::class,'submit']);
    Route::get('atk/rekap',AtkReportController::class)->middleware('throttle:6,1');
    Route::post('atk/anggaran',[InventoryController::class,'budget']);
    Route::post('atk/barang/{id}/katalog',[InventoryController::class,'catalogue'])->whereNumber('id');
    Route::post('atk/barang',[InventoryController::class,'createItem']);
    Route::post('atk/barang/{id}/stok',[InventoryController::class,'receive'])->whereNumber('id');
    Route::post('atk/pengajuan/{id}/keputusan',[InventoryController::class,'decide']);
    Route::post('kpi/pengaturan', [KpiController::class, 'settings']);
    Route::post('kpi/periode/{id}/indikator', [KpiController::class, 'createMetric'])->whereNumber('id');
    Route::post('kpi/indikator/{id}/status', [KpiController::class, 'metricState'])->whereNumber('id');
    Route::post('kpi/indikator/{id}/target', [KpiController::class, 'targets'])->whereNumber('id');
    Route::post('kpi/periode/{id}/impor', [KpiController::class, 'import'])->whereNumber('id')->name('kpi.import');
    Route::get('kpi/format/{kind}', [KpiController::class, 'template'])->name('kpi.template');
    Route::post('tim',[D::class,'team']);
    Route::post('akun/{id}/password',[D::class,'resetPassword']);
    Route::post('akun',[D::class,'account']);Route::post('token/{id}',[D::class,'revoke']);
});
