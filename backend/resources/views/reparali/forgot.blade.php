@extends('reparali.layout')
@section('title','Mot de passe oublié — Réparali')
@section('content')
<main class="auth-main center-auth container"><div class="auth-card"><div class="auth-card-badge">SÉCURITÉ</div><h2>Mot de passe oublié ?</h2><p>Si votre compte existe, un lien de réinitialisation vous sera envoyé.</p><form class="form-stack" method="post" action="{{ route('password.email') }}">@csrf<label>Adresse e-mail<input type="email" name="email" required autocomplete="email" placeholder="vous@exemple.fr"></label><button class="button button-primary button-block" type="submit">Recevoir un lien sécurisé →</button></form><p class="auth-switch"><a href="{{ route('reparali.login') }}">Retour à la connexion</a></p></div></main>
@endsection
