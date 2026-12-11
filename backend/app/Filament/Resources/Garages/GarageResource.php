<?php

namespace App\Filament\Resources\Garages;

use App\Filament\Resources\Garages\Pages;
use App\Models\Garage;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class GarageResource extends Resource
{
    protected static ?string $model = Garage::class;
    protected static ?string $modelLabel = 'garage';
    protected static ?string $pluralModelLabel = 'garages';
    protected static ?string $navigationLabel = 'Garages partenaires';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-storefront';
    protected static string|\UnitEnum|null $navigationGroup = 'Réseau & réservations';
    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identité du garage')->description('Informations affichées aux automobilistes')->schema([
                TextInput::make('name')->label('Nom du garage')->required()->maxLength(255),
                TextInput::make('city')->label('Ville')->maxLength(255),
                TextInput::make('address')->label('Adresse')->maxLength(255)->columnSpanFull(),
                Textarea::make('description')->label('Présentation publique')->rows(4)->maxLength(3000)->columnSpanFull(),
                TextInput::make('speciality')->label('Spécialité')->maxLength(120),
                TextInput::make('opening_hours')->label('Horaires publics')->maxLength(255),
                TextInput::make('logo_url')->label('Logo officiel (URL HTTPS)')->url()->maxLength(2048)->columnSpanFull(),
            ])->columns(2),
            Section::make('Coordonnées')->schema([
                TextInput::make('phone')->label('Téléphone')->tel()->maxLength(50),
                TextInput::make('email')->label('E-mail')->email()->maxLength(255),
                TextInput::make('website')->label('Site internet')->url()->maxLength(255)->columnSpanFull(),
                TextInput::make('latitude')->label('Latitude')->numeric()->minValue(-90)->maxValue(90),
                TextInput::make('longitude')->label('Longitude')->numeric()->minValue(-180)->maxValue(180),
            ])->columns(2),
            Section::make('Publication & partenariat')->description('Le site devient public lorsque le garage est actif et vérifié. L’invitation d’accès est envoyée à l’e-mail de contact.') ->schema([
                Toggle::make('active')->label('Garage visible dans l’application')->default(true),
                Toggle::make('verified_partner')->label('Partenaire vérifié')->default(false),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Établissement')->searchable()->sortable()->weight('semibold'),
                TextColumn::make('city')->label('Ville')->searchable()->placeholder('Non renseignée'),
                TextColumn::make('slug')->label('Site généré')->formatStateUsing(fn($state) => '/partenaires/'.$state)
                    ->url(fn(Garage $record) => $record->slug ? route('partners.show',['slug'=>$record->slug]) : null)
                    ->openUrlInNewTab()->copyable(),
                TextColumn::make('phone')->label('Téléphone')->copyable()->placeholder('—'),
                IconColumn::make('verified_partner')->label('Vérifié')->boolean()->alignCenter(),
                IconColumn::make('active')->label('Visible')->boolean()->alignCenter(),
                TextColumn::make('created_at')->label('Ajout')->date('d/m/Y')->sortable(),
            ])
            ->filters([
                TernaryFilter::make('verified_partner')->label('Partenaire vérifié'),
                TernaryFilter::make('active')->label('Garage actif'),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('Créez votre premier garage partenaire')
            ->emptyStateDescription('Ajoutez un établissement pour commencer à construire votre réseau local.')
            ->emptyStateIcon('heroicon-o-building-storefront');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListGarages::route('/'),
            'create' => Pages\CreateGarage::route('/create'),
            'edit' => Pages\EditGarage::route('/{record}/edit'),
        ];
    }

    public static function canCreate(): bool { return true; }
    public static function canEdit($record): bool { return true; }
    public static function canDelete($record): bool { return false; }
}
