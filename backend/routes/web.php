<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/reparali');

// Carnet Auto 974 : sites dynamiques des garages partenaires.
require __DIR__.'/partner-web.php';

// Réparali : site public + espace automobiliste.
require __DIR__.'/reparali-web.php';

// Réparali : vie privée, accès, export, préférences et demandes RGPD.
require __DIR__.'/reparali-privacy.php';
