<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Garage;
use Illuminate\Database\Eloquent\Builder;

/** Toute lecture privée du portail doit être limitée au garage connecté. */
final class GarageScope
{
    public static function id(): int
    {
        return (int) (auth()->user()?->garage_id ?? 0);
    }

    public static function garage(): ?Garage
    {
        return Garage::query()->whereKey(self::id())->where('active', true)
            ->where('verified_partner', true)->first();
    }

    public static function appointments(): Builder
    {
        return Appointment::query()->where('garage_id', self::id());
    }
}
