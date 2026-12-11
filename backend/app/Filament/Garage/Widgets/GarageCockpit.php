<?php

namespace App\Filament\Garage\Widgets;

use App\Models\GarageService;
use App\Support\GarageScope;
use Carbon\Carbon;
use Filament\Widgets\Widget;

class GarageCockpit extends Widget
{
    protected string $view = 'filament.garage.widgets.garage-cockpit';
    protected int|string|array $columnSpan = 'full';

    public function getCockpitData(): array
    {
        $garage = GarageScope::garage();
        $base = fn () => GarageScope::appointments();
        $today = today();
        $start = now()->startOfMonth();
        $end = now()->endOfMonth();

        $counts = [
            'pending' => $base()->where('status', 'pending')->count(),
            'confirmed' => $base()->where('status', 'accepted')->count(),
            'upcoming' => $base()->where('status', 'accepted')->whereDate('requested_day', '>=', $today)->count(),
            'month' => $base()->whereBetween('created_at', [$start, $end])->count(),
            'services' => GarageService::query()->where('garage_id', GarageScope::id())->where('active', true)->count(),
        ];

        $pending = $base()->with('service:id,name')->where('status', 'pending')
            ->orderBy('created_at')->limit(5)->get();

        $next = $base()->with('service:id,name')->where('status', 'accepted')
            ->whereDate('requested_day', '>=', $today)
            ->orderBy('requested_day')->orderBy('requested_time')->limit(5)->get();

        $chart = collect(range(6, 0))->map(function (int $offset) use ($base, $today) {
            $day = $today->copy()->subDays($offset);
            return [
                'label' => $day->translatedFormat('D'),
                'date' => $day->format('d/m'),
                'count' => $base()->whereDate('created_at', $day)->count(),
            ];
        })->all();
        $peak = max(1, ...array_column($chart, 'count'));

        return compact('garage', 'counts', 'pending', 'next', 'chart', 'peak');
    }
}
