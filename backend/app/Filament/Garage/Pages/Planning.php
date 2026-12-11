<?php

namespace App\Filament\Garage\Pages;

use App\Filament\Garage\Resources\GarageAppointmentResource;
use App\Support\GarageScope;
use Carbon\Carbon;
use Filament\Pages\Page;

class Planning extends Page
{
    protected string $view = 'filament.garage.pages.planning';
    protected static ?string $title = 'Planning de l’atelier';
    protected static ?string $navigationLabel = 'Planning';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar';
    protected static ?int $navigationSort = 2;

    public int $weekOffset = 0;

    public function previousWeek(): void { $this->weekOffset = max(-4, $this->weekOffset - 1); }
    public function nextWeek(): void { $this->weekOffset = min(12, $this->weekOffset + 1); }
    public function currentWeek(): void { $this->weekOffset = 0; }

    public function weekData(): array
    {
        $start = today()->startOfWeek(Carbon::MONDAY)->addWeeks($this->weekOffset);
        $end = $start->copy()->addDays(6);
        $bookings = GarageScope::appointments()->with('service:id,name')
            ->whereBetween('requested_day', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->whereIn('status', ['pending', 'accepted'])
            ->orderBy('requested_day')->orderBy('requested_time')->limit(300)->get();
        $groups = $bookings->groupBy(fn ($row) => $row->requested_day->format('Y-m-d'));
        $days = collect(range(0, 6))->map(function ($i) use ($start, $groups) {
            $date = $start->copy()->addDays($i);
            return [
                'date' => $date,
                'key' => $date->format('Y-m-d'),
                'bookings' => $groups->get($date->format('Y-m-d'), collect()),
            ];
        })->all();

        return [
            'days' => $days,
            'start' => $start,
            'end' => $end,
            'total' => $bookings->count(),
            'pending' => $bookings->where('status', 'pending')->count(),
            'listUrl' => GarageAppointmentResource::getUrl('index'),
        ];
    }
}
