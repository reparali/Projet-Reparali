<?php

namespace App\Filament\Resources\Vehicles;

use App\Filament\Resources\Vehicles\Pages;
use App\Models\Vehicle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class VehicleResource extends Resource
{
    protected static ?string $model = Vehicle::class;
    protected static ?string $modelLabel = 'véhicule';
    protected static ?string $pluralModelLabel = 'véhicules';
    protected static ?string $navigationLabel = 'Véhicules';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-truck';
    protected static string|\UnitEnum|null $navigationGroup = 'Parc automobile';
    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nickname')->label('Véhicule')->searchable()->weight('semibold'),
                TextColumn::make('plate')->label('Immatriculation')->searchable()->badge()->color('info')->placeholder('Non renseignée'),
                TextColumn::make('brand')->label('Marque')->searchable()->sortable(),
                TextColumn::make('model')->label('Modèle')->searchable(),
                TextColumn::make('user.email')->label('Propriétaire')->searchable(),
                TextColumn::make('current_km')->label('Kilométrage')->numeric()->suffix(' km')->sortable(),
                TextColumn::make('created_at')->label('Ajouté le')->date('d/m/Y')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('Aucun véhicule enregistré')
            ->emptyStateDescription('Les véhicules ajoutés depuis l’application mobile apparaîtront automatiquement ici.')
            ->emptyStateIcon('heroicon-o-truck');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListVehicles::route('/')];
    }

    public static function canCreate(): bool { return false; }
    public static function canEdit($record): bool { return false; }
    public static function canDelete($record): bool { return false; }
}
