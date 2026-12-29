<?php
declare(strict_types=1);

/**
 * Formulaire de commande : validation serveur et affichage (prénom, nom, e-mail / téléphone, créneau de retrait).
 * L'enregistrement en base et le suivi sont dans models/commande.php.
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
        'creneau' => champ_texte($post, 'creneau'),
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
        } elseif (!compatible_base($v[$cle])) {
            // Les tables de la base sont en latin1 : un caractère hors de ce jeu ferait échouer l'enregistrement
            $err[$cle] = 'Votre ' . $libelle . ' contient un caractère non pris en charge : utilisez des lettres latines (avec accents).';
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

    if ($v['creneau'] === '') {
        $err['creneau'] = 'Veuillez choisir un créneau de retrait.';
    } elseif (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v['creneau'])) {
        $err['creneau'] = 'Créneau de retrait invalide.';
    }

    return [$v, $err];
}

/** Menu déroulant « Heure de retrait » : les créneaux complets sont affichés mais non sélectionnables. */
function afficher_champ_creneau(array $creneaux, string $valeur, ?string $erreur): void
{
    $libres = count(array_filter($creneaux, static fn(array $c): bool => $c['libre']));
    ?>
    <div class="champ" id="champ-creneau">
        <label class="champ__label" for="creneau">Heure de retrait</label>
        <div class="saisie saisie--select<?= $erreur ? ' saisie--erreur' : '' ?>">
            <select class="saisie__input" id="creneau" name="creneau" required aria-required="true"
                    aria-describedby="creneau-info<?= $erreur ? ' creneau-erreur' : '' ?>"
                    <?= $erreur ? 'aria-invalid="true"' : '' ?>>
                <option value="">Choisir un créneau</option>
                <?php foreach ($creneaux as $c): ?>
                    <option value="<?= e($c['valeur']) ?>" <?= $c['libre'] ? '' : 'disabled' ?>
                            <?= $c['valeur'] === $valeur && $c['libre'] ? 'selected' : '' ?>>
                        <?= e($c['libelle']) ?><?= $c['libre'] ? '' : ' — complet' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <p class="champ__aide" id="creneau-info" role="status" aria-live="polite">
            <?php if (!$creneaux): ?>
                Aucun créneau de retrait n’est disponible pour le moment.
            <?php elseif ($libres === 0): ?>
                Tous les créneaux sont complets pour ce panier.
            <?php else: ?>
                Créneaux de <?= (int) CRENEAU_PAS_MINUTES ?> minutes. Un créneau complet ne peut pas être choisi.
            <?php endif; ?>
        </p>
        <?php if ($erreur): ?>
            <p class="champ__erreur" id="creneau-erreur"><?= e($erreur) ?></p>
        <?php endif; ?>
    </div>
    <?php
}

/** Formulaire « Vos informations » (maquette Figma), avec le jeton CSRF et la version du panier affiché. */
function afficher_formulaire_commande(array $valeurs, array $erreurs, ?string $erreurGlobale, int $versionPanier, array $creneaux): void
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
            afficher_champ_creneau($creneaux, $valeurs['creneau'], $erreurs['creneau'] ?? null);
            ?>
            <button class="bouton bouton--bloc bouton--primaire" type="submit">Finaliser la commande</button>
        </form>
    </section>
    <?php
}

/** Timeline de suivi (maquette « Suivi de commande ») : étapes terminées, en cours, à venir. */
function afficher_timeline(string $statut): void
{
    $etape = etape_du_statut($statut);
    echo '<ol class="timeline" id="timeline" data-etape="' . ($etape ?? -1) . '">';
    $i = 0;
    foreach (ETAPES_SUIVI as $nom => $texte) {
        $etat = $etape === null ? 'a-venir' : ($i < $etape ? 'fait' : ($i === $etape ? 'actif' : 'a-venir'));
        $libelleEtat = ['fait' => 'étape terminée', 'actif' => 'étape en cours', 'a-venir' => 'étape à venir'][$etat];
        ?>
        <li class="timeline__etape timeline__etape--<?= $etat ?>" data-statut="<?= e($nom) ?>" <?= $etat === 'actif' ? 'aria-current="step"' : '' ?>>
            <span class="timeline__pastille" aria-hidden="true"><?= $etat === 'fait' ? icone('valide', 20) : $i + 1 ?></span>
            <div class="timeline__contenu">
                <p class="timeline__titre"><?= e($nom) ?> <span class="sr-seul" data-etat-texte>(<?= e($libelleEtat) ?>)</span></p>
                <p class="timeline__texte"><?= e($texte) ?></p>
            </div>
        </li>
        <?php
        $i++;
    }
    echo '</ol>';
}

/** Bloc du code PIN (à saisir sur le clavier de la borne). */
function afficher_pin(string $pin): void
{
    ?>
    <div class="pin">
        <p class="pin__titre" id="pin-titre">Votre code PIN</p>
        <p class="pin__code" aria-labelledby="pin-titre">
            <?php foreach (str_split($pin) as $chiffre): ?><span class="pin__chiffre" aria-hidden="true"><?= e($chiffre) ?></span><?php endforeach; ?>
            <span class="sr-seul"><?= e(implode(' ', str_split($pin))) ?></span>
        </p>
        <p class="pin__aide">Saisissez ce code sur le clavier de la borne pour la déverrouiller. Conservez-le jusqu’au retrait.</p>
    </div>
    <?php
}

