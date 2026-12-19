<?php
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
                <?php afficher_grille_plats($plats); ?>
            <?php endif; ?>
        </section>
<?php
afficher_fin_catalogue();
afficher_pied();
