<?php
require __DIR__ . '/includes/bootstrap.php';

// Accueil : le catalogue arrive aux sprints suivants.
afficher_entete('Accueil', 'accueil');
afficher_debut_page('Page d’Accueil');
afficher_carte_compte(
    'Bienvenue sur À Table',
    'Connectez-vous ou créez un compte pour retrouver vos commandes et régler plus vite',
    'Ravis de vous revoir sur notre application de Click & Collect'
);
afficher_fin_page();
afficher_pied();
