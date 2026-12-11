<?php

use App\Http\Controllers\Web\GarageInvitationController;
use App\Http\Controllers\Web\GaragePageController;
use Illuminate\Support\Facades\Route;

// Routes Web avec protection CSRF (sessions Laravel), ajoutées depuis routes/web.php.
Route::get('/partenaires/{slug}', [GaragePageController::class, 'show'])->name('partners.show');
Route::post('/partenaires/{slug}/reserver', [GaragePageController::class, 'book'])
    ->middleware('throttle:3,10')->name('partners.book');
Route::get('/activer-garage/{token}', [GarageInvitationController::class, 'show'])
    ->middleware('throttle:12,1')->name('partners.invite');
Route::post('/activer-garage/{token}', [GarageInvitationController::class, 'accept'])
    ->middleware('throttle:5,10')->name('partners.invite.accept');
