<?php
declare(strict_types=1);

/** Écran de confirmation : rappelle l'utilisateur concerné pour garder le contexte. */
function afficher_confirmation(string $titrePage, string $titreH1, string $titreCarte, string $texteCarte, string $libelle, string $lien): void
{
    afficher_entete($titrePage, 'profil');
    afficher_debut_page($titreH1);
    ?>
        <section class="carte carte--centre">
            <div class="medaillon medaillon--valide" aria-hidden="true"><?= icone('valide', 40) ?></div>
            <div class="carte__textes">
                <h2 class="carte__titre"><?= e($titreCarte) ?></h2>
                <p class="carte__texte"><?= e($texteCarte) ?></p>
            </div>
            <?php if (utilisateur_connecte()): ?>
                <p class="badge"><?= icone('profil', 20) ?>Connecté en tant que <?= e(prenom_connecte()) ?></p>
            <?php endif; ?>
            <a class="bouton bouton--bloc bouton--primaire" href="<?= e($lien) ?>"><?= e($libelle) ?></a>
        </section>
    <?php
    afficher_fin_page();
    afficher_pied();
}
