<?php
require __DIR__ . '/includes/bootstrap.php';
rediriger_si_connecte();

$email   = '';
$erreurs = [];
$global  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $mdp   = (string) ($_POST['mot_de_passe'] ?? '');

    if (!csrf_valide()) {
        $global = 'Votre session a expiré. Veuillez réessayer.';
    } else {
        if ($email === '') {
            $erreurs['email'] = 'Veuillez saisir votre adresse e-mail.';
        } elseif (longueur($email) > LONGUEUR_EMAIL || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreurs['email'] = 'Veuillez saisir une adresse e-mail valide.';
        }
        if ($mdp === '') {
            $erreurs['mot_de_passe'] = 'Veuillez saisir votre mot de passe.';
        }

        if (!$erreurs) {
            try {
                $utilisateur = utilisateur_par_email($email);
                // Vérification factice si l'e-mail est inconnu : durée de traitement comparable.
                $hash = $utilisateur['mot_de_passe'] ?? password_hash('inconnu', PASSWORD_DEFAULT);

                if (password_verify($mdp, $hash) && $utilisateur !== null) {
                    connecter_utilisateur($utilisateur);
                    rediriger('connexion_reussie.php');
                }

                sleep(DELAI_ECHEC_CONNEXION); // anti brute-force basique
                $erreurs['mot_de_passe'] = 'Adresse e-mail ou mot de passe incorrect.';
            } catch (PDOException | RuntimeException $e) {
                if ($e instanceof PDOException) {
                    error_log('Connexion : erreur SQL ' . $e->getCode());
                }
                $global = 'Le service est momentanément indisponible. Veuillez réessayer plus tard.';
            }
        }
    }
}

afficher_entete('Connexion', 'profil');
afficher_debut_page('Connexion');
?>
            <a class="retour" href="profil.php"><?= icone('retour', 20) ?>Retour au profil</a>
            <section class="carte">
                <div class="carte__textes">
                    <h2 class="carte__titre">Retrouvez votre compte</h2>
                    <p class="carte__texte">Connectez-vous pour retrouver vos commandes.</p>
                </div>
                <?php if ($global !== ''): ?><p class="alerte" role="alert"><?= e($global) ?></p><?php endif; ?>
                <form class="formulaire" method="post" action="connexion.php" novalidate>
                    <?= csrf_champ() ?>
                    <?php
                    champ('email', 'E-mail étudiant (@univ-...)', 'email', $email, $erreurs['email'] ?? null,
                        ['placeholder' => 'Votre adresse e-mail universitaire', 'autocomplete' => 'email', 'maxlength' => LONGUEUR_EMAIL]);
                    champ('mot_de_passe', 'Mot de passe', 'password', '', $erreurs['mot_de_passe'] ?? null,
                        ['placeholder' => 'Votre mot de passe', 'autocomplete' => 'current-password', 'cadenas' => true]);
                    ?>
                    <button class="bouton bouton--bloc bouton--primaire" type="submit">Connexion</button>
                </form>
                <p class="carte__pied">Pas encore de compte ? <a class="lien" href="inscription.php">S’inscrire</a></p>
            </section>
<?php
afficher_fin_page();
afficher_pied();
