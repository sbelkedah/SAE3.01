<?php
declare(strict_types=1);

/**
 * Commandes : créneaux de retrait, session invité, code PIN, enregistrement et suivi.
 * Toutes les requêtes sont préparées. La structure de la base n'est pas modifiée.
 */

/* ---------- Créneaux de retrait ---------- */

/** Occupation des créneaux d'un jour : [ 'HH:MM' => ['commandes' => n, 'articles' => n] ]. */
function occupation_creneaux(string $jour): array
{
    $stmt = pdo()->prepare(
        "SELECT TIME_FORMAT(c.creneau_retrait, '%H:%i') AS creneau,
                COUNT(DISTINCT c.id_commande) AS nb_commandes,
                COALESCE(SUM(ct.quantite), 0) AS nb_articles
         FROM COMMANDE c
         LEFT JOIN CONTENIR ct ON ct.id_commande = c.id_commande
         WHERE c.date_commande = ? AND c.statut <> 'Annulée'
         GROUP BY creneau"
    );
    $stmt->execute([$jour]);
    $occupation = [];
    foreach ($stmt->fetchAll() as $ligne) {
        $occupation[$ligne['creneau']] = [
            'commandes' => (int) $ligne['nb_commandes'],
            'articles'  => (int) $ligne['nb_articles'],
        ];
    }
    return $occupation;
}

/**
 * Créneaux proposés aujourd'hui, avec leur disponibilité pour un panier de $nbArticles articles.
 * Un créneau est complet si le nombre de commandes OU le nombre d'articles dépasserait la capacité.
 * Les créneaux déjà passés ou trop proches (délai de préparation) ne sont pas proposés.
 */
function creneaux_disponibles(int $nbArticles): array
{
    $maintenant = new DateTimeImmutable('now');
    $jour       = $maintenant->format('Y-m-d');
    $plusTot    = $maintenant->modify('+' . CRENEAU_DELAI_MINUTES . ' minutes');
    $fin        = new DateTimeImmutable($jour . ' ' . CRENEAU_FIN);
    $occupation = occupation_creneaux($jour);

    $liste = [];
    for ($t = new DateTimeImmutable($jour . ' ' . CRENEAU_DEBUT); $t <= $fin; $t = $t->modify('+' . CRENEAU_PAS_MINUTES . ' minutes')) {
        if ($t < $plusTot) {
            continue;
        }
        $cle = $t->format('H:i');
        $occ = $occupation[$cle] ?? ['commandes' => 0, 'articles' => 0];
        $complet = $occ['commandes'] >= CRENEAU_CAPACITE_COMMANDES
            || $occ['articles'] + $nbArticles > CRENEAU_CAPACITE_ARTICLES;
        $liste[] = ['valeur' => $cle, 'libelle' => $cle, 'libre' => !$complet];
    }
    return $liste;
}

/* ---------- Session invité ---------- */

/**
 * Utilisateur auquel rattacher la commande.
 * - visiteur connecté : son compte ;
 * - invité : une ligne UTILISATEUR « invité » créée une fois par session (COMMANDE.id_utilisateur est obligatoire).
 *   L'e-mail enregistré est fictif et unique (aucune collision avec une inscription) et le mot de passe est
 *   aléatoire : cette ligne ne permet aucune connexion. Le téléphone est conservé s'il a été saisi.
 */
function utilisateur_pour_commande(array $valeurs): int
{
    if (utilisateur_connecte()) {
        return (int) $_SESSION['utilisateur']['id'];
    }

    $telephone = str_contains($valeurs['contact'], '@') ? null : $valeurs['contact'];

    if (!empty($_SESSION['invite_id'])) {
        $id = (int) $_SESSION['invite_id'];
        $stmt = pdo()->prepare('UPDATE UTILISATEUR SET nom = ?, prenom = ?, telephone = ? WHERE id_utilisateur = ?');
        $stmt->execute([$valeurs['nom'], $valeurs['prenom'], $telephone, $id]);
        if ($stmt->rowCount() > 0 || utilisateur_existe($id)) {
            return $id;
        }
    }

    $stmt = pdo()->prepare(
        'INSERT INTO UTILISATEUR (nom, prenom, email, telephone, date_inscription, mot_de_passe)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $valeurs['nom'],
        $valeurs['prenom'],
        'invite.' . bin2hex(random_bytes(16)) . '@invite.invalid', // 54 caractères (colonne : 55)
        $telephone,
        date('Y-m-d'),
        password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),
    ]);
    $_SESSION['invite_id'] = (int) pdo()->lastInsertId();
    return $_SESSION['invite_id'];
}

