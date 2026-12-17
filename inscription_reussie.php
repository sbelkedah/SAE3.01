<?php
require __DIR__ . '/includes/bootstrap.php';

// Accessible uniquement juste après une inscription réussie.
if (empty($_SESSION['inscription_reussie'])) {
    rediriger('inscription.php');
}
unset($_SESSION['inscription_reussie']);

afficher_confirmation(
    'Inscription réussie', 'Bienvenue !', 'Votre compte étudiant a bien été créé !',
    'Vous pouvez désormais commander vos repas',
    'Commencer à commander', 'index.php'
);
