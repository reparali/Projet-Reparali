<?php

namespace App\Filament\Garage\Resources\Pages;

use App\Filament\Garage\Resources\GarageAppointmentResource;
use App\Models\Appointment;
use App\Models\Garage;
use App\Support\GarageScope;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EditGarageAppointment extends EditRecord
{
    protected static string $resource = GarageAppointmentResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $decision = $data['status'] ?? 'pending';
        if (!in_array($decision, ['pending', 'accepted', 'declined'], true)) {
            throw ValidationException::withMessages(['data.status' => 'Décision invalide.']);
        }
        return DB::transaction(function () use ($record, $data, $decision): Model {
            $id = GarageScope::id();
            abort_unless($id > 0, 403);
            // Verrouiller le garage sérialise les confirmations simultanées de ce garage.
            Garage::query()->whereKey($id)->where('active', true)
                ->where('verified_partner', true)->lockForUpdate()->firstOrFail();
            $booking = Appointment::query()->where('garage_id', $id)
                ->whereKey($record->getKey())->lockForUpdate()->firstOrFail();

            if ($booking->status !== 'pending') {
                throw ValidationException::withMessages(['data.status' => 'Cette demande a déjà été traitée. Actualisez la page.']);
            }
            if ($decision === 'accepted' && $booking->requested_time) {
                $alreadyBooked = Appointment::query()->where('garage_id', $id)
                    ->whereDate('requested_day', $booking->requested_day->toDateString())
                    ->where('requested_time', $booking->requested_time)
                    ->where('status', 'accepted')->where('id', '!=', $booking->getKey())->exists();
                if ($alreadyBooked) {
                    throw ValidationException::withMessages(['data.status' => 'Cet horaire est déjà confirmé pour votre garage.']);
                }
            }
            $booking->update([
                'status' => $decision,
                'internal_note' => $data['internal_note'] ?? null,
                'processed_at' => $decision === 'pending' ? null : now(),
            ]);
            return $booking;
        });
    }

    protected function getRedirectUrl(): string
    {
        return GarageAppointmentResource::getUrl('index');
    }
}
