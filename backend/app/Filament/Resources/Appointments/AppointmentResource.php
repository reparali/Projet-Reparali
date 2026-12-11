<?php

namespace App\Filament\Resources\Appointments;

use App\Filament\Resources\Appointments\Pages;
use App\Models\Appointment;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AppointmentResource extends Resource
{
    protected static ?string $model = Appointment::class;
    protected static ?string $modelLabel = 'rendez-vous';
    protected static ?string $pluralModelLabel = 'rendez-vous';
    protected static ?string $navigationLabel = 'Rendez-vous';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';
    protected static string|\UnitEnum|null $navigationGroup = 'Réseau & réservations';
    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Demande du client')->schema([
                TextInput::make('client_name')->label('Nom du client')->disabled(),
                TextInput::make('client_contact')->label('Contact')->disabled(),
                Textarea::make('message')->label('Message')->disabled()->columnSpanFull(),
            ])->columns(2),
            Section::make('Traitement')->schema([
                Select::make('status')->label('Statut de la demande')
                    ->options([
                        'pending' => 'En attente',
                        'accepted' => 'Accepté',
                        'declined' => 'Refusé',
                        'cancelled' => 'Annulé',
                    ])->required(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('garage.name')->label('Garage')->searchable()->weight('semibold'),
                TextColumn::make('client_name')->label('Client')->searchable(),
                TextColumn::make('requested_day')->label('Date souhaitée')->date('d/m/Y')->sortable(),
                TextColumn::make('status')->label('Statut')->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'En attente', 'accepted' => 'Accepté',
                        'declined' => 'Refusé', 'cancelled' => 'Annulé', default => 'Inconnu',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning', 'accepted' => 'success',
                        'declined' => 'danger', default => 'gray',
                    }),
                TextColumn::make('created_at')->label('Réception')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')->options([
                    'pending' => 'En attente', 'accepted' => 'Accepté',
                    'declined' => 'Refusé', 'cancelled' => 'Annulé',
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('Aucune demande de rendez-vous')
            ->emptyStateDescription('Les demandes reçues depuis l’application mobile seront affichées ici.')
            ->emptyStateIcon('heroicon-o-calendar-days');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAppointments::route('/'),
            'edit' => Pages\EditAppointment::route('/{record}/edit'),
        ];
    }

    public static function canCreate(): bool { return false; }
    public static function canEdit($record): bool { return true; }
    public static function canDelete($record): bool { return false; }
}
