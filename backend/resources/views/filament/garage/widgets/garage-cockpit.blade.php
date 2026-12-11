<x-filament-widgets::widget>
    @php($data = $this->getCockpitData())
    @php($garage = $data['garage'])
    @php($k = $data['counts'])
    <div class="ca-studio" wire:poll.20s>
        <div class="ca-hero">
            <div class="ca-hero-main">
                <div class="ca-eyebrow"><span class="ca-live-dot"></span> CENTRE DE COMMANDE · {{ now()->translatedFormat('l d F Y') }}</div>
                <h1>Bonjour, {{ auth()->user()?->name ? explode(' ', trim(auth()->user()->name))[0] : 'partenaire' }}<span class="ca-hero-point">.</span></h1>
                <p>Pilotez votre atelier, suivez les demandes clients et restez à jour en temps réel.</p>
                <div class="ca-hero-actions">
                    <a class="ca-btn ca-btn-primary" href="{{ \App\Filament\Garage\Resources\GarageAppointmentResource::getUrl('index') }}">Voir les demandes <span aria-hidden="true">↗</span></a>
                    @if($garage?->slug)
                    <a class="ca-btn ca-btn-glass" href="{{ $garage->publicUrl() }}" target="_blank" rel="noopener noreferrer">Page du garage <span aria-hidden="true">↗</span></a>
                    @endif
                </div>
            </div>
            <div class="ca-hero-brand">
                <div class="ca-brand-symbol">R<span>974</span></div>
                <div class="ca-brand-line"></div>
                <div class="ca-brand-name">{{ $garage?->name ?? 'Mon établissement' }}</div>
                <div class="ca-brand-caption">ESPACE PARTENAIRE</div>
                <div class="ca-status-pill"><span class="ca-live-dot"></span> {{ $garage?->active && $garage?->verified_partner ? 'Partenaire actif' : 'Compte à vérifier' }}</div>
            </div>
        </div>

        <div class="ca-section-top"><div><div class="ca-kicker">VUE D’ENSEMBLE</div><h2>Votre activité en un coup d’œil</h2></div><span class="ca-refresh"><span class="ca-live-dot"></span> Actualisation toutes les 20 s</span></div>
        <div class="ca-kpi-grid">
            <a class="ca-kpi ca-kpi-highlight" href="{{ \App\Filament\Garage\Resources\GarageAppointmentResource::getUrl('index') }}">
                <div class="ca-kpi-header"><span>Demandes à traiter</span><span class="ca-kpi-icon">↗</span></div>
                <strong>{{ number_format($k['pending'],0,',',' ') }}</strong>
                <div class="ca-kpi-bottom"><span class="ca-kpi-tag ca-amber">À confirmer</span> Les nouvelles demandes</div>
            </a>
            <div class="ca-kpi"><div class="ca-kpi-header"><span>Rendez-vous confirmés</span><span class="ca-kpi-icon">✓</span></div><strong>{{ number_format($k['confirmed'],0,',',' ') }}</strong><div class="ca-kpi-bottom"><span class="ca-kpi-tag ca-green">Validés</span> Au total</div></div>
            <div class="ca-kpi"><div class="ca-kpi-header"><span>Rendez-vous à venir</span><span class="ca-kpi-icon">▣</span></div><strong>{{ number_format($k['upcoming'],0,',',' ') }}</strong><div class="ca-kpi-bottom"><span class="ca-kpi-tag ca-blue">Agenda</span> Aujourd’hui et après</div></div>
            <div class="ca-kpi"><div class="ca-kpi-header"><span>Demandes ce mois</span><span class="ca-kpi-icon">▥</span></div><strong>{{ number_format($k['month'],0,',',' ') }}</strong><div class="ca-kpi-bottom"><span class="ca-kpi-tag ca-teal">+ Suivi</span> Toutes provenances</div></div>
        </div>

        <div class="ca-dash-columns">
            <section class="ca-panel ca-panel-requests">
                <div class="ca-panel-head"><div><div class="ca-kicker">PRIORITÉ DU JOUR</div><h3>Demandes en attente</h3><p>Les plus anciennes d’abord, pour ne laisser aucun client sans réponse.</p></div><a class="ca-link" href="{{ \App\Filament\Garage\Resources\GarageAppointmentResource::getUrl('index') }}">Tout voir ↗</a></div>
                @forelse($data['pending'] as $booking)
                <a class="ca-booking-row" href="{{ \App\Filament\Garage\Resources\GarageAppointmentResource::getUrl('edit', ['record'=>$booking]) }}">
                    <div class="ca-avatar">{{ mb_strtoupper(mb_substr($booking->client_name ?: 'C', 0, 1)) }}</div>
                    <div class="ca-booking-info"><strong>{{ $booking->client_name }}</strong><span>{{ $booking->service?->name ?? 'Intervention personnalisée' }} · {{ $booking->requested_day?->format('d/m/Y') ?? 'Date à définir' }}</span></div>
                    <span class="ca-chip ca-chip-pending">À traiter</span><span class="ca-row-arrow">↗</span>
                </a>
                @empty
                    <div class="ca-empty"><div class="ca-empty-icon">✓</div><strong>Tout est à jour</strong><span>Aucune demande en attente pour le moment.</span></div>
                @endforelse
            </section>
            <section class="ca-panel ca-panel-activity">
                <div class="ca-panel-head"><div><div class="ca-kicker">ACTIVITÉ</div><h3>Demandes reçues</h3><p>Évolution sur les 7 derniers jours.</p></div><span class="ca-muted-pill">7 jours</span></div>
                <div class="ca-chart" role="img" aria-label="Graphique des demandes reçues chaque jour depuis 7 jours">
                    @foreach($data['chart'] as $bar)
                        <div class="ca-chart-col" title="{{ $bar['date'] }} : {{ $bar['count'] }} demande(s)">
                            <span class="ca-chart-value">{{ $bar['count'] }}</span>
                            <div class="ca-bar-track"><div class="ca-bar" style="height: {{ max(4, round(100*$bar['count']/$data['peak'])) }}%"></div></div>
                            <span class="ca-chart-label">{{ $bar['label'] }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="ca-inline-stat"><span class="ca-inline-icon">▧</span><div><strong>{{ $k['services'] }} prestation{{ $k['services']>1?'s':'' }} en ligne</strong><span>Visible{{ $k['services']>1?'s':'' }} sur votre site public</span></div><a href="{{ \App\Filament\Garage\Resources\GarageServiceResource::getUrl('index') }}">Gérer ↗</a></div>
            </section>
        </div>

        <section class="ca-panel ca-next-panel">
            <div class="ca-panel-head"><div><div class="ca-kicker">PLANNING</div><h3>Les prochains rendez-vous</h3><p>Uniquement les rendez-vous acceptés de votre garage.</p></div><a class="ca-link" href="{{ \App\Filament\Garage\Pages\Planning::getUrl() }}">Voir le planning ↗</a></div>
            <div class="ca-next-grid">
                @forelse($data['next'] as $booking)
                    <div class="ca-next-item"><div class="ca-date-box"><strong>{{ $booking->requested_day?->format('d') }}</strong><span>{{ $booking->requested_day?->translatedFormat('M') }}</span></div><div><strong>{{ $booking->client_name }}</strong><span>{{ $booking->service?->name ?? 'Intervention personnalisée' }}</span><small>{{ $booking->requested_time ? substr($booking->requested_time,0,5) : 'Horaire à convenir' }}</small></div><span class="ca-chip ca-chip-accepted">Confirmé</span></div>
                @empty
                    <div class="ca-empty ca-empty-inline"><div class="ca-empty-icon">▣</div><strong>Le planning est libre</strong><span>Les rendez-vous confirmés s’afficheront ici.</span></div>
                @endforelse
            </div>
        </section>
        <div class="ca-footer-note"><span class="ca-live-dot"></span> Données en direct depuis Réparali · Seul votre établissement est affiché.</div>
    </div>
</x-filament-widgets::widget>
