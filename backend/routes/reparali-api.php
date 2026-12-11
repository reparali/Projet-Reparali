<?php
use App\Http\Controllers\Api\AuthController;
use App\Services\ReparaliPlan;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/verify-email-code',[AuthController::class,'verify'])->middleware('throttle:8,10');
    Route::post('/resend-email-code',[AuthController::class,'resend'])->middleware('throttle:3,10');
    Route::middleware(['auth:sanctum', \App\Http\Middleware\ReparaliVerified::class])->get('/plan',fn (\Illuminate\Http\Request $r) => ReparaliPlan::state($r->user()));
});

// Webhook appelé uniquement par Stripe : signature cryptographique vérifiée dans le contrôleur.
Route::post('/reparali/stripe-webhook',[\App\Http\Controllers\Web\ReparaliBillingController::class,'webhook']);
