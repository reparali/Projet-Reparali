<?php

namespace App\Filament\Widgets;

use App\Models\Appointment;
use Filament\Widgets\Widget;

class DernieresDemandes extends Widget
{
    protected string $view = 'filament.widgets.dernieres-demandes';
    protected static ?int $sort = 4;
    protected int|string|array $columnSpan = 1;

    public function demandes(): \Illuminate\Database\Eloquent\Collection
    {
        return Appointment::query()
            ->with(['garage:id,name', 'user:id,name'])
            ->latest('created_at')->limit(5)->get();
    }
}
