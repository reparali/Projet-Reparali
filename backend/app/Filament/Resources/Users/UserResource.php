<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages;
use App\Models\User;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class UserResource extends Resource
{
    protected static ?string $model = User::class;
    protected static ?string $modelLabel = 'utilisateur';
    protected static ?string $pluralModelLabel = 'utilisateurs';
    protected static ?string $navigationLabel = 'Utilisateurs';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';
    protected static string|\UnitEnum|null $navigationGroup = 'Administration';
    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nom complet')->searchable()->sortable()->weight('semibold'),
                TextColumn::make('email')->label('Adresse e-mail')->searchable()->copyable(),
                TextColumn::make('vehicles_count')->label('Véhicules')->counts('vehicles')->sortable()->alignCenter(),
                TextColumn::make('is_admin')->label('Rôle')->badge()
                    ->formatStateUsing(fn ($state): string => $state ? 'Administrateur' : 'Automobiliste')
                    ->color(fn ($state): string => $state ? 'info' : 'gray'),
                TextColumn::make('created_at')->label('Inscription')->date('d/m/Y')->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_admin')->label('Administrateur'),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('Aucun utilisateur')
            ->emptyStateDescription('Les comptes créés depuis l’application s’afficheront ici.')
            ->emptyStateIcon('heroicon-o-users');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListUsers::route('/')];
    }

    public static function canCreate(): bool { return false; }
    public static function canEdit($record): bool { return false; }
    public static function canDelete($record): bool { return false; }
}
