<?php
declare(strict_types=1);

/**
 * Mini-formulaire de commande : validation serveur, mémorisation du récapitulatif et affichage du formulaire.
 * NB : la table COMMANDE exige une borne, un créneau de retrait et un mode de paiement (champs NOT NULL non prévus
 * dans ce formulaire) ; la commande validée est donc conservée en session pour la confirmation, pas en base.
 */

/** Lit un champ texte en refusant tout ce qui n'est pas une chaîne (ex. tableau injecté dans l'URL). */
function champ_texte(array $source, string $cle): string
{
    $valeur = $source[$cle] ?? '';
    return is_string($valeur) ? trim($valeur) : '';
}

/**
 * Valide prénom, nom et contact (e-mail OU téléphone).
 * Retourne [valeurs nettoyées, erreurs par champ].
 */
function valider_commande(array $post): array
{
    $v = [
        'prenom'  => champ_texte($post, 'prenom'),
        'nom'     => champ_texte($post, 'nom'),
        'contact' => champ_texte($post, 'contact'),
    ];
    $err = [];
    $motif = '/^[\p{L}\p{M}][\p{L}\p{M}\s\'’.-]*$/u';

    foreach (['prenom' => ['prénom', LONGUEUR_PRENOM], 'nom' => ['nom', LONGUEUR_NOM]] as $cle => [$libelle, $max]) {
        if ($v[$cle] === '') {
            $err[$cle] = 'Veuillez saisir votre ' . $libelle . '.';
        } elseif (longueur($v[$cle]) > $max) {
            $err[$cle] = 'Votre ' . $libelle . ' ne doit pas dépasser ' . $max . ' caractères.';
        } elseif (!preg_match($motif, $v[$cle])) {
            $err[$cle] = 'Votre ' . $libelle . ' ne doit contenir que des lettres, espaces, tirets ou apostrophes.';
        }
    }

    $c = $v['contact'];
    if ($c === '') {
        $err['contact'] = 'Veuillez saisir votre e-mail ou votre numéro de téléphone.';
    } elseif (str_contains($c, '@')) {
        if (longueur($c) > LONGUEUR_EMAIL) {
            $err['contact'] = 'Votre e-mail ne doit pas dépasser ' . LONGUEUR_EMAIL . ' caractères.';
        } elseif (!filter_var($c, FILTER_VALIDATE_EMAIL)) {
            $err['contact'] = 'Veuillez saisir une adresse e-mail valide (exemple : prenom.nom@univ.fr).';
        }
    } else {
        $chiffres = strlen(preg_replace('/\D/', '', $c));
        if (longueur($c) > LONGUEUR_TELEPHONE || !preg_match('/^\+?[0-9][0-9 .()-]*$/', $c) || $chiffres < 6 || $chiffres > 15) {
            $err['contact'] = 'Veuillez saisir une adresse e-mail ou un numéro de téléphone valide.';
        }
    }

    return [$v, $err];
}

/**
 * Mémorise le récapitulatif de la commande (calculé côté serveur à partir de l'état du panier), puis vide le panier.
 */
function enregistrer_commande(array $valeurs, array $etat): void
{
    $lignes = [];
    foreach ($etat['lignes'] as $l) {
        $lignes[] = ['nom' => $l['nom'], 'quantite' => $l['quantite'], 'sous_total' => $l['sous_total']];
    }
    $_SESSION['commande'] = [
        'validee_le'  => date('d/m/Y \à H:i'),
        'prenom'      => $valeurs['prenom'],
        'nom'         => $valeurs['nom'],
        'contact'     => $valeurs['contact'],
        'lignes'      => $lignes,
        'nb_articles' => $etat['nb_articles'],
        'total'       => $etat['total'],
    ];
    panier_vider();
}

/** Formulaire « Vos informations » (maquette Figma), avec le jeton CSRF et la version du panier affiché. */
function afficher_formulaire_commande(array $valeurs, array $erreurs, ?string $erreurGlobale, int $versionPanier): void
{
    ?>
    <section class="commande" id="commande" aria-labelledby="titre-commande">
        <h2 class="commande__titre" id="titre-commande">Vos informations</h2>
        <?php if ($erreurGlobale !== null): ?>
            <p class="alerte" role="alert"><?= e($erreurGlobale) ?></p>
        <?php endif; ?>
        <form class="formulaire" method="post" action="panier.php#commande" novalidate>
            <?= csrf_champ() ?>
            <input type="hidden" name="action" value="commander">
            <input type="hidden" name="panier_version" id="panier-version" value="<?= $versionPanier ?>">
            <?php
            champ('prenom', 'Prénom', 'text', $valeurs['prenom'], $erreurs['prenom'] ?? null,
                ['placeholder' => 'Votre prénom', 'autocomplete' => 'given-name', 'maxlength' => LONGUEUR_PRENOM]);
            champ('nom', 'Nom', 'text', $valeurs['nom'], $erreurs['nom'] ?? null,
                ['placeholder' => 'Votre nom', 'autocomplete' => 'family-name', 'maxlength' => LONGUEUR_NOM]);
            champ('contact', 'E-mail / téléphone', 'text', $valeurs['contact'], $erreurs['contact'] ?? null,
                ['placeholder' => 'Votre e-mail ou téléphone', 'autocomplete' => 'email', 'maxlength' => LONGUEUR_EMAIL]);
            ?>
            <button class="bouton bouton--bloc bouton--primaire" type="submit">Finaliser la commande</button>
        </form>
    </section>
    <?php
}
