<?php
declare(strict_types=1);

/*
 * Configuration de l'application « À Table ».
 * Modifier uniquement les constantes marquées « À REMPLACER ».
 */

// Fuseau horaire pour date_inscription (date du jour en France)
date_default_timezone_set('Europe/Paris');

/*
 * Identifiants de la base : ne JAMAIS les écrire dans ce fichier (il est publié sur GitHub).
 * Ils sont lus dans config/config.local.php, ignoré par Git : copier config.local.example.php en
 * config.local.php SUR LE SERVEUR et le remplir. À défaut, les variables d'environnement
 * DB_HOST, DB_PORT, DB_NAME, DB_USER et DB_PASS sont utilisées si l'hébergeur les propose.
 */
$configLocale = __DIR__ . '/config.local.php';
if (is_file($configLocale)) {
    require $configLocale;
}
foreach (['DB_HOST' => 'localhost', 'DB_PORT' => '3306', 'DB_NAME' => 'belkedah_sae301', 'DB_USER' => '', 'DB_PASS' => ''] as $cle => $defaut) {
    if (!defined($cle)) {
        $valeur = getenv($cle);
        define($cle, $valeur !== false ? $valeur : $defaut);
    }
}
if (DB_USER === '' || DB_PASS === '') {
    // Message volontairement sans aucune valeur sensible
    error_log('Configuration de la base incomplète : créer config/config.local.php (modèle : config.local.example.php).');
}
const DB_CHARSET = 'utf8mb4';

// Règles de validation (alignées sur le MPD : table UTILISATEUR)
const LONGUEUR_NOM       = 100;
const LONGUEUR_PRENOM    = 100;
const LONGUEUR_EMAIL     = 55;
const LONGUEUR_TELEPHONE = 20;
const MDP_MIN            = 8;
const MDP_MAX            = 72; // limite de bcrypt (octets)

// Délai appliqué après un échec d'authentification (anti brute-force basique)
const DELAI_ECHEC_CONNEXION = 2;
