<?php
namespace App\Filament\Garage\Widgets;

use Filament\Widgets\Widget;

class GarageActivity extends Widget
{
    protected string $view = 'filament.garage.widgets.garage-activity';
    protected int|string|array $columnSpan = 'full';
}
