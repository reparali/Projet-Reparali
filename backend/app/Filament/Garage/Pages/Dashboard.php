<?php

namespace App\Filament\Garage\Pages;

use App\Filament\Garage\Widgets\GarageCockpit;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Vue d’ensemble';
    protected static ?string $navigationLabel = 'Vue d’ensemble';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-squares-2x2';
    protected static ?int $navigationSort = 0;

    public function getWidgets(): array
    {
        return [GarageCockpit::class];
    }

    public function getColumns(): int|array
    {
        return 1;
    }
}
