@extends('reparali.layout')
@section('content')
<main class="container auth-card"><h1>Vérification de sécurité</h1><p>Terminez la vérification, puis revenez dans Réparali.</p><form method="POST" action="{{ route('reparali.captcha.complete',[],false) }}">@csrf<input type="hidden" name="ticket" id="r7-ticket"><div class="cf-turnstile" data-sitekey="{{ config('reparali-v7.site_key') }}" data-action="register"></div><button class="button button-primary" type="submit">Confirmer</button></form></main>
<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script><script>document.getElementById('r7-ticket').value=location.hash.slice(1);history.replaceState(null,'',location.pathname);</script>
@endsection
