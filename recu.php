<?php
require __DIR__ . '/includes/bootstrap.php';

/*
 * Reçu / récapitulatif d'une commande, construit uniquement avec les données enregistrées en base.
 * Même contrôle d'accès que le suivi : session qui a passé la commande, ou utilisateur connecté propriétaire.
 * Le titre « Reçu de paiement » n'apparaît que si COMMANDE.statut_paiement vaut réellement « Payé ».
 */
$id = filter_var($_GET['id'] ?? ($_SESSION['derniere_commande'] ?? 0), FILTER_VALIDATE_INT);
$id = $id === false ? 0 : (int) $id;

$erreurBase = false;
try {
    $commande = commande_pour_session($id);
} catch (PDOException | RuntimeException $e) {
    if ($e instanceof PDOException) {
        error_log('Reçu : erreur SQL ' . $e->getCode());
    }
    $commande   = null;
    $erreurBase = true;
}

afficher_entete('Reçu', 'commandes');
afficher_debut_catalogue('Reçu');

if ($commande === null):
?>
        <section class="carte carte--centre confirmation">
            <p class="vide__titre"><?= $erreurBase ? 'Le reçu est momentanément indisponible.' : 'Reçu introuvable.' ?></p>
            <p class="carte__texte"><?= $erreurBase ? 'Veuillez réessayer dans un instant.' : 'Le reçu n’est accessible que depuis le navigateur qui a passé la commande.' ?></p>
            <a class="bouton bouton--primaire" href="index.php">Retour à l’accueil</a>
        </section>
<?php else:
    $paye   = $commande['statut_paiement'] === PAIEMENT_STATUT_PAYE;
    $titre  = $paye ? 'Reçu de paiement' : 'Récapitulatif de commande';
    $client = trim($commande['client_prenom'] . ' ' . $commande['client_nom']);
    $date   = formater_date((string) $commande['date_commande']);
?>
        <article class="carte recu" aria-labelledby="titre-recu">
            <header class="recu__entete">
                <p class="recu__marque">À Table · Click &amp; Collect</p>
                <h2 class="carte__titre" id="titre-recu"><?= e($titre) ?></h2>
                <p class="carte__texte">Commande n° <?= (int) $commande['id_commande'] ?></p>
            </header>

            <dl class="recu__infos">
                <div><dt>Date de la commande</dt><dd><?= e($date) ?></dd></div>
                <div><dt>Retrait</dt><dd><?= e($date) ?> à <?= e($commande['creneau']) ?><?= $commande['borne'] ? ' · ' . e($commande['borne']) : '' ?></dd></div>
                <?php if ($client !== ''): ?><div><dt>Client</dt><dd><?= e($client) ?></dd></div><?php endif; ?>
                <div><dt>Moyen de paiement</dt><dd><?= e($commande['mode_paiement']) ?></dd></div>
                <div><dt>Statut du paiement</dt><dd><?= e($commande['statut_paiement']) ?></dd></div>
            </dl>

            <div class="recu__tableau">
                <table class="recu__table">
                    <caption class="sr-seul">Détail de la commande</caption>
                    <thead>
                        <tr><th scope="col">Plat</th><th scope="col">Qté</th><th scope="col">Prix unitaire</th><th scope="col">Total</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($commande['lignes'] as $l):
                            $unitaire = prix_en_centimes((string) $l['prix_unitaire']); ?>
                            <tr>
                                <th scope="row"><?= e($l['nom_plat']) ?></th>
                                <td><?= (int) $l['quantite'] ?></td>
                                <td><?= e(formater_centimes($unitaire)) ?></td>
                                <td><?= e(formater_centimes($unitaire * (int) $l['quantite'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="recap__total"><span>Total</span><strong><?= e(formater_centimes(prix_en_centimes((string) $commande['montant_total']))) ?></strong></p>

            <?php if (!$paye): ?>
                <p class="carte__texte recu__note">Ce document est un récapitulatif : le paiement n’a pas encore été enregistré pour cette commande.</p>
            <?php endif; ?>

            <div class="recu__actions">
                <button class="bouton bouton--bloc bouton--primaire js-imprimer" type="button">Imprimer / Enregistrer en PDF</button>
                <a class="bouton bouton--bloc" href="suivi.php?id=<?= (int) $commande['id_commande'] ?>">Suivre ma commande</a>
            </div>
        </article>
<?php endif;
afficher_fin_catalogue();
afficher_pied(['assets/js/recu.js']);
