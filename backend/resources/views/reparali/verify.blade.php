@extends('reparali.layout')
@section('title','Vérification — Réparali')
@section('content')
<main class="auth-main center-auth container"><div class="auth-card"><div class="verification-icon">✉</div><div class="auth-card-badge">DERNIÈRE ÉTAPE</div><h2>Vérifiez votre e-mail.</h2><p>Nous avons envoyé un code à 4 chiffres à <strong>{{ $email }}</strong>. Valable 10 minutes, avec 5 tentatives maximum.</p>
<form method="post" action="{{ route('reparali.verify') }}" class="form-stack">@csrf
<label>Code à 4 chiffres<input class="otp-input" name="code" type="text" required pattern="[0-9]{4}" minlength="4" maxlength="4" inputmode="numeric" autocomplete="one-time-code" placeholder="0 0 0 0" autofocus></label>
<button class="button button-primary button-block" type="submit">Valider mon code →</button></form>
<form method="post" action="{{ route('reparali.resend') }}" class="secondary-form">@csrf<button type="submit" class="text-button">Renvoyer un code</button></form><p class="auth-switch"><a href="{{ route('reparali.login') }}">Retour à la connexion</a></p></div></main>
@endsection
