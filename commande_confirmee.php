<?php
require __DIR__ . '/includes/bootstrap.php';

// Récapitulatif laissé par panier.php après validation ; sans commande récente, retour au panier.
$commande = $_SESSION['commande'] ?? null;
if (!is_array($commande)) {
    rediriger('panier.php');
}

afficher_entete('Commande confirmée', 'commandes');
afficher_debut_catalogue('Confirmation');
?>
        <section class="carte carte--centre confirmation" aria-labelledby="titre-confirmation">
            <div class="medaillon medaillon--valide" aria-hidden="true"><?= icone('valide', 40) ?></div>
            <div class="carte__textes">
                <h2 class="carte__titre" id="titre-confirmation">Votre commande est validée !</h2>
                <p class="carte__texte">Merci <?= e($commande['prenom']) ?>, voici le récapitulatif de votre commande du <?= e($commande['validee_le']) ?>.</p>
            </div>

            <ul class="recap">
                <?php foreach ($commande['lignes'] as $ligne): ?>
                    <li class="recap__ligne">
                        <span><?= (int) $ligne['quantite'] ?> × <?= e($ligne['nom']) ?></span>
                        <span><?= e($ligne['sous_total']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="recap__total"><span>Total</span><strong><?= e($commande['total']) ?></strong></p>
            <p class="recap__contact">
                Commande au nom de <strong><?= e($commande['prenom']) ?> <?= e($commande['nom']) ?></strong><br>
                Contact : <?= e($commande['contact']) ?>
            </p>

            <a class="bouton bouton--bloc bouton--primaire" href="index.php">Retour à l’accueil</a>
        </section>
<?php
afficher_fin_catalogue();
afficher_pied();
