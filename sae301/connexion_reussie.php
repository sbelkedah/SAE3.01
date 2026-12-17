<?php
require __DIR__ . '/includes/bootstrap.php';
exiger_connexion(); // page protégée

afficher_confirmation(
    'Connexion réussie', 'Bon retour !', 'Connexion réussie !',
    'Ravis de vous revoir sur notre application de Click & Collect',
    'Aller à l’accueil', 'index.php'
);
