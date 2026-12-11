<?php
namespace App\Filament\Garage\Resources\Pages;
use App\Filament\Garage\Resources\GarageProfileResource;
use Filament\Resources\Pages\EditRecord;
class EditGarageProfile extends EditRecord {
    protected static string $resource = GarageProfileResource::class;
    protected function mutateFormDataBeforeSave(array $data): array {
        abort_unless((int)auth()->user()?->garage_id === (int)$this->record->id,403);
        return $data;
    }
}
