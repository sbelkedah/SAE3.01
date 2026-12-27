<?php
declare(strict_types=1);

/** Point d'entrée commun : à inclure en tête de chaque page. */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/commande.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/../models/utilisateur.php';
require_once __DIR__ . '/../models/plat.php';
require_once __DIR__ . '/../models/panier.php';
require_once __DIR__ . '/../models/commande.php';
require_once __DIR__ . '/commande.php';
require_once __DIR__ . '/composants.php';
require_once __DIR__ . '/confirmation.php';

header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');

demarrer_session();