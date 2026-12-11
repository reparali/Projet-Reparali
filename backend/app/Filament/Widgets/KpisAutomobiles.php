<?php

namespace App\Filament\Widgets;

use App\Models\Appointment;
use App\Models\Garage;
use App\Models\User;
use App\Models\Vehicle;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class KpisAutomobiles extends StatsOverviewWidget
{
    protected static ?int $sort = 2;
    protected int|string|array $columnSpan = 'full';
    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $pending = Appointment::query()->where('status', 'pending')->count();

        return [
            Stat::make('Automobilistes', number_format(User::query()->count(), 0, ',', ' '))
                ->description('Comptes enregistrés')->descriptionIcon('heroicon-m-user-group')->color('info'),
            Stat::make('Véhicules', number_format(Vehicle::query()->count(), 0, ',', ' '))
                ->description('Carnets actifs')->descriptionIcon('heroicon-m-truck')->color('primary'),
            Stat::make('Garages partenaires', number_format(Garage::query()->where('active', true)->where('verified_partner', true)->count(), 0, ',', ' '))
                ->description('Garages actifs et vérifiés')->descriptionIcon('heroicon-m-building-storefront')->color('success'),
            Stat::make('Demandes en attente', number_format($pending, 0, ',', ' '))
                ->description($pending > 0 ? 'À traiter' : 'Aucune demande en attente')
                ->descriptionIcon('heroicon-m-calendar-days')->color($pending > 0 ? 'warning' : 'success'),
        ];
    }
}
