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

/* ---------- Bornes de retrait ---------- */

/** Identifiants des bornes en service (toute borne qui n'est pas « hors service »). */
function bornes_en_service(): array
{
    $stmt = pdo()->prepare('SELECT id_borne FROM BORNE WHERE statut_borne <> ? ORDER BY id_borne');
    $stmt->execute([BORNE_STATUT_HORS_SERVICE]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/** Réservations du jour par borne : [ id_borne => ['total' => n, 'creneaux' => ['HH:MM' => n]] ] (commandes non annulées). */
function occupation_bornes(string $jour): array
{
    $stmt = pdo()->prepare(
        "SELECT id_borne, TIME_FORMAT(creneau_retrait, '%H:%i') AS creneau, COUNT(*) AS nb
         FROM COMMANDE WHERE date_commande = ? AND statut <> 'Annulée'
         GROUP BY id_borne, creneau"
    );
    $stmt->execute([$jour]);
    $occupation = [];
    foreach ($stmt->fetchAll() as $l) {
        $id = (int) $l['id_borne'];
        $occupation[$id]['creneaux'][$l['creneau']] = (int) $l['nb'];
        $occupation[$id]['total'] = ($occupation[$id]['total'] ?? 0) + (int) $l['nb'];
    }
    return $occupation;
}

/**
 * Borne libre sur ce créneau : parmi les bornes en service non réservées sur le créneau, celle qui a le moins de
 * réservations aujourd'hui (répartition de la charge), à égalité la plus petite. null si aucune.
 * À appeler pendant que le verrou de commande est tenu : voir commande_enregistrer().
 */
function borne_attribuer(string $creneau): ?int
{
    $occupation = occupation_bornes(date('Y-m-d'));
    $retenue = null;
    $charge = PHP_INT_MAX;
    foreach (bornes_en_service() as $id) {
        if (($occupation[$id]['creneaux'][$creneau] ?? 0) >= BORNE_RESERVATIONS_PAR_CRENEAU) {
            continue;
        }
        $total = $occupation[$id]['total'] ?? 0;
        if ($total < $charge) {
            $charge = $total;
            $retenue = $id;
        }
    }
    return $retenue;
}

/**
 * Met à jour BORNE.statut_borne : « réservée » si la borne a au moins une commande active aujourd'hui,
 * « active » sinon. Les bornes « hors service » ne sont jamais modifiées.
 * À rappeler à chaque changement de statut d'une commande (retrait, annulation) par les futurs modules.
 */
function bornes_rafraichir_statuts(): void
{
    $marqueurs = implode(',', array_fill(0, count(STATUTS_ACTIFS), '?'));
    $stmt = pdo()->prepare(
        "UPDATE BORNE b
         SET b.statut_borne = IF(EXISTS (
                 SELECT 1 FROM COMMANDE c
                 WHERE c.id_borne = b.id_borne AND c.date_commande = ? AND c.statut IN ($marqueurs)
             ), ?, ?)
         WHERE b.statut_borne <> ?"
    );
    $stmt->execute(array_merge(
        [date('Y-m-d')], STATUTS_ACTIFS, [BORNE_STATUT_RESERVEE, BORNE_STATUT_LIBRE, BORNE_STATUT_HORS_SERVICE]
    ));
}

/* ---------- Créneaux de retrait ---------- */

/**
 * Créneaux proposés aujourd'hui, avec leur disponibilité pour un panier de $nbArticles articles.
 * Un créneau est complet si aucune borne n'est libre dessus ('borne' / 'aucune_borne') ou si la capacité de
 * préparation en articles serait dépassée ('preparation'). Les créneaux passés ou trop proches ne sont pas proposés.
 */
function creneaux_disponibles(int $nbArticles): array
{
    $maintenant = new DateTimeImmutable('now');
    $jour       = $maintenant->format('Y-m-d');
    $plusTot    = $maintenant->modify('+' . CRENEAU_DELAI_MINUTES . ' minutes');
    $fin        = new DateTimeImmutable($jour . ' ' . CRENEAU_FIN);
    $occupation = occupation_creneaux($jour);
    $bornes     = bornes_en_service();
    $parBorne   = occupation_bornes($jour);

    $liste = [];
    for ($t = new DateTimeImmutable($jour . ' ' . CRENEAU_DEBUT); $t <= $fin; $t = $t->modify('+' . CRENEAU_PAS_MINUTES . ' minutes')) {
        if ($t < $plusTot) {
            continue;
        }
        $cle = $t->format('H:i');

        $bornesLibres = 0;
        foreach ($bornes as $id) {
            if (($parBorne[$id]['creneaux'][$cle] ?? 0) < BORNE_RESERVATIONS_PAR_CRENEAU) {
                $bornesLibres++;
            }
        }
        $raison = null;
        if (!$bornes) {
            $raison = 'aucune_borne';
        } elseif ($bornesLibres === 0) {
            $raison = 'borne';
        } elseif (($occupation[$cle]['articles'] ?? 0) + $nbArticles > CRENEAU_CAPACITE_ARTICLES) {
            $raison = 'preparation';
        }
        $liste[] = ['valeur' => $cle, 'libelle' => $cle, 'libre' => $raison === null, 'raison' => $raison];
    }
    return $liste;
}

/** Créneau libre le plus proche après $choisi (sinon le premier libre) : proposé quand le créneau voulu n'est plus possible. */
function suggestion_creneau(array $creneaux, ?string $choisi): ?string
{
    $premier = null;
    foreach ($creneaux as $c) {
        if (!$c['libre']) {
            continue;
        }
        $premier ??= $c['valeur'];
        if ($choisi !== null && $c['valeur'] > $choisi) {
            return $c['valeur'];
        }
    }
    return $premier;
}

/** Message d'aide sous le menu des créneaux (même texte côté serveur et dans l'API JSON). */
function creneaux_message(array $creneaux): string
{
    if (!$creneaux) {
        return 'Aucun créneau de retrait n’est disponible pour le moment.';
    }
    if (array_filter($creneaux, static fn(array $c): bool => $c['libre'])) {
        return 'Créneaux de ' . CRENEAU_PAS_MINUTES . ' minutes. Un créneau complet ne peut pas être choisi.';
    }
    $raisons = array_column($creneaux, 'raison');
    if (in_array('aucune_borne', $raisons, true)) {
        return 'Aucune borne de retrait n’est en service pour le moment.';
    }
    if (in_array('preparation', $raisons, true)) {
        return 'Tous les créneaux sont complets pour ce panier.';
    }
    return 'Toutes les bornes sont réservées sur les créneaux restants.';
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
        // 1. Créneau existant, borne libre dessus et capacité de préparation : tout est vérifié sous verrou
        $liste = creneaux_disponibles((int) $etat['nb_articles']);
        $creneau = null;
        foreach ($liste as $c) {
            if ($c['valeur'] === $valeurs['creneau']) {
                $creneau = $c;
            }
        }
        if ($creneau === null || !$creneau['libre']) {
            $message = $creneau === null ? 'Ce créneau n’est plus proposé.'
                : ($creneau['raison'] === 'preparation' ? 'Ce créneau vient de se remplir.' : 'Aucune borne n’est disponible sur ce créneau.');
            $suggestion = suggestion_creneau($liste, $valeurs['creneau']);
            $message .= $suggestion !== null
                ? ' Créneau disponible le plus proche : ' . $suggestion . '.'
                : ' Aucun autre créneau n’est disponible aujourd’hui.';
            return ['ok' => false, 'champ' => 'creneau', 'erreur' => $message, 'suggestion' => $suggestion];
        }

        // 2. Attribution de la borne (la réservation est enregistrée dans la commande, plus bas)
        $idBorne = borne_attribuer($valeurs['creneau']);
        if ($idBorne === null) {
            return ['ok' => false, 'champ' => 'creneau', 'erreur' => 'Aucune borne n’est disponible sur ce créneau.', 'suggestion' => suggestion_creneau($liste, $valeurs['creneau'])];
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
                $idUtilisateur, $idBorne, date('Y-m-d'), $valeurs['creneau'] . ':00', STATUT_EN_ATTENTE,
                $total, PAIEMENT_MODE_DEFAUT, PAIEMENT_STATUT_DEFAUT, $pin,
            ]);
            $idCommande = (int) $pdo->lastInsertId();

            $ligne = $pdo->prepare('INSERT INTO CONTENIR (id_commande, id_plat, quantite, prix_unitaire) VALUES (?, ?, ?, ?)');
            foreach ($etat['lignes'] as $l) {
                $ligne->execute([$idCommande, $l['id_plat'], $l['quantite'], number_format($l['unitaire_c'] / 100, 2, '.', '')]);
            }
            bornes_rafraichir_statuts(); // la borne attribuée passe à « réservée »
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
        "SELECT c.id_commande, c.id_utilisateur, c.id_borne, c.date_commande, TIME_FORMAT(c.creneau_retrait, '%H:%i') AS creneau,
                c.statut, c.montant_total, c.mode_paiement, c.statut_paiement, c.code_pin,
                b.emplacement AS borne, u.nom AS client_nom, u.prenom AS client_prenom
         FROM COMMANDE c
         LEFT JOIN BORNE b ON b.id_borne = c.id_borne
         LEFT JOIN UTILISATEUR u ON u.id_utilisateur = c.id_utilisateur
         WHERE c.id_commande = ?"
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
