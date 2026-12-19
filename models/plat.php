<?php
declare(strict_types=1);

/** Requêtes SQL de la table PLAT. */

function plats_disponibles(): array
{
    $stmt = pdo()->query(
        'SELECT id_plat, nom_plat, description, prix, categorie, nutriscore, image_url
         FROM PLAT
         WHERE disponible = 1
         ORDER BY categorie, nom_plat'
    );
    return $stmt->fetchAll();
}

function rechercher_plats(array $filtres): array
{
    $sql = 'SELECT id_plat, nom_plat, description, prix, categorie, nutriscore, image_url
            FROM PLAT
            WHERE disponible = 1';
    $params = [];

    if (!empty($filtres['moins5'])) {
        $sql .= ' AND CAST(prix AS DECIMAL(10,2)) < 5';
    }
    if (!empty($filtres['nutriscore'])) {
        $sql .= ' AND nutriscore = :nutri';
        $params[':nutri'] = $filtres['nutriscore'];
    }
    if ($filtres['prix_min'] !== null) {
        $sql .= ' AND CAST(prix AS DECIMAL(10,2)) >= :pmin';
        $params[':pmin'] = $filtres['prix_min'];
    }
    if ($filtres['prix_max'] !== null) {
        $sql .= ' AND CAST(prix AS DECIMAL(10,2)) <= :pmax';
        $params[':pmax'] = $filtres['prix_max'];
    }

    $sql .= ' ORDER BY categorie, nom_plat';
    $stmt = pdo()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function bornes_prix(): array
{
    $row = pdo()->query(
        'SELECT MIN(CAST(prix AS DECIMAL(10,2))) AS mini,
                MAX(CAST(prix AS DECIMAL(10,2))) AS maxi
         FROM PLAT
         WHERE disponible = 1'
    )->fetch();

    return [
        'mini' => ($row && $row['mini'] !== null) ? (float) $row['mini'] : null,
        'maxi' => ($row && $row['maxi'] !== null) ? (float) $row['maxi'] : null,
    ];
}