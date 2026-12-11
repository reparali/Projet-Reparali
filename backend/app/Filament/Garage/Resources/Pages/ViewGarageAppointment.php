<?php

namespace App\Filament\Garage\Resources\Pages;

use App\Filament\Garage\Resources\GarageAppointmentResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewGarageAppointment extends ViewRecord
{
    protected static string $resource = GarageAppointmentResource::class;

    protected function getHeaderActions(): array
    {
        return [EditAction::make()->label('Traiter la demande')
            ->visible(fn () => $this->record->status === 'pending')];
    }
}
