<?php
declare(strict_types=1);

/*
 * Réglages des commandes (Sprint 5). Aucun identifiant ici : ce fichier peut être versionné.
 * La base ne prévoit aucune table de capacités : ces valeurs sont donc des paramètres de l'application.
 */

// Créneaux de retrait : aujourd'hui uniquement, toutes les 15 minutes entre ces deux heures (dernier créneau inclus)
const CRENEAU_DEBUT          = '11:30'; // À ADAPTER aux horaires réels de la restauration
const CRENEAU_FIN            = '14:00'; // À ADAPTER
const CRENEAU_PAS_MINUTES    = 15;
const CRENEAU_DELAI_MINUTES  = 15;      // délai minimal de préparation avant le premier créneau proposé

// Capacité de préparation par créneau de 15 minutes (la capacité d'accueil est fixée par les bornes : voir ci-dessous)
const CRENEAU_CAPACITE_ARTICLES  = 25;  // articles que la cuisine peut produire

// Bornes de retrait : chaque commande réserve UNE borne sur son créneau.
// BORNE_RESERVATIONS_PAR_CRENEAU = nombre de commandes qu'une borne peut accueillir sur un même créneau (1 = aucune double réservation).
const BORNE_RESERVATIONS_PAR_CRENEAU = 1;
const BORNE_STATUT_LIBRE        = 'active';       // en service, aucune commande en cours aujourd'hui
const BORNE_STATUT_RESERVEE     = 'réservée';     // en service, au moins une commande en cours aujourd'hui
const BORNE_STATUT_HORS_SERVICE = 'hors service'; // jamais attribuée (à positionner à la main dans la table BORNE)

// COMMANDE.mode_paiement et COMMANDE.statut_paiement sont obligatoires, mais le paiement n'existe pas encore (À CONFIRMER)
const PAIEMENT_MODE_DEFAUT   = 'À régler au retrait';
const PAIEMENT_STATUT_DEFAUT = 'Non payé';
const PAIEMENT_STATUT_PAYE   = 'Payé';      // valeur attendue dans COMMANDE.statut_paiement quand un paiement a réellement été enregistré

// Statuts de COMMANDE.statut. Les commandes « actives » (non retirées) réservent leur code PIN.
const STATUT_EN_ATTENTE    = 'En attente';
const STATUT_EN_PREPARATION = 'En préparation';
const STATUT_PRETE         = 'Prête';
const STATUTS_ACTIFS       = [STATUT_EN_ATTENTE, STATUT_EN_PREPARATION, STATUT_PRETE];

// Étapes de la timeline de suivi (statut => message affiché)
const ETAPES_SUIVI = [
    STATUT_EN_ATTENTE     => 'Votre commande est enregistrée. La cuisine va la prendre en charge.',
    STATUT_EN_PREPARATION => 'La cuisine prépare votre commande.',
    STATUT_PRETE          => 'Votre commande est prête : saisissez votre code PIN sur le clavier de la borne.',
];
