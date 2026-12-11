<?php

use App\Http\Controllers\Web\ReparaliPrivacyController;
use Illuminate\Support\Facades\Route;

// Routes publiques : information accessible sans compte ni cookie optionnel.
Route::get('/reparali/confidentialite', [ReparaliPrivacyController::class, 'policy'])
    ->name('reparali.privacy.policy');

// Droits RGPD : uniquement sur le compte de la session courante.
Route::middleware('auth')->group(function () {
    Route::get('/reparali/mes-donnees', [ReparaliPrivacyController::class, 'center'])
        ->name('reparali.privacy.center');
    Route::post('/reparali/mes-donnees/export', [ReparaliPrivacyController::class, 'export'])
        ->middleware('throttle:3,60')->name('reparali.privacy.export');
    Route::post('/reparali/mes-donnees/preferences', [ReparaliPrivacyController::class, 'preferences'])
        ->middleware('throttle:10,60')->name('reparali.privacy.preferences');
    Route::post('/reparali/mes-donnees/demande', [ReparaliPrivacyController::class, 'request'])
        ->middleware('throttle:3,60')->name('reparali.privacy.request');
});
