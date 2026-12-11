<?php

namespace App\Filament\Garage\Resources;

use App\Filament\Garage\Resources\Pages;
use App\Models\Appointment;
use App\Support\GarageScope;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class GarageAppointmentResource extends Resource
{
    protected static ?string $model = Appointment::class;
    protected static ?string $modelLabel = 'rendez-vous';
    protected static ?string $pluralModelLabel = 'rendez-vous';
    protected static ?string $navigationLabel = 'Demandes clients';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-inbox-stack';
    protected static ?int $navigationSort = 1;

    public static function getEloquentQuery(): Builder
    {
        // Même garage pour la liste, l'ouverture des fiches et les actions.
        return parent::getEloquentQuery()->where('garage_id', GarageScope::id());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informations transmises par le client')
                ->description('Ces données concernent uniquement la demande adressée à votre garage.')
                ->schema([
                    TextInput::make('client_name')->label('Client')->disabled(),
                    TextInput::make('client_contact')->label('E-mail ou téléphone')->disabled(),
                    DatePicker::make('requested_day')->label('Date souhaitée')->displayFormat('d/m/Y')->disabled(),
                    TextInput::make('requested_time')->label('Heure souhaitée')->disabled(),
                    TextInput::make('service_label')->label('Prestation souhaitée')
                        ->default(fn (?Appointment $record) => $record?->service?->name ?? 'Intervention sur mesure')
                        ->disabled()->dehydrated(false),
                    Textarea::make('message')->label('Message du client')->rows(3)->disabled()->columnSpanFull(),
                ])->columns(2),
            Section::make('Décision du garage')
                ->description('Le nouveau statut sera visible par le client dans son application après actualisation.')
                ->schema([
                    Select::make('status')->label('Statut du rendez-vous')
                        ->options([
                            'pending' => 'En attente de décision',
                            'accepted' => 'Confirmer le rendez-vous',
                            'declined' => 'Refuser la demande',
                        ])->required(),
                    Textarea::make('internal_note')->label('Note interne (non transmise au client)')
                        ->maxLength(2000)->rows(3)->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('id')->label('RÉF.')->sortable()->formatStateUsing(fn($state) => '#'.$state),
            TextColumn::make('client_name')->label('Client')->searchable()->weight('bold')
                ->description(fn (Appointment $record) => $record->client_contact),
            TextColumn::make('service.name')->label('Prestation')->placeholder('Intervention sur mesure')->wrap(),
            TextColumn::make('requested_day')->label('Date')->date('d/m/Y')->sortable(),
            TextColumn::make('requested_time')->label('Heure')->formatStateUsing(fn($state) => $state ? substr((string)$state,0,5) : 'À convenir'),
            TextColumn::make('status')->label('Statut')->badge()
                ->formatStateUsing(fn($state) => match($state) {
                    'pending' => 'À traiter', 'accepted' => 'Confirmé',
                    'declined' => 'Refusé', 'cancelled' => 'Annulé', default => $state,
                })
                ->color(fn($state) => match($state) {
                    'pending' => 'warning', 'accepted' => 'success',
                    'declined' => 'danger', default => 'gray',
                }),
            TextColumn::make('source')->label('Origine')->formatStateUsing(fn($state) => $state==='site_web'?'Site Web':'Application'),
            TextColumn::make('created_at')->label('Reçue le')->dateTime('d/m/Y H:i')->sortable(),
        ])
        ->filters([
            SelectFilter::make('status')->label('Statut')->options([
                'pending'=>'À traiter','accepted'=>'Confirmé','declined'=>'Refusé','cancelled'=>'Annulé',
            ]),
            SelectFilter::make('source')->label('Origine')->options(['mobile'=>'Application','site_web'=>'Site Web']),
        ])
        ->recordActions([
            ViewAction::make()->label('Détails')->icon('heroicon-o-eye'),
            EditAction::make()->label('Décider')->icon('heroicon-o-check-circle')
                ->visible(fn (Appointment $record): bool => $record->status === 'pending'),
        ])
        ->recordUrl(fn (Appointment $record) => static::getUrl('view', ['record' => $record]))
        ->defaultSort('created_at', 'desc')->poll('20s')
        ->emptyStateHeading('Aucune demande pour le moment')
        ->emptyStateDescription('Une demande effectuée depuis l’application ou le site public de votre garage sera affichée automatiquement.')
        ->emptyStateIcon('heroicon-o-calendar-days');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListGarageAppointments::route('/'),
            'view' => Pages\ViewGarageAppointment::route('/{record}'),
            'edit' => Pages\EditGarageAppointment::route('/{record}/edit'),
        ];
    }

    public static function canCreate(): bool { return false; }
    public static function canView($record): bool { return GarageScope::id() > 0 && (int)$record->garage_id === GarageScope::id(); }
    public static function canEdit($record): bool { return self::canView($record) && $record->status === 'pending'; }
    public static function canDelete($record): bool { return false; }
}
