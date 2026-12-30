<?php
require __DIR__ . '/includes/bootstrap.php';

/*
 * Panier : page (GET) + actions (POST).
 * Actions : ajouter (+1), quantite (nouvelle quantité), retirer (supprime la ligne), commander (formulaire : enregistre la commande).
 * Avec JavaScript (en-tête X-Requested-With: fetch) la réponse est un JSON contenant l'état complet du panier ;
 * sans JavaScript, on redirige vers la page (le formulaire reste fonctionnel).
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') !== 'commander') {
    $json   = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
    $statut = 200;
    $erreur = null;
    $etat   = null;

    try {
        if (!csrf_valide()) {
            $statut = 403;
            $erreur = 'Votre session a expiré. Rechargez la page.';
        } else {
            $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
            $id = filter_var($_POST['id_plat'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

            if ($id === false || $id === null) {
                $statut = 422;
                $erreur = 'Plat invalide.';
            } elseif ($action === 'ajouter') {
                $erreur = panier_ajouter($id);
            } elseif ($action === 'retirer') {
                panier_retirer($id);
            } elseif ($action === 'quantite') {
                $quantite = filter_var($_POST['quantite'] ?? null, FILTER_VALIDATE_INT);
                $erreur = ($quantite === false || $quantite === null)
                    ? 'Quantité invalide : choisissez entre 1 et ' . PANIER_QTE_MAX . '.'
                    : panier_definir_quantite($id, $quantite);
            } else {
                $statut = 400;
                $erreur = 'Action inconnue.';
            }
            if ($erreur !== null && $statut === 200) {
                $statut = 422;
            }
        }
        $etat = panier_etat(); // renvoyé même en cas d'erreur : le navigateur se resynchronise
    } catch (PDOException | RuntimeException $e) {
        if ($e instanceof PDOException) {
            error_log('Panier : erreur SQL ' . $e->getCode());
        }
        $statut = 500;
        $erreur = 'Le panier est momentanément indisponible. Veuillez réessayer plus tard.';
    }

    if ($json) {
        http_response_code($statut);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        echo json_encode(['ok' => $erreur === null, 'erreur' => $erreur, 'panier' => $etat], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $_SESSION['panier_erreur'] = $erreur;
    rediriger('panier.php');
}

// Validation de la commande (formulaire classique : en cas d'erreur la page est réaffichée avec les saisies)
$valeursCommande = ['prenom' => '', 'nom' => '', 'contact' => '', 'creneau' => ''];
$erreursCommande = [];
$erreurCommande  = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'commander') {
    try {
        $etatCommande = panier_etat();
        [$valeursCommande, $erreursCommande] = valider_commande($_POST);
        $versionVue = filter_var($_POST['panier_version'] ?? null, FILTER_VALIDATE_INT);

        if (!csrf_valide()) {
            $erreurCommande = 'Votre session a expiré. Rechargez la page.';
        } elseif ($etatCommande['vide']) {
            $erreurCommande = 'Votre panier est vide. Ajoutez au moins un plat avant de valider.';
        } elseif ($versionVue !== $etatCommande['version']) {
            // Le panier a changé (autre onglet, plat devenu indisponible…) : on ne valide pas à l'aveugle
            $erreurCommande = 'Votre panier a été modifié depuis l’affichage de cette page. Vérifiez-le, puis validez de nouveau.';
        } elseif (!$erreursCommande) {
            // Enregistrement en base (créneau vérifié, PIN unique, transaction) : voir models/commande.php
            $resultat = commande_enregistrer($valeursCommande, $etatCommande);
            if ($resultat['ok']) {
                commande_memoriser_session($resultat['id']);
                panier_vider();
                rediriger('commande_confirmee.php#contenu'); // « #contenu » remplace le #commande du formulaire dans l'adresse
            }
            if ($resultat['champ'] === 'creneau') {
                $erreursCommande['creneau'] = $resultat['erreur'];
                if (!empty($resultat['suggestion'])) {
                    $valeursCommande['creneau'] = $resultat['suggestion']; // le menu est réaffiché avec le créneau proposé
                }
            } else {
                $erreurCommande = $resultat['erreur'];
            }
        }
    } catch (PDOException | RuntimeException $e) {
        if ($e instanceof PDOException) {
            error_log('Commande : erreur SQL ' . $e->getCode());
        }
        $erreurCommande = 'La commande est momentanément indisponible. Veuillez réessayer plus tard.';
    }
}

// Message d'erreur laissé par une action sans JavaScript (affiché une seule fois)
$erreurFlash = $_SESSION['panier_erreur'] ?? null;
unset($_SESSION['panier_erreur']);

try {
    $etat = panier_etat();
    $creneaux = creneaux_disponibles($etat['nb_articles']);
} catch (PDOException | RuntimeException $e) {
    $creneaux = [];
    if ($e instanceof PDOException) {
        error_log('Panier : erreur SQL ' . $e->getCode());
    }
    $etat = null;
    $erreurFlash = 'Le panier est momentanément indisponible. Veuillez réessayer plus tard.';
}

afficher_entete('Panier', 'commandes');
afficher_debut_catalogue('Panier');
?>
        <section class="panier" aria-label="Contenu du panier">
            <p class="sr-seul" id="panier-statut" role="status" aria-live="polite"></p>
            <p class="alerte" id="panier-erreur" role="alert" <?= $erreurFlash ? '' : 'hidden' ?>><?= e((string) $erreurFlash) ?></p>

            <?php if ($etat !== null): ?>
                <div class="panier__corps" id="panier-contenu" <?= $etat['vide'] ? 'hidden' : '' ?>>
                    <div class="panier__recap">
                        <ul class="panier__liste" id="panier-liste">
                            <?php foreach ($etat['lignes'] as $ligne): ?>
                                <?php afficher_ligne_panier($ligne); ?>
                            <?php endforeach; ?>
                        </ul>
                        <p class="panier__total">
                            <span>Total</span>
                            <strong id="panier-total"><?= e($etat['total']) ?></strong>
                        </p>
                    </div>
                    <?php afficher_formulaire_commande($valeursCommande, $erreursCommande, $erreurCommande, $etat['version'], $creneaux); ?>
                </div>
                <div class="vide" id="panier-vide" tabindex="-1" <?= $etat['vide'] ? '' : 'hidden' ?>>
                    <p class="vide__titre">Votre panier est vide.</p>
                    <p class="carte__texte">Ajoutez des plats depuis le catalogue pour les retrouver ici.</p>
                    <a class="bouton bouton--primaire" href="index.php">Voir les plats</a>
                </div>
            <?php endif; ?>
        </section>
<?php
afficher_fin_catalogue();
afficher_pied(['assets/js/creneaux.js']);
