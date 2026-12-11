@extends('reparali.layout')
@section('title','Politique de confidentialité — Réparali')
@section('content')
<main class="privacy-page container">
  <div class="privacy-hero">
    <span class="privacy-eyebrow">RESPECT DE VOTRE VIE PRIVÉE</span>
    <h1>Vos données.<br><span class="privacy-accent">Vos décisions.</span></h1>
    <p>Réparali facilite le suivi des véhicules, des entretiens et des rendez-vous. Nous expliquons ici quelles données sont utilisées, pourquoi et avec qui elles sont partagées.</p>
    <div class="privacy-hero-actions">
      @auth<a class="privacy-btn" href="{{ route('reparali.privacy.center') }}">Gérer mes données ↗</a>@endauth
      <a class="privacy-btn secondary" href="{{ route('reparali.home') }}">Retour à Réparali</a>
    </div>
    <small>Version : {{ config('reparali-privacy.notice_version') }}</small>
  </div>
  <div class="privacy-layout">
    <nav class="privacy-toc" aria-label="Sommaire de confidentialité">
      <b>Dans cette page</b>
      <a href="#responsable">01 · Responsable</a><a href="#collecte">02 · Données traitées</a>
      <a href="#finalites">03 · Finalités</a><a href="#destinataires">04 · Partage</a>
      <a href="#conservation">05 · Conservation</a><a href="#securite">06 · Sécurité</a>
      <a href="#droits">07 · Vos droits</a><a href="#cookies">08 · Cookies</a>
    </nav>
    <div class="privacy-sections">
      @if(str_starts_with(config('reparali-privacy.controller'), 'À compléter') || !config('reparali-privacy.privacy_email'))
      <div class="privacy-caution" role="note"><b>Information à compléter avant publication.</b> L'identité du responsable, les coordonnées de contact, l'hébergeur et la politique de conservation doivent être validés avant l'ouverture du service au public.</div>
      @endif
      <section class="privacy-panel" id="responsable"><span class="privacy-index">01 / IDENTITÉ</span><h2>Qui est responsable des données ?</h2>
        <p>Responsable du traitement : <b>{{ config('reparali-privacy.controller') }}</b></p>
        <p>Adresse professionnelle : {{ config('reparali-privacy.address') }}</p>
        <p>Contact pour les questions relatives aux données :
          @if(config('reparali-privacy.privacy_email'))<a href="mailto:{{ config('reparali-privacy.privacy_email') }}">{{ config('reparali-privacy.privacy_email') }}</a>@else<b>À compléter : adresse de contact confidentialité</b>@endif
        </p><p>Hébergement : {{ config('reparali-privacy.host') }}</p>
      </section>
      <section class="privacy-panel" id="collecte"><span class="privacy-index">02 / DONNÉES</span><h2>Quelles informations ?</h2>
        <ul><li><b>Compte :</b> nom, e-mail, mot de passe conservé sous forme hachée, contrôles de connexion et statut d'abonnement.</li>
        <li><b>Véhicules :</b> nom choisi, marque, modèle, plaque d'immatriculation, kilométrage, entretiens, rappels et justificatifs fournis.</li>
        <li><b>Rendez-vous :</b> garage choisi, prestation, créneau demandé, message et coordonnées de contact communiquées au garage.</li>
        <li><b>Identification du véhicule :</b> si vous demandez la recherche par immatriculation, votre plaque est transmise au service externe API Plaque Immatriculation via RapidAPI. Vous pouvez utiliser la saisie manuelle à la place. Les caractéristiques proposées doivent être vérifiées.</li>
        <li><b>Alertes d’entretien :</b> les échéances et votre adresse e-mail permettent l’envoi de rappels. Vous pouvez les désactiver dans votre espace.</li>
        <li><b>Localisation :</b> position utilisée pour afficher les garages proches lorsque vous l'autorisez ; ne pas utiliser en suivi permanent. Les services cartographiques tiers éventuels doivent être documentés.</li>
        <li><b>Paiements :</b> statut de l'abonnement et identifiants techniques du prestataire ; les données de carte bancaire ne doivent pas être stockées par Réparali.</li></ul>
        <p>Une plaque d'immatriculation peut permettre d'identifier indirectement une personne : elle doit être protégée comme une donnée personnelle.</p>
      </section>
      <section class="privacy-panel" id="finalites"><span class="privacy-index">03 / POURQUOI</span><h2>Finalités et bases légales</h2>
        <ul><li><b>Compte, carnet, synchronisation et réservations :</b> exécution du service demandé (contrat).</li>
        <li><b>Sécurité, prévention des abus et journalisation limitée :</b> intérêt légitime, sous réserve d'une mise en balance des intérêts.</li>
        <li><b>Facturation et obligations comptables :</b> obligations légales applicables.</li>
        <li><b>E-mails de service :</b> confirmation de compte, rendez-vous, rappel ou sécurité nécessaires au service ; ils ne sont pas des campagnes publicitaires.</li>
        <li><b>Prospection facultative :</b> consentement distinct, révocable dans « Mes données ».</li></ul>
      </section>
      <section class="privacy-panel" id="destinataires"><span class="privacy-index">04 / ACCÈS</span><h2>À qui sont transmises les données ?</h2>
        <p>Seul le garage destinataire d'une demande peut accéder aux coordonnées et informations nécessaires à son traitement. Les autres garages ne doivent pas y avoir accès.</p>
        <p>Selon les fonctions activées, des prestataires interviennent : hébergement des données, Gmail pour les e-mails transactionnels, Stripe pour les paiements et fournisseur de recherche automobile/cartographique. Avant activation, leurs contrats, pays de traitement et transferts éventuels hors EEE doivent être vérifiés et précisés ici.</p>
        <p>Réparali ne doit pas revendre les données des utilisateurs, ni transmettre leurs carnets aux garages sans nécessité liée à une demande.</p>
      </section>
      <section class="privacy-panel" id="conservation"><span class="privacy-index">05 / DURÉES</span><h2>Pendant combien de temps ?</h2>
        <p>Critères et durées applicables : {{ config('reparali-privacy.retention_policy') }}</p>
        <p>En principe, les informations du carnet restent associées au compte actif. Lors d'une demande de suppression, certaines données peuvent devoir être conservées temporairement pour des raisons légales, comptables ou de preuve, puis supprimées ou anonymisées selon la politique de conservation validée.</p>
      </section>
      <section class="privacy-panel" id="securite"><span class="privacy-index">06 / PROTECTION</span><h2>Comment protéger le compte ?</h2>
        <p>Accès limité par compte et par garage, mots de passe hachés, vérification de connexion, fichiers privés et sauvegardes contrôlées. Les échanges doivent être chiffrés avant toute ouverture au public. La sécurité dépend aussi des mises à jour, de la journalisation et des contrôles opérationnels réellement appliqués.</p>
      </section>
      <section class="privacy-panel" id="droits"><span class="privacy-index">07 / CHOIX</span><h2>Vos droits</h2>
        <p>Vous pouvez demander l'accès, la rectification, l'effacement, la limitation, l'opposition ou la portabilité lorsque les conditions réglementaires sont remplies. Vous pouvez retirer votre consentement à la prospection à tout moment, sans affecter les e-mails indispensables au service.</p>
        <p>Le centre de confidentialité permet un export JSON et le dépôt de demandes suivies. Une réponse doit généralement intervenir dans un délai d'un mois, avec les exceptions prévues par le RGPD.</p>
        <p>Si la réponse ne vous convient pas, vous pouvez saisir la <a href="https://www.cnil.fr/fr/plaintes" rel="noopener noreferrer" target="_blank">CNIL</a>.</p>
        @auth<a class="privacy-btn" href="{{ route('reparali.privacy.center') }}">Ouvrir mes données ↗</a>@else<a class="privacy-btn" href="{{ route('reparali.login') }}">Se connecter pour exercer mes droits ↗</a>@endauth
      </section>
      <section class="privacy-panel" id="cookies"><span class="privacy-index">08 / TRACEURS</span><h2>Cookies et technologies locales</h2>
        <p>Les cookies de session et de sécurité strictement nécessaires au fonctionnement de la connexion ne nécessitent pas de consentement préalable. Si Réparali ajoute des statistiques non exemptées, de la publicité ou des traceurs tiers, ceux-ci devront rester désactivés avant un choix explicite de l'utilisateur.</p>
        <p>Sur Android, les informations du carnet sont conservées dans votre compte. Une connexion Internet est nécessaire. Seul un jeton de session sécurisé est conservé durablement par l’application ; les fichiers nécessaires aux imports et exports sont temporaires.</p>
      </section>
    </div>
  </div>
</main>
@endsection