function utilisateur_existe(int $id): bool
{
    $stmt = pdo()->prepare('SELECT 1 FROM UTILISATEUR WHERE id_utilisateur = ?');
    $stmt->execute([$id]);
    return $stmt->fetchColumn() !== false;
}

/* ---------- Code PIN ---------- */

/**
 * PIN à 4 chiffres, unique parmi les commandes actives du jour (non retirées, non annulées) :
 * ce sont les seules qui peuvent attendre à la borne en même temps. Un code libéré par une commande retirée
 * ou annulée redevient disponible.
 * À appeler pendant que le verrou de commande est tenu : voir commande_enregistrer().
 */
function pin_unique(): ?string
{
    $marqueurs = implode(',', array_fill(0, count(STATUTS_ACTIFS), '?'));
    $stmt = pdo()->prepare(
        "SELECT code_pin FROM COMMANDE WHERE code_pin IS NOT NULL AND date_commande = ? AND statut IN ($marqueurs)"
    );
    $stmt->execute(array_merge([date('Y-m-d')], STATUTS_ACTIFS));
    $utilises = array_flip($stmt->fetchAll(PDO::FETCH_COLUMN));

    if (count($utilises) >= 10000) {
        return null;
    }
    for ($essai = 0; $essai < 200; $essai++) {
        $pin = sprintf('%04d', random_int(0, 9999));
        if (!isset($utilises[$pin])) {
            return $pin;
        }
    }
    // Presque tous les codes sont pris : parcours déterministe à partir d'un point aléatoire
    $depart = random_int(0, 9999);
    for ($i = 0; $i < 10000; $i++) {
        $pin = sprintf('%04d', ($depart + $i) % 10000);
        if (!isset($utilises[$pin])) {
            return $pin;
        }
    }
    return null;
}

/* ---------- Enregistrement ---------- */

/**
 * Enregistre la commande (COMMANDE + CONTENIR) dans une transaction.
 * Le verrou MySQL « at_commande » sérialise la vérification du créneau, le choix du PIN et l'insertion :
 * deux commandes simultanées ne peuvent ni dépasser la capacité d'un créneau ni recevoir le même PIN.
 *
 * Retourne ['ok' => true, 'id' => n] ou ['ok' => false, 'champ' => 'creneau'|null, 'erreur' => message].
 */
