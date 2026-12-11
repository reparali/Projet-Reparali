<?php

namespace App\Filament\Widgets;

use App\Models\Appointment;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;

class ActiviteMensuelle extends ChartWidget
{
    protected ?string $heading = 'Activité de la plateforme';
    protected ?string $description = 'Nouveaux véhicules et demandes des 6 derniers mois';
    protected static ?int $sort = 3;
    protected int|string|array $columnSpan = 1;
    protected ?string $pollingInterval = null;

    protected function getData(): array
    {
        $months = collect(range(5, 0))->map(fn (int $offset) => CarbonImmutable::now()->startOfMonth()->subMonths($offset));
        $start = $months->first();

        $vehicles = Vehicle::query()->where('created_at', '>=', $start)->get(['created_at']);
        $appointments = Appointment::query()->where('created_at', '>=', $start)->get(['created_at']);

        return [
            'datasets' => [
                [
                    'label' => 'Véhicules',
                    'data' => $months->map(fn ($month) => $vehicles->filter(fn ($row) => $row->created_at->format('Y-m') === $month->format('Y-m'))->count())->all(),
                    'borderColor' => '#45DCCB',
                    'backgroundColor' => 'rgba(69,220,203,0.13)',
                    'fill' => true,
                    'tension' => 0.38,
                ],
                [
                    'label' => 'Demandes',
                    'data' => $months->map(fn ($month) => $appointments->filter(fn ($row) => $row->created_at->format('Y-m') === $month->format('Y-m'))->count())->all(),
                    'borderColor' => '#8191FF',
                    'backgroundColor' => 'rgba(129,145,255,0.10)',
                    'fill' => true,
                    'tension' => 0.38,
                ],
            ],
            'labels' => $months->map(fn ($month) => ucfirst($month->locale('fr')->isoFormat('MMM YY')))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
