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