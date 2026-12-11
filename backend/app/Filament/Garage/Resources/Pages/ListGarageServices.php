<?php
namespace App\Filament\Garage\Resources\Pages;
use App\Filament\Garage\Resources\GarageServiceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
class ListGarageServices extends ListRecords {
    protected static string $resource = GarageServiceResource::class;
    protected function getHeaderActions(): array { return [CreateAction::make()]; }
}
