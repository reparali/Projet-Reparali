<?php

namespace App\Providers\Filament;

use App\Filament\Garage\Pages\Dashboard;
use App\Filament\Garage\Pages\Clients;
use App\Filament\Garage\Pages\Planning;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class GaragePanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel->id('garage')->path('garage')->login()->darkMode(false)
            ->brandName('Réparali  ·  PARTENAIRES')
            ->brandLogo(asset('reparali-assets/logo-officiel.png'))
            ->favicon(asset('reparali-assets/icon-192.png'))
            ->colors(['primary' => Color::Orange])
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): HtmlString => new HtmlString(
                '<link rel="stylesheet" href="'.e(asset('css/garage-studio-v3-v701.css')).'?v=3" />'
            ))
            ->renderHook(\Filament\View\PanelsRenderHook::HEAD_END, fn()=>new \Illuminate\Support\HtmlString('<link rel="stylesheet" href="'.e(asset('reparali-assets/v7-admin.css')).'?v=701">'))
            ->discoverResources(in:app_path('Filament/Garage/Resources'),for:'App\\Filament\\Garage\\Resources')
            ->pages([Dashboard::class, Planning::class, Clients::class])
            ->middleware([
                EncryptCookies::class, AddQueuedCookiesToResponse::class, StartSession::class,
                AuthenticateSession::class, ShareErrorsFromSession::class, VerifyCsrfToken::class,
                SubstituteBindings::class, DisableBladeIconComponents::class, DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([Authenticate::class]);
    }
}
