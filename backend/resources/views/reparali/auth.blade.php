@extends('reparali.layout')
@section('title',$mode==='inscription'?'Créer mon compte — Réparali':'Connexion — Réparali')
@section('body-class','auth-body')
@section('content')
<main class="auth-main container"><div class="auth-aside"><div class="kicker">VOTRE GARAGE NUMÉRIQUE</div><h1>Roulez sereinement.<br><span class="gradient-text">On s'occupe du reste.</span></h1><p>Votre carnet, vos garages et vos rendez-vous dans un espace personnalisé.</p><div class="auth-benefits"><div>✓ Données synchronisées sur votre compte</div><div>✓ Un code e-mail protège votre inscription</div><div>✓ 30 jours Premium offerts sans carte</div></div></div>
<div class="auth-card"><div class="auth-card-badge">✧ RÉPARALI</div><h2>{{ $mode==='inscription'?'Bienvenue chez Réparali.':'Heureux de vous revoir.' }}</h2><p>{{ $mode==='inscription'?'Créons votre espace en quelques secondes.':'Connectez-vous pour retrouver votre carnet.' }}</p>
@if($mode==='inscription')
<div id="r7-car" class="r7-car" aria-label="Avancement de l’inscription"><svg viewBox="0 0 240 110" width="240" height="110" aria-hidden="true"><path class="r7-car-body" d="M15 74 L27 56 L56 49 L82 19 Q86 14 104 14 L155 14 L184 48 L213 56 L225 75 L222 92 L17 92 Z" stroke="#222021" stroke-width="3"/><path d="M70 48 L91 23 L119 23 L119 48 Z M129 23 L153 23 L174 48 L129 48 Z" fill="#FED698"/><circle cx="53" cy="90" r="18" fill="#222021"/><circle cx="188" cy="90" r="18" fill="#222021"/><path class="r7-scratch" d="M100 58 l12 6 -10 8 15 9" stroke="#574B40" fill="none" stroke-width="3"/></svg><p id="r7-car-label">Voiture à réparer</p></div><form id="r7-register" method="post" action="{{ route('reparali.register') }}" class="form-stack">@csrf
<label>Nom et prénom<input name="name" required maxlength="120" autocomplete="name" value="{{ old('name') }}" placeholder="Votre nom"></label>
<label>Adresse e-mail<input name="email" type="email" required autocomplete="email" value="{{ old('email') }}" placeholder="vous@exemple.fr"></label>
<label>Mot de passe <span>12 caractères minimum</span><input name="password" type="password" required minlength="12" maxlength="128" autocomplete="new-password" placeholder="••••••••••••"></label>
<label>Confirmer le mot de passe<input name="password_confirmation" type="password" required minlength="12" autocomplete="new-password" placeholder="••••••••••••"></label>
<div style="font-weight:800;color:#141414">Conditions générales d’utilisation</div>
<div id="r7-terms" tabindex="0" style="height:220px;overflow:auto;white-space:pre-wrap;border:1px solid #FF761E;border-radius:12px;padding:12px;background:#FFF9EB;color:#141414" aria-label="CGU à lire jusqu’à la fin">{{ $legal['terms'] }}</div>
<small id="r7-terms-hint" style="color:#4A423A">Faites défiler ce document jusqu’en bas.</small>
<input type="hidden" name="terms_version" value="{{ $legal['version'] }}"><label class="inline-check"><input type="checkbox" name="terms_accepted" value="1" required disabled data-r7-legal="r7-terms"> J’ai lu et j’accepte les CGU</label>
<div style="font-weight:800;color:#141414">Politique de confidentialité</div>
<div id="r7-privacy" tabindex="0" style="height:220px;overflow:auto;white-space:pre-wrap;border:1px solid #FF761E;border-radius:12px;padding:12px;background:#FFF9EB;color:#141414" aria-label="Confidentialité à lire jusqu’à la fin">{{ $legal['privacy'] }}</div>
<small id="r7-privacy-hint" style="color:#4A423A">Faites défiler ce document jusqu’en bas.</small>
<label class="inline-check"><input type="checkbox" name="privacy_read" value="1" required disabled data-r7-legal="r7-privacy"> J’ai pris connaissance de la politique de confidentialité</label>
<label class="inline-check"><input type="checkbox" name="maintenance_emails" value="1"> Recevoir les rappels d’entretien par e-mail (facultatif)</label>
@if($legal['captcha_required'])<div class="cf-turnstile" data-sitekey="{{ config('reparali-v7.site_key') }}" data-action="register"></div><script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>@endif
<p class="field-note" style="line-height:1.65">Les données du compte et du carnet sont traitées pour fournir Réparali. <a href="{{ route('reparali.privacy.policy') }}" target="_blank" rel="noopener noreferrer" style="color:#9E4100;text-decoration:underline">Lire comment nous protégeons vos données</a>.</p>
<label class="inline-check" style="margin:10px 0;align-items:flex-start;line-height:1.5"><input type="checkbox" name="marketing_opt_in" value="1" style="margin-top:3px"> Recevoir les offres et actualités Réparali par e-mail (facultatif)</label>
<button class="button button-primary button-block" type="submit">Créer mon compte →</button></form>
<p class="auth-switch">Déjà un compte ? <a href="{{ route('reparali.login') }}">Se connecter</a></p>
@else
<form method="post" action="{{ route('reparali.login.post') }}" class="form-stack">@csrf
<label>Adresse e-mail<input name="email" type="email" required autocomplete="email" value="{{ old('email') }}" placeholder="vous@exemple.fr"></label>
<label>Mot de passe<input name="password" type="password" required autocomplete="current-password" placeholder="Votre mot de passe"></label>
<div class="form-between"><label class="inline-check"><input type="checkbox" name="remember" value="1"> Se souvenir de moi</label><a href="{{ route('password.request') }}">Mot de passe oublié ?</a></div>
<button class="button button-primary button-block" type="submit">Se connecter →</button></form>
<p class="auth-switch">Pas encore de compte ? <a href="{{ route('reparali.register.form') }}">S'inscrire gratuitement</a></p>
@endif
<div class="auth-secure"><span>♢</span> Connexion par session protégée · Validation e-mail · Mot de passe protégé</div></div></main>
@endsection
