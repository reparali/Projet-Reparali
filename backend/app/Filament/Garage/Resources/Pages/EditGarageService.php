<?php
namespace App\Filament\Garage\Resources\Pages;
use App\Filament\Garage\Resources\GarageServiceResource;
use Filament\Resources\Pages\EditRecord;
class EditGarageService extends EditRecord {
    protected static string $resource = GarageServiceResource::class;
    protected function mutateFormDataBeforeSave(array $data): array {
        abort_unless((int)auth()->user()?->garage_id === (int)$this->record->garage_id,403);
        return $data;
    }
}
