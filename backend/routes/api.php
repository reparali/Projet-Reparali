<?php
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CarnetController;
use App\Http\Controllers\Api\SnapshotController;
use Illuminate\Support\Facades\Route;
Route::get('/v1/health',fn()=>response()->json(['ok'=>true,'service'=>'reparali','version'=>'1']));
Route::prefix('v1')->group(function(){
    Route::post('/google-garages',[\App\Http\Controllers\Api\GoogleGaragesController::class,'search'])->middleware('throttle:6,1');
    Route::get('/legal',[\App\Http\Controllers\Api\ReparaliV7Controller::class,'legal'])->middleware('throttle:30,1');
    Route::post('/captcha/start',[\App\Http\Controllers\Api\ReparaliV7Controller::class,'start'])->middleware('throttle:5,10');
    Route::post('/captcha/status',[\App\Http\Controllers\Api\ReparaliV7Controller::class,'status'])->middleware('throttle:20,1');
    Route::get('/assistance',[\App\Http\Controllers\Api\ReparaliV7Controller::class,'assistance'])->middleware('throttle:30,1');
    Route::post('/register',[AuthController::class,'register'])->middleware('throttle:5,1');
    Route::post('/login',[AuthController::class,'login'])->middleware('throttle:8,1');
    Route::get('/garages',[CarnetController::class,'garages'])->middleware('throttle:45,1');
    Route::get('/garages/{garage}/services',[CarnetController::class,'garageServices'])->middleware('throttle:45,1');
    Route::middleware(['auth:sanctum', \App\Http\Middleware\ReparaliVerified::class])->group(function(){
        Route::get('/vehicle-suggestions',[\App\Http\Controllers\Api\MaintenancePlanController::class,'suggestions'])->middleware('throttle:30,1');
        Route::post('/vehicle-lookup',[\App\Http\Controllers\Api\MaintenancePlanController::class,'lookup'])->middleware('throttle:5,10');
        Route::post('/vehicles/{vehicle}/maintenance-plans/apply-catalog',[\App\Http\Controllers\Api\MaintenancePlanController::class,'autoApply']);
        Route::get('/vehicles/{vehicle}/maintenance-plans',[\App\Http\Controllers\Api\MaintenancePlanController::class,'index']);
        Route::post('/vehicles/{vehicle}/maintenance-plans',[\App\Http\Controllers\Api\MaintenancePlanController::class,'store']);
        Route::delete('/vehicles/{vehicle}/maintenance-plans/{plan}',[\App\Http\Controllers\Api\MaintenancePlanController::class,'destroy']);
        Route::get('/maintenance-emails',[\App\Http\Controllers\Api\MaintenancePlanController::class,'preference']);
        Route::put('/maintenance-emails',[\App\Http\Controllers\Api\MaintenancePlanController::class,'preferences']);
        Route::get('/me',[AuthController::class,'me']);
        Route::post('/logout',[AuthController::class,'logout']);
        Route::get('/vehicles',[CarnetController::class,'vehicles']);
        Route::post('/vehicles',[CarnetController::class,'createVehicle']);
        Route::patch('/vehicles/{vehicle}',[CarnetController::class,'updateVehicle']);
        Route::delete('/vehicles/{vehicle}',[CarnetController::class,'deleteVehicle']);
        Route::post('/vehicles/{vehicle}/maintenances',[CarnetController::class,'createMaintenance']);
        Route::post('/vehicles/{vehicle}/reminders',[CarnetController::class,'createReminder']);
        Route::delete('/maintenances/{maintenance}',[CarnetController::class,'deleteMaintenance']);
        Route::delete('/reminders/{reminder}',[CarnetController::class,'deleteReminder']);
        Route::post('/maintenances/{maintenance}/document',[CarnetController::class,'uploadDocument']);
        Route::get('/maintenances/{maintenance}/document',[CarnetController::class,'downloadDocument']);
        // Refuse old offline clients: never accept a device snapshot again.
        Route::match(['get','put'],'/snapshot',fn()=>response()->json(['message'=>'Mettez à jour Réparali pour continuer.'],426));
        Route::patch('/reminders/{reminder}',[CarnetController::class,'updateReminder']);
        Route::get('/garage-favorites',[CarnetController::class,'favorites']);
        Route::put('/garage-favorites',[CarnetController::class,'setFavorite']);
        Route::get('/appointments',[CarnetController::class,'appointments']);
        Route::post('/appointments',[CarnetController::class,'createAppointment'])->middleware('throttle:8,1');
        Route::get('/partner/appointments',[CarnetController::class,'partnerAppointments']);
        Route::patch('/partner/appointments/{appointment}',[CarnetController::class,'updateAppointment']);
    });
});

// Réparali : vérification mobile, droits Premium et paiements signés.
require __DIR__.'/reparali-api.php';
