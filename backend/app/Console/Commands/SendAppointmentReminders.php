<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Services\GarageNotifications;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SendAppointmentReminders extends Command
{
    protected $signature = 'carnet:appointment-reminders {--dry-run : Afficher sans envoyer}';
    protected $description = 'Mettre en file les rappels des rendez-vous confirmés pour demain à La Réunion';

    public function handle(GarageNotifications $notifications): int
    {
        $tomorrow = Carbon::now('Indian/Reunion')->addDay()->toDateString();
        $ids = Appointment::query()
            ->where('status', 'accepted')
            ->whereDate('requested_day', $tomorrow)
            ->whereNull('reminder_queued_at')
            ->pluck('id');

        if ($this->option('dry-run')) {
            $this->info('Rappels potentiels pour '.$tomorrow.' : '.$ids->count());
            return self::SUCCESS;
        }

        $queued = 0;
        foreach ($ids as $id) {
            DB::transaction(function () use ($id, $notifications, &$queued) {
                $booking = Appointment::query()->whereKey($id)->whereNull('reminder_queued_at')
                    ->where('status', 'accepted')->lockForUpdate()->first();
                if (!$booking) return;
                // Le marquage est atomique avec l'enregistrement du job après commit.
                $booking->forceFill(['reminder_queued_at' => now()])->save();
                $notifications->reminder($booking);
                $queued++;
            });
        }
        $this->info('Rappels mis en file : '.$queued);
        return self::SUCCESS;
    }
}
