<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#222021">
    <meta name="description" content="Prestations et demandes de rendez-vous pour {{ $garage->name }} sur Réparali.">
    <title>{{ $garage->name }} | Garage partenaire · Réparali</title>
    <link rel="stylesheet" href="{{ asset('css/partner-garages-v701.css') }}?v=1.1">
<link rel="icon" href="{{ asset('reparali-assets/icon-192.png') }}"><link rel="stylesheet" href="{{ asset('reparali-assets/v7.css') }}?v=701"><script src="{{ asset('reparali-assets/v7.js') }}?v=7" defer></script></head>
<body>
<div class="site-shell">
    <header class="topbar">
        <a class="platform" href="#top" aria-label="Accueil Réparali"><img src="{{ asset('reparali-assets/logo-officiel.png') }}" width="44" height="44" alt="Réparali"><span><b>RÉPARALI</b><small>974 · RÉSEAU PARTENAIRE</small></span></a>
        <nav aria-label="Navigation"><a href="#prestations">Prestations</a><a href="#informations">Informations</a><a class="nav-cta" href="#rendez-vous">Prendre rendez-vous <span aria-hidden="true">↗</span></a></nav>
    </header>
    <main id="top">
        <section class="hero">
            <div class="hero-copy">
                <div class="eyebrow"><span class="status-dot"></span> PARTENAIRE VÉRIFIÉ · RÉPARALI</div>
                <div class="garage-brand">
                    @if($garage->logo_url)
                        <img src="{{ $garage->logo_url }}" class="garage-avatar" alt="Logo de {{ $garage->name }}" loading="lazy" referrerpolicy="no-referrer">
                    @else
                        <div class="garage-avatar initials" aria-hidden="true">{{ mb_strtoupper(mb_substr($garage->name,0,2)) }}</div>
                    @endif
                    <div><div class="overline">VOTRE GARAGE DE CONFIANCE</div><h1>{{ $garage->name }}<span class="title-period">.</span></h1></div>
                </div>
                <p class="hero-subtitle">{{ $garage->description ?: 'Entretien, réparation, diagnostic et accompagnement automobile. Envoyez votre demande en ligne et recevez une confirmation directement du garage.' }}</p>
                <div class="hero-actions"><a class="btn btn-primary" href="#rendez-vous">Faire une demande <span>↗</span></a><a class="btn btn-ghost" href="#prestations">Voir les prestations <span>↓</span></a></div>
                <div class="mini-trust"><span><span class="tick">✓</span> Demande transmise en direct</span><span><span class="tick">✓</span> Confirmation par le garage</span></div>
            </div>
            <div class="hero-visual" aria-hidden="true">
                <div class="orbit orbit-one"></div><div class="orbit orbit-two"></div>
                <svg class="hero-car" viewBox="0 0 540 260" xmlns="http://www.w3.org/2000/svg" fill="none"><path d="M73 167h20l47-66c12-17 25-26 48-28l144-2c31 0 45 6 68 26l43 44 24 9c13 5 19 16 19 28v25h-34c-2-28-21-46-47-46-27 0-46 18-48 46H197c-2-28-21-46-47-46-27 0-46 18-48 46H72c-17 0-29-12-29-29 0-15 12-27 30-27Z" stroke="#9E4100" stroke-width="6" stroke-linejoin="round"/><path d="m146 137 39-49h138c23 0 39 5 57 20l30 29H146Z" stroke="#FF761E" stroke-width="5"/><path d="M319 89v48" stroke="#FF761E" stroke-width="4"/><path d="M83 164h25M450 169h34" stroke="#FF761E" stroke-width="6" stroke-linecap="round"/><circle cx="150" cy="207" r="30" stroke="#9E4100" stroke-width="8"/><circle cx="150" cy="207" r="12" fill="#FF761E"/><circle cx="405" cy="207" r="30" stroke="#9E4100" stroke-width="8"/><circle cx="405" cy="207" r="12" fill="#FF761E"/></svg>
                <div class="glass-card"><span class="glass-icon">✓</span><span><b>ENTRETIEN SIMPLIFIÉ</b><small>Votre demande, au bon endroit.</small></span></div>
                <div class="visual-label">L’EXPÉRIENCE GARAGE, RÉINVENTÉE.</div>
            </div>
        </section>
        <section class="info-strip" id="informations" aria-label="Coordonnées du garage">
            <div><span class="metric-icon">⌖</span><span><small>LOCALISATION</small><b>{{ implode(' · ', array_filter([$garage->address, $garage->city])) ?: 'Adresse à confirmer' }}</b></span></div>
            <div><span class="metric-icon">◷</span><span><small>HORAIRES</small><b>{{ $garage->opening_hours ?: 'Sur confirmation du garage' }}</b></span></div>
            <div><span class="metric-icon">✆</span><span><small>CONTACT</small>@if($garage->phone)<a href="tel:{{ preg_replace('/[^+0-9]/','',$garage->phone) }}">{{ $garage->phone }}</a>@else<b>Contacter via le formulaire</b>@endif</span></div>
        </section>
        <section class="section services-section" id="prestations">
            <div class="section-header"><div><div class="section-kicker">01 — NOTRE EXPERTISE</div><h2>Des prestations<br><em>pour votre véhicule.</em></h2></div><p>Choisissez une prestation ou décrivez directement votre besoin. Les tarifs affichés, lorsqu'ils existent, sont indicatifs.</p></div>
            <div class="services-grid">
                @forelse($services as $service)
                    <a class="service-card" href="#rendez-vous" aria-label="Demander un rendez-vous pour {{ $service->name }}"><div class="service-top"><span class="service-number">{{ str_pad((string)$loop->iteration,2,'0',STR_PAD_LEFT) }}</span><span class="service-arrow">↗</span></div><h3>{{ $service->name }}</h3><p>{{ $service->description ?: 'Prestation à confirmer avec notre équipe.' }}</p><div class="service-foot"><span>≈ {{ $service->duration_minutes }} min</span><b>{{ $service->price_from !== null ? 'Dès '.number_format((float)$service->price_from, 0, ',', ' ').' €' : 'Sur devis' }}</b></div></a>
                @empty
                    <div class="empty-services">Les prestations seront bientôt disponibles. Vous pouvez déjà contacter le garage.</div>
                @endforelse
            </div>
        </section>
        <section class="booking-section" id="rendez-vous">
            <div class="booking-intro"><span class="section-kicker">02 — PASSER À L'ACTION</span><h2>Votre prochain rendez-vous<br><em>commence ici.</em></h2><p>Un problème, une révision ou simplement une question ? Transmettez votre demande à {{ $garage->name }}.</p><div class="booking-notes"><span><b>01</b> Vous décrivez votre besoin</span><span><b>02</b> Le garage reçoit votre demande</span><span><b>03</b> Il vous confirme la disponibilité</span></div></div>
            <div class="booking-form-card">
                @if(session('booking_success'))<div class="alert success" role="status">{{ session('booking_success') }}</div>@endif
                @if($errors->any())<div class="alert error" role="alert">Merci de corriger les champs indiqués : {{ $errors->first() }}</div>@endif
                <div class="form-head"><div><span>FORMULAIRE DE DEMANDE</span><h3>Réserver un créneau</h3></div><span class="form-icon">↗</span></div>
                <form method="POST" action="{{ route('partners.book',['slug'=>$garage->slug]) }}" autocomplete="on">
                    @csrf
                    <div class="honeypot" aria-hidden="true"><label for="website_check">Ne pas remplir</label><input type="text" id="website_check" name="website_check" tabindex="-1" autocomplete="off"></div>
                    <div class="form-grid"><label>Nom et prénom <sup>*</sup><input name="client_name" required maxlength="120" placeholder="Prénom Nom" value="{{ old('client_name') }}"></label><label>Téléphone ou e-mail <sup>*</sup><input name="client_contact" required maxlength="120" placeholder="Pour être recontacté" value="{{ old('client_contact') }}"></label></div>
                    <label>Prestation souhaitée<select name="service_id"><option value="">Autre demande / à définir</option>@foreach($services as $service)<option value="{{ $service->id }}" @selected(old('service_id') == $service->id)>{{ $service->name }}</option>@endforeach</select></label>
                    <div class="form-grid"><label>Date souhaitée <sup>*</sup><input type="date" name="requested_day" min="{{ today()->toDateString() }}" max="{{ today()->addMonths(6)->toDateString() }}" value="{{ old('requested_day') }}" required></label><label>Heure souhaitée <input type="time" name="requested_time" value="{{ old('requested_time') }}"></label></div>
                    <label>Votre demande <textarea name="message" maxlength="2000" rows="4" placeholder="Ex. : vidange, bruit au freinage, devis…">{{ old('message') }}</textarea></label>
                    <label class="privacy"><input type="checkbox" name="privacy_consent" value="1" required @checked(old('privacy_consent'))><span>J'accepte que mes coordonnées et ma demande soient communiquées à ce garage pour être recontacté(e). <strong>Aucune réservation n'est confirmée à ce stade.</strong></span></label>
                    <button class="btn btn-primary btn-submit" type="submit">Envoyer ma demande <span aria-hidden="true">↗</span></button>
                    <p class="form-footer">🔒 Les informations sont accessibles uniquement à l'équipe habilitée du garage et à l'administration Réparali.</p>
                </form>
            </div>
        </section>
    </main>
    <footer><div class="footer-brand"><img src="{{ asset('reparali-assets/logo-officiel.png') }}" width="44" height="44" alt="Réparali"><strong>RÉPARALI <span>974</span></strong></div><p>Une expérience de suivi automobile plus simple, plus transparente.</p><div><a href="#top">Retour en haut ↑</a><small>Page fournie par Réparali à un partenaire vérifié.</small></div></footer>
</div>
</body>
</html>
