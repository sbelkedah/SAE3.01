<?php
require __DIR__ . '/includes/bootstrap.php';

afficher_entete('Mon profil', 'profil');
afficher_debut_page('Mon Profil');
afficher_carte_compte(
    'Vous n’êtes pas connecté',
    'Connectez-vous ou créez un compte pour retrouver vos commandes et régler plus vite'
);
afficher_fin_page();
afficher_pied();
