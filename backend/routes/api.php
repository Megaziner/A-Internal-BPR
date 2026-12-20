<?php
use App\Http\MobileController as M;
use App\Http\{FaceController,InventoryController};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
Route::prefix('v1')->group(function(){
    Route::post('auth/login',[M::class,'login'])->middleware('throttle:30,1');
    Route::middleware(['auth:sanctum','mobile','throttle:120,1'])->group(function(){
        Route::post('auth/logout',function(Request $r){$r->user()->currentAccessToken()->delete();return response()->noContent();});
        Route::get('field-clock',[M::class,'fieldClock']);
        Route::get('me',[M::class,'me']);Route::get('home',[M::class,'home']);
        Route::get('attendance',[M::class,'history']);Route::get('attendance/today',[M::class,'today']);
        Route::post('attendance/face',[FaceController::class,'verify'])->middleware('throttle:8,1');
        Route::post('attendance/events',[M::class,'event']);Route::match(['get','post'],'attendance/corrections',[M::class,'corrections']);
        Route::get('atk/items',[InventoryController::class,'mobileItems']);
        Route::get('atk/requests',[InventoryController::class,'mobileRequests']);
        Route::get('activity-types',[M::class,'types']);
        Route::get('reports',[M::class,'listReports']);
        Route::post('atk/requests',[InventoryController::class,'mobileSubmit']);
        Route::get('activity-types/{id}/form',[M::class,'form']);
        Route::get('reports/{id}',[M::class,'report']);
        Route::post('reports',[M::class,'submit']);Route::post('reports/{id}/revisions',[M::class,'submit']);
        Route::get('files/{id}/download',[M::class,'file']);
    });
});
