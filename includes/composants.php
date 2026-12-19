<?php
declare(strict_types=1);

require_once __DIR__ . '/icones.php';

const SLOGAN = 'La rapidité et le Click & Collect pour les étudiants de l’IUT.';

function champ(string $id, string $label, string $type, string $valeur, ?string $erreur, array $o = []): void
{
    $erreurId = $id . '-erreur';
    ?>
    <div class="champ<?= !empty($o['demi']) ? ' champ--demi' : '' ?>">
        <label class="champ__label" for="<?= e($id) ?>"><?= e($label) ?></label>
        <div class="saisie<?= $erreur ? ' saisie--erreur' : '' ?>">
            <input class="saisie__input" id="<?= e($id) ?>" name="<?= e($o['name'] ?? $id) ?>" type="<?= e($type) ?>"
                   value="<?= e($valeur) ?>"
                   placeholder="<?= e($o['placeholder'] ?? '') ?>"
                   autocomplete="<?= e($o['autocomplete'] ?? 'off') ?>"
                   <?php if (!empty($o['maxlength'])): ?>maxlength="<?= (int) $o['maxlength'] ?>"<?php endif; ?>
                   <?php if (!empty($o['inputmode'])): ?>inputmode="<?= e($o['inputmode']) ?>"<?php endif; ?>
                   <?php if (empty($o['facultatif'])): ?>required aria-required="true"<?php endif; ?>
                   <?php if ($erreur): ?>aria-invalid="true" aria-describedby="<?= e($erreurId) ?>"<?php endif; ?>>
            <?php if (!empty($o['cadenas'])): ?><?= icone('cadenas', 20) ?><?php endif; ?>
        </div>
        <?php if ($erreur): ?>
            <p class="champ__erreur" id="<?= e($erreurId) ?>"><?= e($erreur) ?></p>
        <?php endif; ?>
    </div>
    <?php
}

function afficher_nav(string $active): void
{
    $items = [
        ['accueil', 'Accueil', 'index.php'],
        ['recherche', 'Recherche', 'recherche.php'],
        ['commandes', 'Commandes', null],
        ['profil', 'Profil', 'profil.php'],
    ];
    echo '<nav class="nav" aria-label="Navigation principale">';
    foreach ($items as [$cle, $libelle, $href]) {
        $contenu = icone($cle, 24) . '<span class="nav__libelle">' . e($libelle) . '</span>';
        if ($href === null) {
            echo '<span class="nav__item nav__item--inactif" aria-disabled="true">' . $contenu . '</span>';
        } else {
            $courant = $active === $cle ? ' aria-current="page"' : '';
            echo '<a class="nav__item" href="' . e($href) . '"' . $courant . '>' . $contenu . '</a>';
        }
    }
    echo '</nav>';
}

function afficher_entete(string $titrePage, string $active = 'profil'): void
{
    $connecte = utilisateur_connecte();
    ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titrePage) ?> – À Table</title>
    <link rel="icon" type="image/png" href="assets/img/logo.png">
    <link rel="apple-touch-icon" href="assets/img/logo.png">
    <link rel="preload" href="assets/fonts/mochiy-pop-p-one-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<a class="evitement" href="#contenu">Aller au contenu</a>
<div class="app">
    <header class="entete">
        <div class="entete__barre">
            <a class="marque" href="index.php" aria-label="À Table, retour à l’accueil">
                <img class="marque__logo" src="assets/img/logo.png" width="50" height="56" alt="">
                <span class="marque__nom" aria-hidden="true">À Table</span>
            </a>
            <?php afficher_nav($active); ?>
            <div class="compte">
                <?php if ($connecte): ?>
                    <p class="compte__salut"><?= icone('profil', 20) ?>Bonjour <?= e(prenom_connecte()) ?></p>
                    <form method="post" action="deconnexion.php">
                        <?= csrf_champ() ?>
                        <button class="bouton bouton--petit" type="submit"><?= icone('deconnexion', 20) ?>Se déconnecter</button>
                    </form>
                <?php else: ?>
                    <a class="bouton bouton--petit" href="connexion.php"><?= icone('connexion', 20) ?>Se connecter</a>
                    <a class="bouton bouton--petit bouton--primaire" href="inscription.php">S’inscrire</a>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($connecte): ?>
            <p class="entete__salut">Bonjour <?= e(prenom_connecte()) ?></p>
        <?php endif; ?>
    </header>
    <?php
}

function afficher_debut_page(string $h1): void
{
    ?>
    <main id="contenu" class="scene">
        <div class="intro">
            <h1 class="page-titre"><?= e($h1) ?></h1>
            <p class="intro__texte"><?= e(SLOGAN) ?></p>
            <div class="intro__deco" aria-hidden="true">
                <span class="pastille">Click &amp; Collect</span>
                <svg class="assiette" viewBox="0 0 240 240" width="240" height="240" focusable="false">
                    <circle cx="128" cy="128" r="104" fill="#1a1a1a"/>
                    <circle cx="120" cy="120" r="104" fill="#fff" stroke="#1a1a1a" stroke-width="4"/>
                    <circle cx="120" cy="120" r="72" fill="#fffef3" stroke="#1a1a1a" stroke-width="3"/>
                    <circle cx="96" cy="106" r="22" fill="#d63a1e" stroke="#1a1a1a" stroke-width="3"/>
                    <circle cx="140" cy="100" r="18" fill="#4ee57c" stroke="#1a1a1a" stroke-width="3"/>
                    <circle cx="124" cy="144" r="20" fill="#fff4b7" stroke="#1a1a1a" stroke-width="3"/>
                </svg>
            </div>
        </div>
        <div class="scene__panneau">
    <?php
}

