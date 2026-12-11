<x-filament-panels::page>
    @php($data = $this->weekData())
    <div class="ca-studio ca-inner" wire:poll.30s>
        <div class="ca-page-intro"><div><div class="ca-kicker">ATELIER · AGENDA</div><p>Organisez vos interventions. Les demandes en attente ne bloquent pas encore un créneau confirmé.</p></div><a class="ca-btn ca-btn-primary" href="{{ $data['listUrl'] }}">Gérer les demandes ↗</a></div>
        <div class="ca-calendar-tools">
            <div class="ca-calendar-title"><strong>{{ $data['start']->translatedFormat('d F') }} — {{ $data['end']->translatedFormat('d F Y') }}</strong><span>{{ $data['total'] }} rendez-vous ou demande{{ $data['total']>1?'s':'' }} · {{ $data['pending'] }} en attente</span></div>
            <div class="ca-calendar-actions"><button type="button" wire:click="previousWeek" class="ca-nav-button" aria-label="Semaine précédente">←</button><button type="button" wire:click="currentWeek" class="ca-nav-button ca-today">Cette semaine</button><button type="button" wire:click="nextWeek" class="ca-nav-button" aria-label="Semaine suivante">→</button></div>
        </div>
        <div class="ca-week-grid">
            @foreach($data['days'] as $day)
                <article class="ca-day {{ $day['date']->isToday()?'ca-day-today':'' }}">
                    <header class="ca-day-head"><span>{{ $day['date']->translatedFormat('D') }}</span><strong>{{ $day['date']->format('d') }}</strong><small>{{ $day['date']->translatedFormat('M') }}</small></header>
                    <div class="ca-day-content">
                        @forelse($day['bookings'] as $booking)
                            <div class="ca-day-booking {{ $booking->status==='accepted'?'is-confirmed':'is-pending' }}">
                                <div class="ca-day-time">{{ $booking->requested_time ? substr($booking->requested_time,0,5) : 'À convenir' }}</div>
                                <strong>{{ $booking->client_name }}</strong>
                                <span>{{ $booking->service?->name ?? 'Intervention sur mesure' }}</span>
                                @if($booking->status==='pending')
                                    <a href="{{ \App\Filament\Garage\Resources\GarageAppointmentResource::getUrl('edit',['record'=>$booking]) }}">Décider ↗</a>
                                @else
                                    <span class="ca-day-confirmed">✓ Confirmé</span>
                                @endif
                            </div>
                        @empty
                            <span class="ca-day-empty">Aucun rendez-vous</span>
                        @endforelse
                    </div>
                </article>
            @endforeach
        </div>
        <div class="ca-legend"><span><i class="ca-legend-dot ca-legend-accepted"></i> Confirmé</span><span><i class="ca-legend-dot ca-legend-pending"></i> En attente</span><span>Affichage limité à 300 demandes par semaine</span></div>
    </div>
</x-filament-panels::page>
