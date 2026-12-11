@extends('reparali.layout')
@section('content')
<main class="container auth-card"><h1>Dépannage à proximité</h1><p>En cas de danger immédiat, mettez-vous en sécurité et appelez les secours. Les disponibilités sont à confirmer par téléphone.</p><a class="button button-primary" href="tel:112">Urgence : 112</a><form id="r7-towing"><label>Commune<input name="city" required maxlength="120" placeholder="Ex. Bras-Panon"></label><button class="button button-primary">Rechercher</button><button type="button" class="button button-ghost" id="r7-gps">Utiliser ma position</button></form><div id="r7-results" aria-live="polite"></div></main>
@endsection