function afficher_fin_page(): void
{
    ?>
        </div>
    </main>
    <?php
}

function afficher_pied(): void
{
    ?>
</div>
<script src="assets/js/main.js"></script>
<script src="assets/js/filtres.js"></script>
</body>
</html>
    <?php
}

function afficher_carte_compte(string $titreVisiteur, string $texteVisiteur, string $texteConnecte = ''): void
{
    $connecte = utilisateur_connecte();
    ?>
    <section class="carte carte--centre">
        <div class="medaillon" aria-hidden="true"><?= icone('profil', 36) ?></div>
        <div class="carte__textes">
            <h2 class="carte__titre"><?= $connecte ? 'Bonjour ' . e(prenom_connecte()) : e($titreVisiteur) ?></h2>
            <?php $texte = $connecte ? $texteConnecte : $texteVisiteur; if ($texte !== ''): ?>
                <p class="carte__texte"><?= e($texte) ?></p>
            <?php endif; ?>
        </div>
        <?php if ($connecte): ?>
            <form class="carte__actions carte__actions--mobile" method="post" action="deconnexion.php">
                <?= csrf_champ() ?>
                <button class="bouton bouton--bloc" type="submit"><?= icone('deconnexion', 20) ?>Se déconnecter</button>
            </form>
        <?php else: ?>
            <div class="carte__actions">
                <a class="bouton bouton--bloc bouton--primaire" href="connexion.php">Se connecter</a>
                <a class="bouton bouton--bloc" href="inscription.php">Créer un compte</a>
            </div>
        <?php endif; ?>
    </section>
    <?php
}

function afficher_debut_catalogue(string $h1): void
{
    ?>
    <main id="contenu" class="catalogue">
        <h1 class="catalogue__titre"><?= e($h1) ?></h1>
    <?php
}

function afficher_fin_catalogue(): void
{
    ?>
    </main>
    <?php
}

function afficher_note_plat(array $plat): void
{
    if ($plat['nb_notes'] === 0) {
        echo '<p class="carte-plat__note carte-plat__note--vide">Pas encore noté</p>';
        return;
    }
    $note = formater_note($plat['moyenne']);
    $nb   = $plat['nb_notes'] . ' avis';
    echo '<p class="carte-plat__note">'
        . '<span class="sr-seul">Note moyenne : ' . e($note) . ' sur 5, ' . e($nb) . '</span>'
        . '<span aria-hidden="true">★ ' . e($note) . '/5 · ' . e($nb) . '</span></p>';
}

function afficher_commentaires_plat(array $plat): void
{
    $nb = count($plat['commentaires']);
    if ($nb === 0) {
        echo '<p class="avis avis--vide">Aucun commentaire pour le moment</p>';
        return;
    }
    ?>
    <details class="avis">
        <summary class="avis__resume">Commentaires (<?= $nb ?>)</summary>
        <ul class="avis__liste">
            <?php foreach ($plat['commentaires'] as $avis): ?>
                <li class="avis__item">
                    <p class="avis__entete">
                        <strong><?= e($avis['prenom']) ?></strong>
                        <span class="avis__meta">★ <?= (int) $avis['note'] ?>/5 · <?= e(formater_date($avis['date_avis'])) ?></span>
                    </p>
                    <p class="avis__texte"><?= e($avis['commentaire']) ?></p>
                </li>
            <?php endforeach; ?>
        </ul>
    </details>
    <?php
}

function afficher_grille_plats(array $plats): void
{
    ?>
    <div class="grille-plats">
        <?php foreach ($plats as $plat): ?>
            <article class="carte-plat" data-id-plat="<?= (int) $plat['id_plat'] ?>">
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
                    <?php afficher_note_plat($plat); ?>
                    <div class="carte-plat__pied">
                        <span class="carte-plat__prix"><?= e($plat['prix']) ?> €</span>
                        <?php if (!empty($plat['nutriscore'])): ?>
                            <span class="carte-plat__nutri carte-plat__nutri--<?= strtolower(e($plat['nutriscore'])) ?>">
                                Nutri-Score <?= e($plat['nutriscore']) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <?php afficher_commentaires_plat($plat); ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <?php
}

function afficher_resultats(array $plats, array $erreurs = [], bool $actif = false): void
{
    $nb = empty($erreurs) ? count($plats) : 0;
    echo '<div class="resultats__contenu" data-compte="' . e(libelle_nombre_plats($nb)) . '">';

    if (!empty($erreurs)) {
        foreach ($erreurs as $msg) {
            echo '<p class="alerte" role="alert">' . e($msg) . '</p>';
        }
        echo '</div>';
        return;
    }

    if (!$plats) {
        $texte = $actif
            ? 'Aucun plat ne correspond à vos critères de recherche.'
            : 'Aucun plat disponible pour le moment.';
        echo '<p class="carte__texte">' . e($texte) . '</p>';
        echo '</div>';
        return;
    }

    afficher_grille_plats($plats);
    echo '</div>';
}