<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;

class AccueilHero extends Widget
{
    protected string $view = 'filament.widgets.accueil-hero';
    protected int|string|array $columnSpan = 'full';
    protected static ?int $sort = 1;
    protected static ?bool $isLazyLoaded = false;
}
