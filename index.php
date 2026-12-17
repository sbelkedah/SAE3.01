<?php
require __DIR__ . '/includes/bootstrap.php';

$plats = plats_disponibles();

afficher_entete('Accueil', 'accueil');
afficher_debut_page('Page d’Accueil');
afficher_carte_compte(
    'Bienvenue sur À Table',
    'Connectez-vous ou créez un compte pour retrouver vos commandes et régler plus vite',
    'Ravis de vous revoir sur notre application de Click & Collect'
);
afficher_fin_page();
?>

<section class="catalogue" aria-labelledby="titre-carte">
    <h2 id="titre-carte" class="catalogue__titre">La carte des plats</h2>
    <?php if (empty($plats)): ?>
        <p>Aucun plat disponible pour le moment.</p>
    <?php else: ?>
        <div class="grille-plats">
            <?php foreach ($plats as $plat): ?>
                <article class="carte-plat">
                    <img
                        class="carte-plat__image"
                        src="<?= e($plat['image_url']) ?>"
                        alt="<?= e($plat['nom_plat']) ?>"
                        loading="lazy"
                    >
                    <div class="carte-plat__corps">
                        <span class="carte-plat__categorie"><?= e($plat['categorie']) ?></span>
                        <h3 class="carte-plat__nom"><?= e($plat['nom_plat']) ?></h3>
                        <p class="carte-plat__desc"><?= e($plat['description']) ?></p>
                        <div class="carte-plat__pied">
                            <span class="carte-plat__prix"><?= e($plat['prix']) ?> €</span>
                            <?php if (!empty($plat['nutriscore'])): ?>
                                <span class="carte-plat__nutri carte-plat__nutri--<?= strtolower(e($plat['nutriscore'])) ?>">
                                    Nutri-Score <?= e($plat['nutriscore']) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php
afficher_pied();