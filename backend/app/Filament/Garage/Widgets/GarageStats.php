<?php
namespace App\Filament\Garage\Widgets;

use App\Models\Appointment;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class GarageStats extends StatsOverviewWidget
{
    protected int|string|array $columnSpan = 'full';
    protected ?string $pollingInterval = '20s';
    protected function getStats(): array
    {
        $id = auth()->user()?->garage_id ?? 0;
        $q = fn() => Appointment::query()->where('garage_id',$id);
        return [
            Stat::make('Demandes à traiter', $q()->where('status','pending')->count())
                ->description('Nouveaux rendez-vous à confirmer')->descriptionIcon('heroicon-m-inbox-stack')->color('warning'),
            Stat::make('Confirmés', $q()->where('status','accepted')->count())
                ->description('Rendez-vous acceptés')->descriptionIcon('heroicon-m-check-circle')->color('success'),
            Stat::make('À venir', $q()->where('status','accepted')->where('requested_day','>=',today())->count())
                ->description('Demandes confirmées à venir')->descriptionIcon('heroicon-m-calendar-days')->color('primary'),
            Stat::make('Demandes ce mois', $q()->whereBetween('created_at',[now()->startOfMonth(),now()->endOfMonth()])->count())
                ->description('Toutes les sources confondues')->descriptionIcon('heroicon-m-chart-bar')->color('info'),
        ];
    }
}
