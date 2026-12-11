<x-filament-widgets::widget>
    <section class="ca-hero" aria-label="Accueil de l'administration">
        <div class="ca-hero__content">
            <div class="ca-eyebrow"><span class="ca-live-dot"></span> CENTRE DE CONTRÔLE <span class="ca-eyebrow__divider">/</span> RÉPARALI</div>
            <h2>Bienvenue, {{ str(auth()->user()?->name ?? 'Administrateur')->before(' ') }}<span class="ca-hero__period">.</span></h2>
            <p>Pilotez votre plateforme automobile depuis un seul espace. Suivez les véhicules, les partenaires et les demandes en temps réel.</p>
            <div class="ca-hero__actions">
                <a class="ca-btn ca-btn--primary" href="{{ url('/admin/garages/create') }}">+ Ajouter un garage <span aria-hidden="true">↗</span></a>
                <a class="ca-btn ca-btn--outline" href="{{ url('/admin/appointments') }}">Voir les rendez-vous <span aria-hidden="true">→</span></a>
            </div>
        </div>
        <div class="ca-hero__art" aria-hidden="true">
            <svg viewBox="0 0 420 220" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="245" cy="112" r="96" stroke="#FF761E" stroke-opacity=".22"/>
                <circle cx="245" cy="112" r="69" stroke="#FF761E" stroke-opacity=".22"/>
                <circle cx="245" cy="112" r="44" stroke="#FF761E" stroke-opacity=".23"/>
                <path d="M62 139L94 111H146L170 76H283L319 111H347L366 135V158H339M97 158H194M227 158H306" stroke="#9E4100" stroke-width="3.3" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M178 89H276L298 111H162L178 89Z" stroke="#9E4100" stroke-opacity=".6" stroke-width="2"/>
                <circle cx="210" cy="159" r="19" stroke="#9E4100" stroke-width="4"/>
                <circle cx="324" cy="159" r="19" stroke="#9E4100" stroke-width="4"/>
                <circle cx="210" cy="159" r="6" fill="#9E4100"/>
                <circle cx="324" cy="159" r="6" fill="#9E4100"/>
                <circle cx="245" cy="112" r="4" fill="#9E4100"/>
                <path d="M73 189H365" stroke="#9E4100" stroke-opacity=".23" stroke-width="1.5"/>
                <path d="M18 45H68M344 41H391M27 70H56M362 63H400" stroke="#FF761E" stroke-opacity=".34" stroke-width="1.2" stroke-linecap="round"/>
            </svg>
            <span class="ca-art-tag">AUTO / DATA / SERVICES</span>
        </div>
    </section>
</x-filament-widgets::widget>
