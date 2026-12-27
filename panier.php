<?php
declare(strict_types=1);

/**
 * Panier stocké en session : $_SESSION['panier'] = [ id_plat => quantité ].
 * La session ne contient QUE des identifiants et des quantités. Les noms, images et prix sont toujours
 * relus dans la table PLAT : un prix envoyé par le navigateur n'est jamais utilisé.
 */

/** Quantité maximale par plat (évite les valeurs aberrantes). */
const PANIER_QTE_MAX = 10;

/** « 5.50 » (VARCHAR en base) → 550 centimes : les calculs se font en entiers, sans erreur d'arrondi. */
function prix_en_centimes(string $prix): int
{
    return (int) round(((float) $prix) * 100);
}

function formater_centimes(int $centimes): string
{
    return number_format($centimes / 100, 2, ',', ' ') . ' €';
}

/**
 * Enregistre le panier et incrémente son numéro de version.
 * Le navigateur compare ces versions pour ignorer une réponse arrivée en retard (requêtes simultanées).
 */
function panier_enregistrer(array $panier): void
{
    $_SESSION['panier'] = $panier;
    $_SESSION['panier_version'] = (int) ($_SESSION['panier_version'] ?? 0) + 1;
}

/** Lit le panier en session et écarte toute entrée invalide. */
function panier_brut(): array
{
    $propre = [];
    $session = $_SESSION['panier'] ?? [];
    if (!is_array($session)) {
        return [];
    }
    foreach ($session as $id => $quantite) {
        $id = (int) $id;
        $quantite = (int) $quantite;
        if ($id > 0 && $quantite >= 1) {
            $propre[$id] = min($quantite, PANIER_QTE_MAX);
        }
    }
    return $propre;
}

function panier_nb_articles(): int
{
    return array_sum(panier_brut());
}

/** Vrai si le plat existe et est disponible (requête préparée). */
function plat_disponible(int $idPlat): bool
{
    $stmt = pdo()->prepare('SELECT 1 FROM PLAT WHERE id_plat = ? AND disponible = 1');
    $stmt->execute([$idPlat]);
    return $stmt->fetchColumn() !== false;
}

/** Ajoute 1 exemplaire. Retourne un message d'erreur, ou null si tout s'est bien passé. */
function panier_ajouter(int $idPlat): ?string
{
    if (!plat_disponible($idPlat)) {
        return 'Ce plat n’est plus disponible.';
    }
    $panier = panier_brut();
    $actuelle = $panier[$idPlat] ?? 0;
    if ($actuelle >= PANIER_QTE_MAX) {
        return 'Quantité maximale atteinte (' . PANIER_QTE_MAX . ' par plat).';
    }
    $panier[$idPlat] = $actuelle + 1;
    panier_enregistrer($panier);
    return null;
}

/**
 * Fixe la quantité d'un plat déjà présent dans le panier.
 * 0 retire la ligne ; une valeur négative ou supérieure au maximum est refusée (le panier reste inchangé).
 */
function panier_definir_quantite(int $idPlat, int $quantite): ?string
{
    $panier = panier_brut();
    if (!isset($panier[$idPlat])) {
        return 'Ce plat n’est pas dans votre panier.';
    }
    if ($quantite < 0 || $quantite > PANIER_QTE_MAX) {
        return 'Quantité invalide : choisissez entre 1 et ' . PANIER_QTE_MAX . '.';
    }
    if ($quantite === 0) {
        unset($panier[$idPlat]);
    } else {
        $panier[$idPlat] = $quantite;
    }
    panier_enregistrer($panier);
    return null;
}

/** Retire une ligne (sans effet si elle est déjà absente : l'action est idempotente). */
function panier_retirer(int $idPlat): void
{
    $panier = panier_brut();
    if (isset($panier[$idPlat])) {
        unset($panier[$idPlat]);
        panier_enregistrer($panier);
    }
}

/** Vide le panier (après validation de la commande). */
function panier_vider(): void
{
    panier_enregistrer([]);
}

/**
 * État complet du panier : lignes, sous-totaux, total (tout est calculé ici, côté serveur).
 * Les plats supprimés ou devenus indisponibles sont retirés de la session pour garder un panier cohérent.
 */
function panier_etat(): array
{
    $panier = panier_brut();
    $lignes = [];
    $total = 0;

    if ($panier) {
        $ids = array_keys($panier);
        $jokers = implode(',', array_fill(0, count($ids), '?'));
        $stmt = pdo()->prepare(
            "SELECT id_plat, nom_plat, prix, image_url
             FROM PLAT
             WHERE disponible = 1 AND id_plat IN ($jokers)"
        );
        $stmt->execute($ids);
        $plats = [];
        foreach ($stmt->fetchAll() as $plat) {
            $plats[(int) $plat['id_plat']] = $plat;
        }

        $propre = [];
        foreach ($panier as $id => $quantite) { // on garde l'ordre d'ajout
            if (!isset($plats[$id])) {
                continue;
            }
            $unitaire = prix_en_centimes($plats[$id]['prix']);
            $sousTotal = $unitaire * $quantite;
            $total += $sousTotal;
            $propre[$id] = $quantite;
            $lignes[] = [
                'id_plat'       => $id,
                'nom'           => $plats[$id]['nom_plat'],
                'image'         => $plats[$id]['image_url'],
                'quantite'      => $quantite,
                'quantite_max'  => PANIER_QTE_MAX,
                'unitaire'      => formater_centimes($unitaire),
                'unitaire_c'    => $unitaire,
                'sous_total'    => formater_centimes($sousTotal),
                'sous_total_c'  => $sousTotal,
            ];
        }
        if ($propre !== $panier) {
            panier_enregistrer($propre);
        }
    }

    return [
        'version'     => (int) ($_SESSION['panier_version'] ?? 0),
        'lignes'      => $lignes,
        'total'       => formater_centimes($total),
        'total_c'     => $total,
        'nb_articles' => array_sum(array_column($lignes, 'quantite')),
        'vide'        => $lignes === [],
    ];
}
