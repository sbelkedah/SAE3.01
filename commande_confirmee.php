<?php
require __DIR__ . '/includes/bootstrap.php';

// Commande qui vient d'être enregistrée (clé : la session, invité ou connecté)
try {
    $commande = commande_pour_session((int) ($_SESSION['derniere_commande'] ?? 0));
} catch (PDOException | RuntimeException $e) {
    if ($e instanceof PDOException) {
        error_log('Confirmation : erreur SQL ' . $e->getCode());
    }
    $commande = null;
}
if ($commande === null) {
    rediriger('panier.php');
}

afficher_entete('Commande confirmée', 'commandes');
afficher_debut_catalogue('Confirmation');
?>
        <section class="carte carte--centre confirmation" aria-labelledby="titre-confirmation">
            <div class="medaillon medaillon--valide" aria-hidden="true"><?= icone('valide', 40) ?></div>
            <div class="carte__textes">
                <h2 class="carte__titre" id="titre-confirmation">Votre commande est enregistrée !</h2>
                <p class="carte__texte">
                    Commande n° <?= (int) $commande['id_commande'] ?> · retrait aujourd’hui à <strong><?= e($commande['creneau']) ?></strong>
                </p>
            </div>

            <?php afficher_pin((string) $commande['code_pin']); ?>

            <ul class="recap">
                <?php foreach ($commande['lignes'] as $ligne): ?>
                    <li class="recap__ligne">
                        <span><?= (int) $ligne['quantite'] ?> × <?= e($ligne['nom_plat']) ?></span>
                        <span><?= e(formater_centimes(prix_en_centimes((string) $ligne['prix_unitaire']) * (int) $ligne['quantite'])) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="recap__total"><span>Total</span><strong><?= e(formater_centimes(prix_en_centimes((string) $commande['montant_total']))) ?></strong></p>

            <a class="bouton bouton--bloc bouton--primaire" href="suivi.php?id=<?= (int) $commande['id_commande'] ?>">Suivre ma commande</a>
            <a class="bouton bouton--bloc" href="recu.php?id=<?= (int) $commande['id_commande'] ?>">Voir mon reçu</a>
            <a class="bouton bouton--bloc" href="index.php">Retour à l’accueil</a>
        </section>
<?php
afficher_fin_catalogue();
afficher_pied();
