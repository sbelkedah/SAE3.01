<?php
require __DIR__ . '/includes/bootstrap.php';

[$filtres, $erreurs] = lire_filtres($_GET);
$actif = filtres_actifs($filtres);

try {
    $plats  = rechercher_plats($filtres);
    $bornes = bornes_prix();
} catch (PDOException | RuntimeException $e) {
    if ($e instanceof PDOException) {
        error_log('Recherche : erreur SQL ' . $e->getCode());
    }
    $plats  = [];
    $bornes = ['mini' => null, 'maxi' => null];
    $erreurs['base'] = 'Le catalogue est momentanément indisponible. Veuillez réessayer plus tard.';
}

if (($_GET['fragment'] ?? '') === '1') {
    afficher_resultats($plats, $erreurs, $actif);
    exit;
}

$infoPrix = $bornes['mini'] !== null
    ? 'Prix des plats : de ' . formater_prix_nombre($bornes['mini']) . ' à ' . formater_prix_nombre($bornes['maxi']) . ' €'
    : '';

$listeCategories = ['Plat chaud', 'Plat froid', 'Salade', 'Sandwich', 'Bowl', 'Dessert'];
$listeNutri = ['A', 'B', 'C', 'D'];

afficher_entete('Recherche', 'recherche');
afficher_debut_catalogue('Recherche');
?>
        <div class="recherche">
            <form class="filtres" id="form-filtres" method="get" action="recherche.php">
                <div class="champ" style="grid-column: 1 / -1;">
                    <label class="champ__label" for="q">Rechercher un plat</label>
                    <div class="saisie">
                        <?= icone('recherche', 20) ?>
                        <input class="saisie__input" id="q" name="q" type="text"
                               maxlength="100" autocomplete="off"
                               placeholder="Ex. lasagnes, salade, pizza…"
                               value="<?= e($filtres['q']) ?>">
                    </div>
                </div>
                <fieldset class="filtres__groupe">
                    <legend class="filtres__legende">Critères</legend>
                    <div class="puces">
                        <a class="puce puce--tous js-reinit<?= $actif ? '' : ' puce--actif' ?>" href="recherche.php">Tous</a>
                        <label class="puce">
                            <input type="checkbox" name="moins_de_5" value="1" <?= $filtres['moins5'] ? 'checked' : '' ?>>
                            <span>Moins de 5 €</span>
                        </label>
                        <label class="puce">
                            <input type="checkbox" name="mieux_notes" value="1" <?= $filtres['mieux_notes'] ? 'checked' : '' ?>>
                            <span>4★ et plus</span>
                        </label>
                        <?php foreach ($listeNutri as $n): ?>
                            <label class="puce">
                                <input type="checkbox" name="nutriscore[]" value="<?= e($n) ?>" <?= in_array($n, $filtres['nutriscore'], true) ? 'checked' : '' ?>>
                                <span>Nutri-score <?= e($n) ?></span>
                            </label>
                        <?php endforeach; ?>
                        <?php foreach ($listeCategories as $cat): ?>
                            <label class="puce">
                                <input type="checkbox" name="categorie[]" value="<?= e($cat) ?>" <?= in_array($cat, $filtres['categories'], true) ? 'checked' : '' ?>>
                                <span><?= e($cat) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
                <fieldset class="filtres__groupe">
                    <legend class="filtres__legende">Tranche de prix</legend>
                    <div class="filtres__prix">
                        <div class="champ">
                            <label class="champ__label" for="prix_min">Prix minimum (€)</label>
                            <div class="saisie<?= isset($erreurs['prix_min']) ? ' saisie--erreur' : '' ?>">
                                <input class="saisie__input" id="prix_min" name="prix_min" type="text" inputmode="decimal"
                                       maxlength="6" autocomplete="off" placeholder="Ex. 3,50"
                                       value="<?= e($_GET['prix_min'] ?? '') ?>"
                                       <?= isset($erreurs['prix_min']) ? 'aria-invalid="true"' : '' ?>>
                            </div>
                        </div>
                        <div class="champ">
                            <label class="champ__label" for="prix_max">Prix maximum (€)</label>
                            <div class="saisie<?= isset($erreurs['prix_max']) ? ' saisie--erreur' : '' ?>">
                                <input class="saisie__input" id="prix_max" name="prix_max" type="text" inputmode="decimal"
                                       maxlength="6" autocomplete="off" placeholder="Ex. 5,50"
                                       value="<?= e($_GET['prix_max'] ?? '') ?>"
                                       <?= isset($erreurs['prix_max']) ? 'aria-invalid="true"' : '' ?>>
                            </div>
                        </div>
                    </div>
                    <?php if ($infoPrix !== ''): ?><p class="filtres__info"><?= e($infoPrix) ?></p><?php endif; ?>
                </fieldset>
                <button class="bouton bouton--primaire bouton--bloc filtres__valider" type="submit">Appliquer les filtres</button>
            </form>

            <section class="resultats" aria-labelledby="titre-resultats">
                <h2 class="resultats__titre" id="titre-resultats">Nos plats</h2>
                <p class="resultats__compteur" id="statut" role="status"><?= e(libelle_nombre_plats(count($plats))) ?></p>
                <div id="resultats">
                    <?php afficher_resultats($plats, $erreurs, $actif); ?>
                </div>
            </section>
        </div>
<?php
afficher_fin_catalogue();
afficher_pied();