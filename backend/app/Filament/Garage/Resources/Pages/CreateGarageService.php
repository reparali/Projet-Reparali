<?php
namespace App\Filament\Garage\Resources\Pages;
use App\Filament\Garage\Resources\GarageServiceResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
class CreateGarageService extends CreateRecord {
    protected static string $resource = GarageServiceResource::class;
    protected function handleRecordCreation(array $data): Model {
        $garage = auth()->user()?->garage;
        abort_unless($garage && $garage->active && $garage->verified_partner,403);
        return $garage->services()->create($data);
    }
}
