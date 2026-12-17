<?php
declare(strict_types=1);

function utilisateur_connecte(): bool
{
    return isset($_SESSION['utilisateur']['id']);
}

function prenom_connecte(): string
{
    return (string) ($_SESSION['utilisateur']['prenom'] ?? '');
}

/** Ouvre la session de l'utilisateur : nouvel identifiant de session + données minimales. */
function connecter_utilisateur(array $utilisateur): void
{
    session_regenerate_id(true);
    unset($_SESSION['csrf_token']);
    $_SESSION['utilisateur'] = [
        'id'     => (int) $utilisateur['id_utilisateur'],
        'prenom' => (string) $utilisateur['prenom'],
    ];
}

/** Protège une page : redirige vers la connexion si personne n'est connecté. */
function exiger_connexion(): void
{
    if (!utilisateur_connecte()) {
        rediriger('connexion.php');
    }
}

/** Évite d'afficher connexion / inscription à quelqu'un de déjà connecté. */
function rediriger_si_connecte(): void
{
    if (utilisateur_connecte()) {
        rediriger('profil.php');
    }
}

/** Vide $_SESSION, supprime le cookie de session puis détruit la session. */
function deconnecter_utilisateur(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $p['path'],
            'domain'   => $p['domain'],
            'secure'   => $p['secure'],
            'httponly' => $p['httponly'],
            'samesite' => $p['samesite'] ?: 'Lax',
        ]);
    }

    session_destroy();
}
