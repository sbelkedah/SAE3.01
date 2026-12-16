<?php
require __DIR__ . '/includes/bootstrap.php';

// Action qui modifie l'état de la session : POST + jeton CSRF obligatoires.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valide()) {
    rediriger('profil.php');
}

deconnecter_utilisateur();
rediriger('connexion.php');
