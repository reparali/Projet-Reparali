<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('reparali:maintenance-alerts {--dry-run : Simulation sans e-mail}', function () {
    if(!$this->option('dry-run') && in_array(config('mail.default'),['log','array'],true)){ $this->error('Messagerie réelle non configurée.'); return 1; }
    $stats=app(\App\Services\ReparaliMaintenanceAlerts::class)->run((bool)$this->option('dry-run'));
    $this->info(json_encode($stats));return $stats['failed']?1:0;
})->purpose('Alertes d’entretien Réparali');
\Illuminate\Support\Facades\Schedule::command('reparali:maintenance-alerts')->dailyAt('08:00')->timezone('Indian/Reunion')->withoutOverlapping(120);

\Illuminate\Support\Facades\Schedule::call(fn()=>\Illuminate\Support\Facades\DB::table('reparali_v7_captcha')->where('expires_at','<=',now())->delete())->dailyAt('04:00')->timezone('Indian/Reunion')->name('reparali-v7-purge-captcha')->withoutOverlapping();