function commande_enregistrer(array $valeurs, array $etat): array
{
    $pdo = pdo();
    $stmt = $pdo->prepare('SELECT GET_LOCK(?, 10)');
    $stmt->execute(['at_commande']);
    if ((int) $stmt->fetchColumn() !== 1) {
        return ['ok' => false, 'champ' => null, 'erreur' => 'Le service est très sollicité. Veuillez réessayer dans un instant.'];
    }

    try {
        // 1. Le créneau doit exister et être libre pour ce panier (vérification faite sous verrou)
        $creneau = null;
        foreach (creneaux_disponibles((int) $etat['nb_articles']) as $c) {
            if ($c['valeur'] === $valeurs['creneau']) {
                $creneau = $c;
            }
        }
        if ($creneau === null) {
            return ['ok' => false, 'champ' => 'creneau', 'erreur' => 'Ce créneau n’est plus proposé. Choisissez-en un autre.'];
        }
        if (!$creneau['libre']) {
            return ['ok' => false, 'champ' => 'creneau', 'erreur' => 'Ce créneau vient de se remplir. Choisissez-en un autre.'];
        }

        // 2. Borne de retrait (la table BORNE doit contenir au moins une ligne)
        $idBorne = $pdo->query('SELECT id_borne FROM BORNE ORDER BY id_borne LIMIT 1')->fetchColumn();
        if ($idBorne === false) {
            error_log('Commande : la table BORNE est vide.');
            return ['ok' => false, 'champ' => null, 'erreur' => 'Aucune borne de retrait n’est configurée. Veuillez réessayer plus tard.'];
        }

        // 3. PIN unique
        $pin = pin_unique();
        if ($pin === null) {
            return ['ok' => false, 'champ' => null, 'erreur' => 'Impossible de générer un code PIN pour le moment. Veuillez réessayer plus tard.'];
        }

        // 4. Enregistrement atomique
        $pdo->beginTransaction();
        try {
            $idUtilisateur = utilisateur_pour_commande($valeurs);
            $total = number_format($etat['total_c'] / 100, 2, '.', '');

            $stmt = $pdo->prepare(
                'INSERT INTO COMMANDE (id_utilisateur, id_borne, date_commande, creneau_retrait, statut, montant_total, mode_paiement, statut_paiement, code_pin)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $idUtilisateur, (int) $idBorne, date('Y-m-d'), $valeurs['creneau'] . ':00', STATUT_EN_ATTENTE,
                $total, PAIEMENT_MODE_DEFAUT, PAIEMENT_STATUT_DEFAUT, $pin,
            ]);
            $idCommande = (int) $pdo->lastInsertId();

            $ligne = $pdo->prepare('INSERT INTO CONTENIR (id_commande, id_plat, quantite, prix_unitaire) VALUES (?, ?, ?, ?)');
            foreach ($etat['lignes'] as $l) {
                $ligne->execute([$idCommande, $l['id_plat'], $l['quantite'], number_format($l['unitaire_c'] / 100, 2, '.', '')]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return ['ok' => true, 'id' => $idCommande];
    } finally {
        $pdo->prepare('SELECT RELEASE_LOCK(?)')->execute(['at_commande']);
    }
}

/** Mémorise la commande dans la session (un invité n'a pas de compte : la session sert de clé de suivi). */
function commande_memoriser_session(int $idCommande): void
{
    $liste = array_map('intval', is_array($_SESSION['commandes'] ?? null) ? $_SESSION['commandes'] : []);
    $liste[] = $idCommande;
    $_SESSION['commandes'] = array_slice(array_values(array_unique($liste)), -20);
    $_SESSION['derniere_commande'] = $idCommande;
}

/* ---------- Lecture et suivi ---------- */

/**
 * Commande avec ses lignes, uniquement si elle appartient à cette session (invité) ou à l'utilisateur connecté.
 */
function commande_pour_session(int $idCommande): ?array
{
    if ($idCommande <= 0) {
        return null;
    }
    $stmt = pdo()->prepare(
        "SELECT id_commande, id_utilisateur, date_commande, TIME_FORMAT(creneau_retrait, '%H:%i') AS creneau,
                statut, montant_total, code_pin
         FROM COMMANDE WHERE id_commande = ?"
    );
    $stmt->execute([$idCommande]);
    $commande = $stmt->fetch();
    if ($commande === false) {
        return null;
    }

    $dansSession = in_array($idCommande, array_map('intval', is_array($_SESSION['commandes'] ?? null) ? $_SESSION['commandes'] : []), true);
    $proprietaire = utilisateur_connecte() && (int) $commande['id_utilisateur'] === (int) $_SESSION['utilisateur']['id'];
    if (!$dansSession && !$proprietaire) {
        return null;
    }

    $stmt = pdo()->prepare(
        'SELECT p.nom_plat, ct.quantite, ct.prix_unitaire
         FROM CONTENIR ct JOIN PLAT p ON p.id_plat = ct.id_plat
         WHERE ct.id_commande = ? ORDER BY p.nom_plat'
    );
    $stmt->execute([$idCommande]);
    $commande['lignes'] = $stmt->fetchAll();
    return $commande;
}

/** Position du statut dans la timeline (0 = En attente) ; null si le statut n'est pas une étape (retirée, annulée…). */
function etape_du_statut(string $statut): ?int
{
    $index = array_search($statut, array_keys(ETAPES_SUIVI), true);
    return $index === false ? null : (int) $index;
}
