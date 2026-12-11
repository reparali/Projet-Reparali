<x-filament-panels::page>
    @php($data = $this->clientData())
    <div class="ca-studio ca-inner" wire:poll.30s>
        <div class="ca-page-intro"><div><div class="ca-kicker">RELATION CLIENT</div><p>Uniquement les contacts ayant adressé une demande à votre établissement.</p></div><div class="ca-total-pill"><strong>{{ $data['count'] }}</strong> contact{{ $data['count']>1?'s':'' }} unique{{ $data['count']>1?'s':'' }}</div></div>
        <section class="ca-panel ca-directory">
            <div class="ca-panel-head"><div><div class="ca-kicker">RÉPERTOIRE</div><h3>Mes clients</h3><p>Recherchez un client, consultez son historique de demandes et son dernier contact.</p></div><div class="ca-search"><span aria-hidden="true">⌕</span><input aria-label="Rechercher un client" type="search" wire:model.live.debounce.400ms="search" placeholder="Rechercher un nom ou contact..."></div></div>
            <div class="ca-table-wrap"><table class="ca-table"><thead><tr><th>CLIENT</th><th>CONTACT</th><th>DEMANDES</th><th>CONFIRMÉS</th><th>DERNIER CONTACT</th></tr></thead><tbody>
                @forelse($data['clients'] as $client)
                    <tr><td><div class="ca-client-name"><span class="ca-avatar">{{ mb_strtoupper(mb_substr($client->client_name ?: 'C',0,1)) }}</span><strong>{{ $client->client_name ?: 'Client sans nom' }}</strong></div></td><td>{{ $client->client_contact }}</td><td>{{ $client->request_count }}</td><td><span class="ca-chip ca-chip-accepted">{{ $client->confirmed_count }}</span></td><td>{{ $client->last_contact ? \Carbon\Carbon::parse($client->last_contact)->format('d/m/Y') : '—' }}</td></tr>
                @empty
                    <tr><td colspan="5"><div class="ca-empty"><div class="ca-empty-icon">◎</div><strong>Aucun client trouvé</strong><span>Les contacts issus des demandes de votre garage apparaîtront ici.</span></div></td></tr>
                @endforelse
            </tbody></table></div>
            <div class="ca-table-foot">Affichage des 60 contacts les plus récents. Les contacts ne sont visibles que pour votre garage.</div>
        </section>
    </div>
</x-filament-panels::page>
