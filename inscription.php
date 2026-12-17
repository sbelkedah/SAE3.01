<?php
require __DIR__ . '/includes/bootstrap.php';
rediriger_si_connecte();

$valeurs = ['nom' => '', 'prenom' => '', 'email' => '', 'telephone' => ''];
$erreurs = [];
$global  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valide()) {
        $global = 'Votre session a expiré. Veuillez réessayer.';
    } else {
        [$valeurs, $erreurs, $mdp] = valider_inscription($_POST);

        if (!$erreurs) {
            try {
                if (email_existe($valeurs['email'])) {
                    $erreurs['email'] = 'Cette adresse e-mail est déjà utilisée. Connectez-vous ou utilisez une autre adresse.';
                } else {
                    $id = creer_utilisateur(
                        $valeurs['nom'],
                        $valeurs['prenom'],
                        $valeurs['email'],
                        $valeurs['telephone'] !== '' ? $valeurs['telephone'] : null,
                        password_hash($mdp, PASSWORD_DEFAULT)
                    );
                    connecter_utilisateur(['id_utilisateur' => $id, 'prenom' => $valeurs['prenom']]);
                    $_SESSION['inscription_reussie'] = true;
                    rediriger('inscription_reussie.php');
                }
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') { // doublon d'e-mail (requêtes simultanées)
                    $erreurs['email'] = 'Cette adresse e-mail est déjà utilisée. Connectez-vous ou utilisez une autre adresse.';
                } else {
                    error_log('Inscription : erreur SQL ' . $e->getCode());
                    $global = 'Une erreur est survenue. Veuillez réessayer plus tard.';
                }
            } catch (RuntimeException $e) {
                $global = 'Le service est momentanément indisponible. Veuillez réessayer plus tard.';
            }
        }
    }
}

afficher_entete('Inscription', 'profil');
afficher_debut_page('Inscription');
?>
            <a class="retour" href="profil.php"><?= icone('retour', 20) ?>Retour au profil</a>
            <section class="carte">
                <h2 class="carte__titre">Votre compte étudiant</h2>
                <?php if ($global !== ''): ?><p class="alerte" role="alert"><?= e($global) ?></p><?php endif; ?>
                <form class="formulaire formulaire--grille" method="post" action="inscription.php" novalidate>
                    <?= csrf_champ() ?>
                    <?php
                    champ('prenom', 'Prénom', 'text', $valeurs['prenom'], $erreurs['prenom'] ?? null,
                        ['placeholder' => 'Votre prénom', 'autocomplete' => 'given-name', 'maxlength' => LONGUEUR_PRENOM, 'demi' => true]);
                    champ('nom', 'Nom', 'text', $valeurs['nom'], $erreurs['nom'] ?? null,
                        ['placeholder' => 'Votre nom', 'autocomplete' => 'family-name', 'maxlength' => LONGUEUR_NOM, 'demi' => true]);
                    champ('email', 'E-mail étudiant (@univ-...)', 'email', $valeurs['email'], $erreurs['email'] ?? null,
                        ['placeholder' => 'Votre adresse e-mail universitaire', 'autocomplete' => 'email', 'maxlength' => LONGUEUR_EMAIL]);
                    champ('telephone', 'Téléphone (facultatif)', 'tel', $valeurs['telephone'], $erreurs['telephone'] ?? null,
                        ['placeholder' => 'Votre numéro de téléphone', 'autocomplete' => 'tel', 'maxlength' => LONGUEUR_TELEPHONE, 'inputmode' => 'tel', 'facultatif' => true]);
                    champ('mot_de_passe', 'Mot de passe', 'password', '', $erreurs['mot_de_passe'] ?? null,
                        ['placeholder' => 'Créer un mot de passe', 'autocomplete' => 'new-password', 'cadenas' => true]);
                    champ('confirmation', 'Confirmer le mot de passe', 'password', '', $erreurs['confirmation'] ?? null,
                        ['placeholder' => 'Confirmer votre mot de passe', 'autocomplete' => 'new-password', 'cadenas' => true]);
                    ?>
                    <button class="bouton bouton--bloc bouton--primaire" type="submit">Valider mon inscription</button>
                </form>
                <p class="carte__pied">Déjà un compte ? <a class="lien" href="connexion.php">Se connecter</a></p>
            </section>
<?php
afficher_fin_page();
afficher_pied();
