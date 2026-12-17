<?php
declare(strict_types=1);

require_once __DIR__ . '/icones.php';

const SLOGAN = 'La rapidité et le Click & Collect pour les étudiants de l’IUT.';

/** Affiche un champ de formulaire : <label> lié, erreur associée via aria-describedby. */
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

/** Navigation principale : barre basse sur mobile/tablette, barre d'en-tête sur ordinateur. */
function afficher_nav(string $active): void
{
    $items = [
        ['accueil', 'Accueil', 'index.php'],
        ['recherche', 'Recherche', null],   // sprints suivants
        ['commandes', 'Commandes', null],   // sprints suivants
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

/** En-tête commun : logo cliquable, navigation, espace compte (US4) et prénom en session. */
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

/** Ouvre le <main> : titre de page (h1), slogan et décor, puis la zone du panneau. */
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
</body>
</html>
    <?php
}

/**
 * Carte « compte » (accueil et profil) : invitation à se connecter, ou prénom + déconnexion.
 */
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
