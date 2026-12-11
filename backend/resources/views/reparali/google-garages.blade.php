@extends('reparali.layout')
@section('title','Notes Google Maps — Réparali')
@section('content')
<main class="container page-space" style="min-height:65vh;color:#141414">
 <h1>Garages et notes Google Maps</h1><p>Recherche indépendante des garages partenaires. La commune saisie est transmise à Google pour obtenir les résultats. Les commentaires sont consultables sur Google Maps.</p>
 <form id="rp-google-form" class="search-form"><input name="commune" aria-label="Commune" required maxlength="70" placeholder="Saint-Benoît" style="background:#fff;color:#141414"><button type="submit" class="button button-primary">Rechercher</button></form>
 <p id="rp-google-message" role="status" aria-live="polite"></p><div id="rp-google-results" class="garage-grid listing-grid"></div>
 <p><a href="https://support.google.com/contributionpolicy/answer/7400114?hl=fr" target="_blank" rel="noopener noreferrer">Règles des avis Google Maps</a> · <a href="https://policies.google.com/privacy?hl=fr" target="_blank" rel="noopener noreferrer">Confidentialité Google</a> · <a href="https://policies.google.com/terms?hl=fr" target="_blank" rel="noopener noreferrer">Conditions Google</a></p>
 <a href="{{ route('reparali.garages') }}" class="button button-ghost">Retour aux garages partenaires</a>
</main>
<script src="{{ asset('reparali-assets/google-garages-v704.js') }}" defer></script>
@endsection
