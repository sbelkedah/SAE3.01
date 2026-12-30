<?php
require __DIR__ . '/includes/bootstrap.php';

/*
 * Suivi d'une commande : page avec timeline, et même URL en JSON (?format=json) pour la mise à jour automatique.
 * Accès réservé à la session qui a passé la commande (invité) ou à l'utilisateur connecté propriétaire.
 */
$json = ($_GET['format'] ?? '') === 'json';
$id   = filter_var($_GET['id'] ?? ($_SESSION['derniere_commande'] ?? 0), FILTER_VALIDATE_INT);
$id   = $id === false ? 0 : (int) $id;

$erreurBase = false;
try {
    $commande = commande_pour_session($id);
} catch (PDOException | RuntimeException $e) {
    if ($e instanceof PDOException) {
        error_log('Suivi : erreur SQL ' . $e->getCode());
    }
    $commande   = null;
    $erreurBase = true;
}

if ($json) {
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    if ($commande === null) {
        http_response_code($erreurBase ? 500 : 404);
        echo json_encode(['ok' => false, 'erreur' => $erreurBase ? 'Service momentanément indisponible.' : 'Commande introuvable.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $etape = etape_du_statut($commande['statut']);
    echo json_encode([
        'ok'     => true,
        'statut' => $commande['statut'],
        'etape'  => $etape,
        'final'  => $etape === null || $etape === count(ETAPES_SUIVI) - 1,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

afficher_entete('Suivi de commande', 'commandes');
afficher_debut_catalogue('Suivi de commande');

if ($commande === null):
?>
        <section class="carte carte--centre confirmation">
            <p class="vide__titre"><?= $erreurBase ? 'Le suivi est momentanément indisponible.' : 'Commande introuvable.' ?></p>
            <p class="carte__texte">
                <?= $erreurBase
                    ? 'Veuillez réessayer dans un instant.'
                    : 'Le suivi n’est accessible que depuis le navigateur qui a passé la commande.' ?>
            </p>
            <a class="bouton bouton--primaire" href="index.php">Retour à l’accueil</a>
        </section>
<?php else:
    $etape = etape_du_statut($commande['statut']);
?>
        <section class="carte suivi confirmation" aria-labelledby="titre-suivi"
                 data-url="suivi.php?id=<?= (int) $commande['id_commande'] ?>&amp;format=json">
            <div class="carte__textes">
                <h2 class="carte__titre" id="titre-suivi">Commande n° <?= (int) $commande['id_commande'] ?></h2>
                <p class="carte__texte">Retrait aujourd’hui à <strong><?= e($commande['creneau']) ?></strong></p>
            </div>

            <p class="sr-seul" id="suivi-annonce" role="status" aria-live="polite"></p>
            <?php afficher_timeline($commande['statut']); ?>
            <p class="carte__texte" id="statut-libre" <?= $etape === null ? '' : 'hidden' ?>>
                Statut de la commande : <strong id="statut-libre-valeur"><?= e($commande['statut']) ?></strong>
            </p>
            <p class="suivi__maj" id="suivi-maj">Mise à jour automatique : le statut se rafraîchit tout seul.</p>

            <?php afficher_pin((string) $commande['code_pin']); ?>
            <a class="bouton bouton--bloc" href="recu.php?id=<?= (int) $commande['id_commande'] ?>">Voir mon reçu</a>
        </section>
<?php endif;
afficher_fin_catalogue();
afficher_pied(['assets/js/suivi.js']);
