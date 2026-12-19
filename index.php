<?php
ini_set('display_errors', '1');
error_reporting(E_ALL);
require __DIR__ . '/includes/bootstrap.php';

try {
    $plats = plats_disponibles();
} catch (PDOException | RuntimeException $e) {
    if ($e instanceof PDOException) {
        error_log('Accueil : erreur SQL ' . $e->getCode());
    }
    $plats = [];
    $erreur = 'Le catalogue est momentanément indisponible. Veuillez réessayer plus tard.';
}

afficher_entete('Accueil', 'accueil');
afficher_debut_catalogue('Page d’Accueil');
?>
        <section class="resultats" aria-labelledby="titre-plats">
            <div class="resultats__entete">
                <h2 class="resultats__titre" id="titre-plats">Nos plats</h2>
                <a class="bouton bouton--petit" href="recherche.php">Filtrer les plats</a>
            </div>
            <?php if (isset($erreur)): ?>
                <p class="alerte" role="alert"><?= e($erreur) ?></p>
            <?php elseif (!$plats): ?>
                <p class="carte__texte">Aucun plat disponible pour le moment.</p>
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
afficher_fin_catalogue();
afficher_pied();


