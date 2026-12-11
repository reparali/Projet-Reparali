<?php

namespace App\Filament\Garage\Resources;

use App\Filament\Garage\Resources\Pages;
use App\Models\GarageService;
use App\Support\GarageScope;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class GarageServiceResource extends Resource
{
    protected static ?string $model = GarageService::class;
    protected static ?string $modelLabel = 'prestation';
    protected static ?string $pluralModelLabel = 'prestations';
    protected static ?string $navigationLabel = 'Prestations & tarifs';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-wrench-screwdriver';
    protected static ?int $navigationSort = 3;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('garage_id', GarageScope::id());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Votre prestation')->description('Définissez une prestation réellement proposée par votre garage.')
                ->schema([
                    TextInput::make('name')->label('Nom de la prestation')->required()->maxLength(120),
                    Textarea::make('description')->label('Description pour les clients')->maxLength(1000)->columnSpanFull(),
                    TextInput::make('duration_minutes')->label('Durée indicative (minutes)')->numeric()->integer()->minValue(15)->maxValue(1440)->default(60)->required(),
                    TextInput::make('price_from')->label('Prix à partir de (€)')->numeric()->minValue(0)->maxValue(999999)->prefix('€'),
                    TextInput::make('sort_order')->label('Ordre d’affichage')->numeric()->integer()->minValue(0)->default(0),
                    Toggle::make('active')->label('Publier sur mon site')->default(false)
                        ->helperText('Activez uniquement lorsque vous confirmez proposer cette prestation.'),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('PRESTATION')->searchable()->weight('bold')
                ->description(fn (GarageService $record) => $record->description ? mb_strimwidth($record->description, 0, 75, '…') : 'Description à compléter'),
            TextColumn::make('duration_minutes')->label('DURÉE')->suffix(' min'),
            TextColumn::make('price_from')->label('TARIF')->money('EUR')->placeholder('Sur devis'),
            TextColumn::make('active')->label('PUBLICATION')->badge()
                ->formatStateUsing(fn($state) => $state ? 'En ligne' : 'Brouillon')
                ->color(fn($state) => $state ? 'success' : 'gray'),
        ])
        ->filters([SelectFilter::make('active')->label('Publication')
            ->options([1 => 'En ligne', 0 => 'Brouillon'])])
        ->recordActions([EditAction::make()->label('Modifier')])
        ->defaultSort('sort_order')->emptyStateHeading('Créez votre première prestation')
        ->emptyStateDescription('Publiez votre catalogue pour recevoir des demandes ciblées.');
    }

    public static function getPages(): array
    {
        return [
            'index'=>Pages\ListGarageServices::route('/'),
            'create'=>Pages\CreateGarageService::route('/create'),
            'edit'=>Pages\EditGarageService::route('/{record}/edit'),
        ];
    }

    public static function canCreate(): bool { return GarageScope::garage() !== null; }
    public static function canEdit($record): bool { return GarageScope::id() > 0 && (int)$record->garage_id === GarageScope::id(); }
    public static function canDelete($record): bool { return false; }
}
