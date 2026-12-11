@extends('reparali.layout')
@section('title','Réinitialisation — Réparali')
@section('content')
<main class="auth-main center-auth container"><div class="auth-card"><div class="auth-card-badge">SÉCURITÉ</div><h2>Nouveau mot de passe.</h2><form class="form-stack" method="post" action="{{ route('password.update') }}">@csrf<input type="hidden" name="token" value="{{ $token }}"><label>E-mail<input type="email" name="email" value="{{ old('email',$email) }}" required></label><label>Nouveau mot de passe<input type="password" name="password" minlength="12" required autocomplete="new-password"></label><label>Confirmer<input type="password" name="password_confirmation" minlength="12" required autocomplete="new-password"></label><button class="button button-primary button-block" type="submit">Modifier mon mot de passe →</button></form></div></main>
@endsection
