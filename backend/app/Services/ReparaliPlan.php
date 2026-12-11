<?php

namespace App\Services;

use App\Models\User;

final class ReparaliPlan
{
    public const FREE_VEHICLES = 1;
    public const FREE_MAINTENANCES = 20;
    public const FREE_REMINDERS = 3;

    public static function premium(?User $user): bool
    {
        if (!$user) return false;
        if ($user->reparali_trial_ends_at && $user->reparali_trial_ends_at->isFuture()) return true;
        return $user->reparali_subscription_status === 'active'
            && $user->reparali_premium_until && $user->reparali_premium_until->isFuture();
    }

    public static function state(?User $user): array
    {
        if (!$user) return ['tier' => 'free', 'premium' => false];
        $trial = $user->reparali_trial_ends_at && $user->reparali_trial_ends_at->isFuture();
        $paid = $user->reparali_subscription_status === 'active'
            && $user->reparali_premium_until && $user->reparali_premium_until->isFuture();
        return [
            'tier' => $paid ? 'premium' : ($trial ? 'trial' : 'free'),
            'premium' => (bool) ($trial || $paid),
            'trial_ends_at' => $user->reparali_trial_ends_at?->toIso8601String(),
            'premium_until' => $user->reparali_premium_until?->toIso8601String(),
            'subscription_status' => $user->reparali_subscription_status,
            'limits' => ['vehicles' => self::premium($user) ? null : self::FREE_VEHICLES,
                'maintenances' => self::premium($user) ? null : self::FREE_MAINTENANCES,
                'reminders' => self::premium($user) ? null : self::FREE_REMINDERS],
        ];
    }

    public static function allowVehicle(User $user): bool
    {
        return self::premium($user) || $user->vehicles()->count() < self::FREE_VEHICLES;
    }

    public static function allowMaintenance(User $user): bool
    {
        return self::premium($user) || \App\Models\Maintenance::whereIn('vehicle_id', $user->vehicles()->select('id'))->count() < self::FREE_MAINTENANCES;
    }

    public static function allowReminder(User $user): bool
    {
        return self::premium($user) || \App\Models\Reminder::whereIn('vehicle_id', $user->vehicles()->select('id'))->count() < self::FREE_REMINDERS;
    }
}
