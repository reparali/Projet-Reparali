<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#FFF9EB"><meta name="description" content="Réparali : tous vos véhicules, entretiens, rappels et rendez-vous garages au même endroit. Gratuit et accessible depuis votre navigateur.">
<title>@yield('title', 'Réparali — Votre voiture, l’esprit léger')</title>
<link rel="icon" href="{{ asset('reparali-assets/logo-officiel.png') }}" type="image/png">
<link rel="apple-touch-icon" href="{{ asset('reparali-assets/icon-192.png') }}?v=61">
<link rel="manifest" href="{{ asset('reparali-assets/manifest-v7.webmanifest') }}">
<link rel="stylesheet" href="{{ asset('reparali-assets/site-v701.css') }}?v=7">
<link rel="stylesheet" href="{{ asset('reparali-assets/privacy-v701.css') }}">
<script src="{{ asset('reparali-assets/site.js') }}" defer></script>
<link rel="stylesheet" href="{{ asset('reparali-assets/v7.css') }}?v=701"><script src="{{ asset('reparali-assets/v7.js') }}?v=703" defer></script></head>
<body class="@yield('body-class')">
<div class="site-glow" aria-hidden="true"></div>
<header class="site-header"><nav class="nav-wrap container" aria-label="Menu principal">
<a class="brand" href="{{ route('reparali.home') }}"><img src="{{ asset('reparali-assets/logo-officiel.png') }}" width="38" height="38" alt=""><span>Réparali<span class="brand-dot">.</span></span></a>
<button class="menu-toggle" id="menu-toggle" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="nav-links">☰</button>
<div class="nav-links" id="nav-links">
<a href="{{ route('reparali.home') }}#fonctionnalites">Fonctionnalités</a>
<a href="{{ route('reparali.garages') }}">Garages</a><a href="{{ route('reparali.assistance') }}">Dépannage</a>
<a href="{{ route('reparali.home') }}#tarifs">Tarifs</a>
<a href="{{ route('reparali.home') }}#telecharger">Application</a>
</div>
<div class="nav-account">
@auth
<a class="button button-ghost button-small" href="{{ route('reparali.app') }}">Mon espace <span aria-hidden="true">↗</span></a>
@else
<a class="signin-link" href="{{ route('reparali.login') }}">Connexion</a>
<a class="button button-primary button-small" href="{{ route('reparali.register.form') }}">Commencer gratuitement <span aria-hidden="true">↗</span></a>
@endauth
</div>
</nav></header>
@if(session('success'))<div class="flash flash-success container" role="status">✓ {{ session('success') }}</div>@endif
@if(session('notice'))<div class="flash container" role="status">{{ session('notice') }}</div>@endif
@if($errors->any())<div class="flash flash-error container" role="alert">{{ $errors->first() }}</div>@endif
@yield('content')
<footer class="footer"><div class="container footer-inner"><div><a class="brand" href="{{ route('reparali.home') }}"><img src="{{ asset('reparali-assets/logo-officiel.png') }}" width="34" height="34" alt="">Réparali<span class="brand-dot">.</span></a><p>Votre mobilité, simplifiée. Un projet numérique développé à La Réunion.</p></div><div class="footer-links"><a href="{{ route('reparali.home') }}#tarifs">Tarifs</a><a href="{{ route('reparali.garages') }}">Garages partenaires</a><a href="{{ route('reparali.home') }}#faq">Questions fréquentes</a><a href="{{ route('reparali.privacy.policy') }}">Confidentialité</a> @auth <a href="{{ route('reparali.privacy.center') }}">Mes données</a> @endauth</div><a href="{{ route('reparali.conditions') }}">Conditions générales</a><div class="footer-bottom">© {{ date('Y') }} Réparali · Plateforme en développement · <span>Pas de réservation confirmée sans acceptation du garage.</span></div></div></footer>
</body></html>
