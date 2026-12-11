<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\AccueilHero;
use App\Filament\Widgets\KpisAutomobiles;
use App\Filament\Widgets\ActiviteMensuelle;
use App\Filament\Widgets\DernieresDemandes;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Vue d’ensemble';
    protected static ?string $navigationLabel = 'Vue d’ensemble';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-squares-2x2';

    public function getWidgets(): array
    {
        return [
            AccueilHero::class,
            KpisAutomobiles::class,
            ActiviteMensuelle::class,
            DernieresDemandes::class,
        ];
    }

    public function getColumns(): int|array
    {
        return ['md' => 2];
    }
}
