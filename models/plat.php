<?php
declare(strict_types=1);

function plats_disponibles(): array
{
    $stmt = pdo()->query(
        'SELECT id_plat, nom_plat, description, prix, categorie, nutriscore, image_url, disponible
         FROM PLAT
         WHERE disponible = 1
         ORDER BY categorie, nom_plat'
    );
    return joindre_avis($stmt->fetchAll());
}

function rechercher_plats(array $filtres): array
{
    $sql = 'SELECT id_plat, nom_plat, description, prix, categorie, nutriscore, image_url, disponible
            FROM PLAT
            WHERE disponible = 1';
    $params = [];

    if (!empty($filtres['q'])) {
        $sql .= ' AND (nom_plat LIKE ? OR description LIKE ?)';
        $terme = '%' . $filtres['q'] . '%';
        $params[] = $terme;
        $params[] = $terme;
    }
    if (!empty($filtres['moins5'])) {
        $sql .= ' AND CAST(prix AS DECIMAL(10,2)) <= 5';
    }
    if (!empty($filtres['nutriscore'])) {
        $jokers = implode(',', array_fill(0, count($filtres['nutriscore']), '?'));
        $sql .= " AND nutriscore IN ($jokers)";
        foreach ($filtres['nutriscore'] as $n) {
            $params[] = $n;
        }
    }
    if (!empty($filtres['categories'])) {
        $jokers = implode(',', array_fill(0, count($filtres['categories']), '?'));
        $sql .= " AND categorie IN ($jokers)";
        foreach ($filtres['categories'] as $c) {
            $params[] = $c;
        }
    }
    if ($filtres['prix_min'] !== null) {
        $sql .= ' AND CAST(prix AS DECIMAL(10,2)) >= ?';
        $params[] = $filtres['prix_min'];
    }
    if ($filtres['prix_max'] !== null) {
        $sql .= ' AND CAST(prix AS DECIMAL(10,2)) <= ?';
        $params[] = $filtres['prix_max'];
    }

    $sql .= ' ORDER BY categorie, nom_plat';
    $stmt = pdo()->prepare($sql);
    $stmt->execute($params);
    $plats = joindre_avis($stmt->fetchAll());

    if (!empty($filtres['mieux_notes'])) {
        $plats = array_values(array_filter(
            $plats,
            static fn(array $p): bool => $p['moyenne'] !== null && $p['moyenne'] >= 4.0
        ));
    }

    return $plats;
}

function bornes_prix(): array
{
    $stmt = pdo()->query(
        'SELECT MIN(CAST(prix AS DECIMAL(10,2))) AS mini,
                MAX(CAST(prix AS DECIMAL(10,2))) AS maxi
         FROM PLAT
         WHERE disponible = 1'
    );
    $row = $stmt->fetch();
    return [
        'mini' => ($row && $row['mini'] !== null) ? (float) $row['mini'] : null,
        'maxi' => ($row && $row['maxi'] !== null) ? (float) $row['maxi'] : null,
    ];
}

function joindre_avis(array $plats): array
{
    foreach ($plats as &$plat) {
        $plat['moyenne'] = null;
        $plat['nb_notes'] = 0;
        $plat['commentaires'] = [];
    }
    unset($plat);

    if (!$plats) {
        return $plats;
    }

    $ids = array_map(static fn(array $p): int => (int) $p['id_plat'], $plats);
    $jokers = implode(',', array_fill(0, count($ids), '?'));
    $index = array_flip($ids);

    $stmt = pdo()->prepare(
        "SELECT id_plat, AVG(note) AS moyenne, COUNT(*) AS nb_notes
         FROM AVIS
         WHERE id_plat IN ($jokers)
         GROUP BY id_plat"
    );
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $ligne) {
        $i = $index[(int) $ligne['id_plat']];
        $plats[$i]['moyenne'] = (float) $ligne['moyenne'];
        $plats[$i]['nb_notes'] = (int) $ligne['nb_notes'];
    }

    $stmt = pdo()->prepare(
        "SELECT a.id_plat, a.note, a.commentaire, a.date_avis, u.prenom
         FROM AVIS a
         JOIN UTILISATEUR u ON u.id_utilisateur = a.id_utilisateur
         WHERE a.est_valide = 1
           AND a.commentaire IS NOT NULL AND TRIM(a.commentaire) <> ''
           AND a.id_plat IN ($jokers)
         ORDER BY a.date_avis DESC, a.id_avis DESC"
    );
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $ligne) {
        $plats[$index[(int) $ligne['id_plat']]]['commentaires'][] = $ligne;
    }

    return $plats;
}