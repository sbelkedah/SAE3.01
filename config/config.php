<?php
declare(strict_types=1);

/*
 * Configuration de l'application « À Table ».
 * Modifier uniquement les constantes marquées « À REMPLACER ».
 */

// Fuseau horaire pour date_inscription (date du jour en France)
date_default_timezone_set('Europe/Paris');

// Connexion MySQL locale (phpMyAdmin / XAMPP / MAMP / WAMP)
const DB_HOST    = 'localhost';          // À REMPLACER si besoin
const DB_PORT    = '3306';               // À REMPLACER si besoin (MAMP : 8889)
const DB_NAME    = 'belkedah_sae301';    // À REMPLACER : nom exact de la base (visible dans phpMyAdmin)
const DB_USER    = 'root';               // À REMPLACER
const DB_PASS    = '';                   // À REMPLACER
const DB_CHARSET = 'utf8mb4'; // charset de la connexion ; les tables sont en latin1 (cf. validation.php)

// Règles de validation (alignées sur le MPD : table UTILISATEUR)
const LONGUEUR_NOM       = 100;
const LONGUEUR_PRENOM    = 100;
const LONGUEUR_EMAIL     = 55;
const LONGUEUR_TELEPHONE = 20;
const MDP_MIN            = 8;
const MDP_MAX            = 72; // limite de bcrypt (octets)

// Délai appliqué après un échec d'authentification (anti brute-force basique)
const DELAI_ECHEC_CONNEXION = 2;
