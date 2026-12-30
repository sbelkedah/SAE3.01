<?php
require __DIR__ . '/includes/bootstrap.php';

/*
 * Créneaux de retrait en JSON (rafraîchis par assets/js/creneaux.js).
 * La disponibilité dépend du contenu du panier en session (capacité de préparation en articles).
 */
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

try {
    $etat = panier_etat();
    $creneaux = creneaux_disponibles($etat['nb_articles']);
    echo json_encode(
        ['ok' => true, 'nb_articles' => $etat['nb_articles'], 'creneaux' => $creneaux, 'message' => creneaux_message($creneaux)],
        JSON_UNESCAPED_UNICODE
    );
} catch (PDOException | RuntimeException $e) {
    if ($e instanceof PDOException) {
        error_log('Créneaux : erreur SQL ' . $e->getCode());
    }
    http_response_code(500);
    echo json_encode(['ok' => false, 'erreur' => 'Créneaux momentanément indisponibles.'], JSON_UNESCAPED_UNICODE);
}
