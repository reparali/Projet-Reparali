<x-filament-widgets::widget>
    <section class="ca-feed" aria-label="Dernières demandes de rendez-vous">
        <header class="ca-feed__head">
            <div>
                <p class="ca-label">SUIVI DES OPÉRATIONS</p>
                <h3>Derniers rendez-vous</h3>
            </div>
            <a href="{{ url('/admin/appointments') }}" class="ca-link">Tout voir <span aria-hidden="true">↗</span></a>
        </header>
        @php($demandes = $this->demandes())
        @forelse ($demandes as $demande)
            <div class="ca-feed__row">
                <div class="ca-feed__icon">{{ strtoupper(mb_substr($demande->garage?->name ?? 'G', 0, 1)) }}</div>
                <div class="ca-feed__info">
                    <strong>{{ $demande->garage?->name ?? 'Garage indisponible' }}</strong>
                    <span>{{ $demande->client_name }} · {{ $demande->requested_day?->format('d/m/Y') ?? 'Date à confirmer' }}</span>
                </div>
                <span class="ca-status ca-status--{{ $demande->status }}">{{ match ($demande->status) { 'pending' => 'En attente', 'accepted' => 'Accepté', 'declined' => 'Refusé', 'cancelled' => 'Annulé', default => 'À vérifier' } }}</span>
            </div>
        @empty
            <div class="ca-feed__empty">
                <div class="ca-feed__empty-icon">↗</div>
                <strong>Aucune demande pour le moment</strong>
                <p>Les prochains rendez-vous apparaîtront ici automatiquement.</p>
            </div>
        @endforelse
    </section>
</x-filament-widgets::widget>
