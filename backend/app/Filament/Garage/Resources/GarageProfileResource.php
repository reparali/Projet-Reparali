<?php
namespace App\Filament\Garage\Resources;

use App\Filament\Garage\Resources\Pages;
use App\Models\Garage;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class GarageProfileResource extends Resource
{
    protected static ?string $model = Garage::class;
    protected static ?string $modelLabel = 'établissement';
    protected static ?string $pluralModelLabel = 'mon établissement';
    protected static ?string $navigationLabel = 'Site de mon garage';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-storefront';
    protected static ?int $navigationSort = 3;
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereKey(auth()->user()?->garage_id ?? 0);
    }
    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Présentation publique')->description('Vos modifications apparaîtront sur votre page partenaire.')->schema([
                TextInput::make('name')->label('Nom commercial')->required()->maxLength(255),
                TextInput::make('speciality')->label('Spécialité')->maxLength(120),
                Textarea::make('description')->label('Présentation du garage')->rows(5)->maxLength(3000)->columnSpanFull(),
                TextInput::make('opening_hours')->label('Horaires affichés')->maxLength(255)->columnSpanFull(),
                TextInput::make('logo_url')->label('URL HTTPS du logo (logo officiel seulement)')->url()->maxLength(2048)->columnSpanFull(),
            ])->columns(2),
            Section::make('Coordonnées publiques')->schema([
                TextInput::make('address')->label('Adresse')->maxLength(255),
                TextInput::make('city')->label('Ville')->maxLength(255),
                TextInput::make('phone')->label('Téléphone')->tel()->maxLength(50),
                TextInput::make('email')->label('E-mail')->email()->maxLength(255),
                TextInput::make('website')->label('Site d’entreprise')->url()->maxLength(255)->columnSpanFull(),
            ])->columns(2),
        ]);
    }
    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Mon garage')->weight('semibold'),
            TextColumn::make('city')->label('Ville'),
            TextColumn::make('slug')->label('Adresse Web')->formatStateUsing(fn($state)=>'/partenaires/'.$state),
        ]);
    }
    public static function getPages(): array
    {
        return ['index'=>Pages\ListGarageProfiles::route('/'),'edit'=>Pages\EditGarageProfile::route('/{record}/edit')];
    }
    public static function canCreate(): bool {return false;}
    public static function canEdit($record): bool {return (int)auth()->user()?->garage_id === (int)$record->id;}
    public static function canDelete($record): bool {return false;}
}
