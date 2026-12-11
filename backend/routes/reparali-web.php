<?php
use App\Http\Controllers\Web\ReparaliAuthController as Auth;
use App\Http\Controllers\Web\ReparaliSiteController as Site;
use App\Http\Controllers\Web\ReparaliBillingController as Billing;
use Illuminate\Support\Facades\Route;

Route::get('/reparali',[Site::class,'home'])->name('reparali.home');
Route::get('/login', fn () => redirect()->route('reparali.login'))->name('login');
Route::get('/reparali/garages',[Site::class,'garages'])->name('reparali.garages');
Route::get('/reparali/garages-google',fn()=>view('reparali.google-garages'))->name('reparali.google-garages');
Route::get('/reparali/connexion',[Auth::class,'form'])->defaults('mode','connexion')->name('reparali.login');
Route::get('/reparali/inscription',[Auth::class,'form'])->defaults('mode','inscription')->name('reparali.register.form');
Route::post('/reparali/inscription',[Auth::class,'register'])->middleware('throttle:4,10')->name('reparali.register');
Route::post('/reparali/connexion',[Auth::class,'login'])->middleware('throttle:8,1')->name('reparali.login.post');
Route::get('/reparali/verification',[Auth::class,'verifyForm'])->name('reparali.verify.form');
Route::post('/reparali/verification',[Auth::class,'verify'])->middleware('throttle:8,10')->name('reparali.verify');
Route::post('/reparali/renvoyer-code',[Auth::class,'resend'])->middleware('throttle:3,10')->name('reparali.resend');
Route::get('/reparali/mot-de-passe-oublie',[Auth::class,'forgot'])->name('password.request');
Route::post('/reparali/mot-de-passe-oublie',[Auth::class,'sendReset'])->middleware('throttle:3,10')->name('password.email');
Route::get('/reparali/reinitialiser/{token}',[Auth::class,'resetForm'])->name('password.reset');
Route::post('/reparali/reinitialiser',[Auth::class,'reset'])->middleware('throttle:5,10')->name('password.update');
Route::post('/reparali/deconnexion',[Auth::class,'logout'])->middleware('auth')->name('reparali.logout');
Route::middleware('auth')->group(function(){
    Route::get('/reparali/suggestions',[\App\Http\Controllers\Api\MaintenancePlanController::class,'suggestions'])->middleware('throttle:30,1')->name('reparali.suggestions');
    Route::post('/reparali/identifier',[\App\Http\Controllers\Api\MaintenancePlanController::class,'lookup'])->middleware('throttle:5,10')->name('reparali.lookup');
    Route::post('/reparali/programmes/{vehicle}',[\App\Http\Controllers\Api\MaintenancePlanController::class,'store'])->name('reparali.plans.store');
    Route::delete('/reparali/programmes/{vehicle}/{plan}',[\App\Http\Controllers\Api\MaintenancePlanController::class,'destroy'])->name('reparali.plans.delete');
    Route::post('/reparali/alertes-email',[\App\Http\Controllers\Api\MaintenancePlanController::class,'preferences'])->name('reparali.alerts.preferences');
    Route::get('/reparali/espace/{tab?}',[Site::class,'dashboard'])->name('reparali.app');
    Route::post('/reparali/vehicules',[Site::class,'vehicle'])->name('reparali.vehicle');
    Route::patch('/reparali/vehicules/{vehicle}',[Site::class,'updateVehicle'])->name('reparali.vehicle.update');
    Route::delete('/reparali/vehicules/{vehicle}',[Site::class,'deleteVehicle'])->name('reparali.vehicle.delete');
    Route::post('/reparali/entretiens',[Site::class,'maintenance'])->name('reparali.maintenance');
    Route::post('/reparali/entretiens/{maintenance}/document',[Site::class,'uploadMaintenanceDocument'])->name('reparali.maintenance.upload');
    Route::get('/reparali/entretiens/{maintenance}/document',[Site::class,'downloadMaintenanceDocument'])->name('reparali.maintenance.download');
    Route::delete('/reparali/entretiens/{maintenance}',[Site::class,'deleteMaintenance'])->name('reparali.maintenance.delete');
    Route::post('/reparali/rappels',[Site::class,'reminder'])->name('reparali.reminder');
    Route::patch('/reparali/rappels/{reminder}',[Site::class,'toggleReminder'])->name('reparali.reminder.toggle');
    Route::delete('/reparali/rappels/{reminder}',[Site::class,'deleteReminder'])->name('reparali.reminder.delete');
    Route::post('/reparali/reservations',[Site::class,'book'])->middleware('throttle:8,10')->name('reparali.book');
    Route::post('/reparali/reservations/{appointment}/annuler',[Site::class,'cancelBooking'])->name('reparali.booking.cancel');
    Route::post('/reparali/premium/checkout',[Billing::class,'checkout'])->middleware('throttle:4,10')->name('reparali.checkout');
    Route::post('/reparali/premium/gerer',[Billing::class,'portal'])->middleware('throttle:4,10')->name('reparali.billing.portal');
});

Route::get('/reparali/verification-robot',[\App\Http\Controllers\Api\ReparaliV7Controller::class,'captchaPage'])->middleware('throttle:20,1')->name('reparali.captcha');
Route::post('/reparali/verification-robot',[\App\Http\Controllers\Api\ReparaliV7Controller::class,'complete'])->middleware('throttle:10,1')->name('reparali.captcha.complete');
Route::get('/reparali/conditions',fn()=>view('reparali.conditions',['legal'=>\App\Services\ReparaliV7::legal()]))->name('reparali.conditions');
Route::get('/reparali/assistance',fn()=>view('reparali.assistance'))->name('reparali.assistance');
