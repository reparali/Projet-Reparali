<?php

namespace App\Filament\Garage\Pages;

use App\Support\GarageScope;
use Filament\Pages\Page;

class Clients extends Page
{
    protected string $view = 'filament.garage.pages.clients';
    protected static ?string $title = 'Mes clients';
    protected static ?string $navigationLabel = 'Mes clients';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';
    protected static ?int $navigationSort = 5;

    public string $search = '';

    public function clientData(): array
    {
        $q = GarageScope::appointments();
        $search = trim($this->search);
        if ($search !== '') {
            $like = '%' . addcslashes(mb_substr($search, 0, 70), '%_\\') . '%';
            $q->where(function ($nested) use ($like) {
                $nested->where('client_name', 'like', $like)->orWhere('client_contact', 'like', $like);
            });
        }
        $clients = $q->select('client_contact')
            ->selectRaw('MAX(client_name) AS client_name')
            ->selectRaw('COUNT(*) AS request_count')
            ->selectRaw('MAX(created_at) AS last_contact')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS confirmed_count', ['accepted'])
            ->groupBy('client_contact')->orderByDesc('last_contact')->limit(60)->get();

        return [
            'clients' => $clients,
            'count' => GarageScope::appointments()->distinct('client_contact')->count('client_contact'),
        ];
    }
}
