<?php

return [
    'notice_version' => '2026-11-24-v1',
    // Renseigner les véritables informations de l'entité responsable avant mise en production.
    'controller' => env('REPARALI_LEGAL_ENTITY', 'À compléter : identité du responsable de traitement'),
    'address' => env('REPARALI_LEGAL_ADDRESS', 'À compléter : adresse professionnelle'),
    'privacy_email' => env('REPARALI_PRIVACY_EMAIL', ''),
    'host' => env('REPARALI_HOST_NAME', 'À compléter : hébergeur et pays d’hébergement'),
    'retention_policy' => env('REPARALI_RETENTION_POLICY', 'À définir avant la mise en production, par catégorie et obligation légale.'),
];
