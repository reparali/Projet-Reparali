Réparali — {{ $alert['title'] }}
@if($test)Message de test, aucun véritable entretien concerné.
@endif
Bonjour {{ $alert['name'] }},
Véhicule : {{ $alert['vehicle'] }} — {{ $alert['category'] }}.
@if($alert['date'])Échéance : {{ $alert['date'] }}
@endif
@if($alert['km']!==null)Kilométrage cible : {{ $alert['km'] }} km (dernier relevé : {{ $alert['current'] }} km).
@endif
{{ $alert['advice'] }}
Référence : {{ $alert['source'] }}. Vérifiez les consignes du constructeur.
Ouvrez Réparali pour mettre à jour votre carnet ou désactiver ces e-mails.
