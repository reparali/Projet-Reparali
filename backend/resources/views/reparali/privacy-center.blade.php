@extends('reparali.layout')
@section('title','Mes données et confidentialité — Réparali')
@section('content')
<main class="privacy-page container">
  <div class="privacy-hero privacy-hero-small">
    <span class="privacy-eyebrow">MON ESPACE · CONFIDENTIALITÉ</span>
    <h1>Gardez la main<br><span class="privacy-accent">sur vos données.</span></h1>
    <p>Consultez vos préférences, téléchargez vos informations et envoyez vos demandes à l'équipe Réparali.</p>
    <a class="privacy-btn secondary" href="{{ route('reparali.privacy.policy') }}">Lire la politique de confidentialité ↗</a>
  </div>
  <div class="privacy-grid">
    <section class="privacy-panel"><span class="privacy-index">01 / EXPORT</span><h2>Récupérer mon carnet</h2>
      <p>Export JSON de votre compte, véhicules, entretiens, rappels et rendez-vous. Les documents joints ne sont pas inclus dans l'archive JSON ; vous pouvez en demander une copie séparément.</p>
      <form action="{{ route('reparali.privacy.export') }}" method="post" class="privacy-form">@csrf
        <label>Confirmer avec votre mot de passe<input type="password" name="password" autocomplete="current-password" required maxlength="128"></label>
        <button class="privacy-btn" type="submit">Télécharger mes données ↓</button>
      </form>
      <small>Ce téléchargement peut contenir votre immatriculation et vos coordonnées. Conservez-le dans un endroit privé.</small>
    </section>
    <section class="privacy-panel"><span class="privacy-index">02 / PRÉFÉRENCES</span><h2>Mes communications</h2>
      <p>Les e-mails nécessaires au compte, aux rendez-vous et à sa sécurité ne sont pas de la publicité.</p>
      <form action="{{ route('reparali.privacy.preferences') }}" method="post" class="privacy-form">@csrf
        <label class="privacy-choice"><input type="checkbox" name="marketing_opt_in" value="1" @checked((bool)($preferences?->marketing_opt_in??false))><span>Je souhaite recevoir des offres et actualités Réparali par e-mail. <small>Facultatif, modifiable à tout moment.</small></span></label>
        <button class="privacy-btn secondary" type="submit">Enregistrer mon choix</button>
      </form>
    </section>
    <section class="privacy-panel privacy-wide"><span class="privacy-index">03 / DROITS</span><h2>Faire une demande</h2>
      <p>Vous pouvez demander l'effacement de votre compte, corriger une donnée, obtenir une copie de documents ou vous opposer à un traitement. Les demandes d'effacement sont examinées avant toute action pour éviter la perte de justificatifs, de dossiers en cours ou de données à conserver légalement.</p>
      <form action="{{ route('reparali.privacy.request') }}" method="post" class="privacy-form">@csrf
        <div class="privacy-fields"><label>Type de demande<select name="request_type" required>
          <option value="effacement">Supprimer mon compte et mes données</option><option value="acces">Accéder à mes documents et données</option>
          <option value="rectification">Corriger des données</option><option value="opposition">M'opposer à un traitement</option>
        </select></label><label>Mot de passe de confirmation<input type="password" autocomplete="current-password" name="password" required maxlength="128"></label></div>
        <label>Précisions (facultatif)<textarea name="details" maxlength="2000" rows="3" placeholder="Expliquez ce que vous souhaitez…"></textarea></label>
        <button class="privacy-btn" type="submit" onclick="return confirm('Envoyer cette demande au service confidentialité ?')">Envoyer ma demande →</button>
      </form>
      <p class="privacy-footnote">La demande n'efface pas immédiatement vos données. L'équipe doit vérifier sa recevabilité, traiter les éventuels éléments à conserver et vous répondre.</p>
    </section>
    <section class="privacy-panel privacy-wide"><span class="privacy-index">04 / SUIVI</span><h2>Historique de mes demandes</h2>
      @forelse($requests as $item)
        <div class="privacy-request"><div><b>{{ ucfirst($item->request_type) }}</b><small>Reçue le {{ \Illuminate\Support\Carbon::parse($item->created_at)->format('d/m/Y à H:i') }}</small></div><span class="privacy-status">{{ ['pending'=>'Reçue','in_progress'=>'En cours','done'=>'Traitée','rejected'=>'Réponse fournie'][$item->status]??$item->status }}</span></div>
      @empty<p>Vous n'avez encore formulé aucune demande.</p>@endforelse
    </section>
  </div>
</main>
@endsection
