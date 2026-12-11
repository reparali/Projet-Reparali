@extends('reparali.layout')
@section('title','Garages partenaires — Réparali')
@section('content')
<div class="container" style="padding-top:24px"><a class="button button-primary" href="{{ route('reparali.google-garages') }}">Rechercher des garages et leurs notes Google Maps</a></div>
<main class="page-space container"><div class="page-eyebrow">⌖ LE RÉSEAU RÉPARALI</div><h1>Trouvez votre <span class="gradient-text">garage partenaire.</span></h1><p class="page-lead">Seuls les établissements actifs et vérifiés sont affichés. Chaque réservation est adressée uniquement au garage sélectionné.</p>
<form class="search-form" action="{{ route('reparali.garages') }}" method="get"><input aria-label="Ville recherchée" name="ville" value="{{ request('ville') }}" placeholder="Rechercher par ville — Saint-Denis, Saint-Benoît…"><button class="button button-primary" type="submit">Rechercher →</button></form>
<div class="garage-grid listing-grid">@forelse($garages as $g)<article class="garage-card"><div class="garage-avatar">{{ mb_strtoupper(mb_substr($g->name,0,1)) }}</div><span class="partner-tag">✓ Partenaire vérifié</span><h3>{{ $g->name }}</h3><p>⌖ {{ $g->city ?: 'Ville non précisée' }}</p><p>{{ $g->speciality ?: 'Entretien et réparation automobile' }}</p><div class="chip-row">@foreach($g->services->take(3) as $service)<span class="mini-chip">{{ $service->name }}</span>@endforeach</div><a class="inline-link" href="{{ route('partners.show',$g->slug) }}">Voir la fiche & réserver ↗</a></article>
@empty<div class="garage-empty"><h3>Aucun partenaire trouvé</h3><p>Modifiez votre recherche ou revenez plus tard : les garages sont ajoutés après validation.</p></div>@endforelse</div></main>
@endsection
