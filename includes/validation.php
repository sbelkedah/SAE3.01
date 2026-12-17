<?php
declare(strict_types=1);

/**
 * Les tables sont en latin1 (cp1252) : un caractère hors de ce jeu (alphabet cyrillique, emoji, « Ł »…)
 * ferait échouer l'INSERT. On le détecte avant pour afficher une erreur claire sous le champ.
 */
function compatible_base(string $texte): bool
{
    return !function_exists('iconv') || @iconv('UTF-8', 'CP1252', $texte) !== false;
}

/**
 * Valide les données d'inscription.
 * Retourne [valeurs nettoyées (sans mots de passe), erreurs par champ].
 */
function valider_inscription(array $post): array
{
    $v = [
        'nom'       => trim((string) ($post['nom'] ?? '')),
        'prenom'    => trim((string) ($post['prenom'] ?? '')),
        'email'     => trim((string) ($post['email'] ?? '')),
        'telephone' => trim((string) ($post['telephone'] ?? '')),
    ];
    $mdp  = (string) ($post['mot_de_passe'] ?? '');
    $conf = (string) ($post['confirmation'] ?? '');
    $err  = [];

    if ($v['nom'] === '') {
        $err['nom'] = 'Veuillez saisir votre nom.';
    } elseif (longueur($v['nom']) > LONGUEUR_NOM) {
        $err['nom'] = 'Votre nom ne doit pas dépasser ' . LONGUEUR_NOM . ' caractères.';
    } elseif (!compatible_base($v['nom'])) {
        $err['nom'] = 'Votre nom contient un caractère non pris en charge : utilisez des lettres latines (avec accents).';
    }

    if ($v['prenom'] === '') {
        $err['prenom'] = 'Veuillez saisir votre prénom.';
    } elseif (longueur($v['prenom']) > LONGUEUR_PRENOM) {
        $err['prenom'] = 'Votre prénom ne doit pas dépasser ' . LONGUEUR_PRENOM . ' caractères.';
    } elseif (!compatible_base($v['prenom'])) {
        $err['prenom'] = 'Votre prénom contient un caractère non pris en charge : utilisez des lettres latines (avec accents).';
    }

    if ($v['email'] === '') {
        $err['email'] = 'Veuillez saisir votre adresse e-mail.';
    } elseif (longueur($v['email']) > LONGUEUR_EMAIL) {
        $err['email'] = 'Votre adresse e-mail ne doit pas dépasser ' . LONGUEUR_EMAIL . ' caractères.';
    } elseif (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
        $err['email'] = 'Veuillez saisir une adresse e-mail valide (exemple : prenom.nom@univ.fr).';
    }

    if ($v['telephone'] !== '') {
        if (longueur($v['telephone']) > LONGUEUR_TELEPHONE) {
            $err['telephone'] = 'Votre numéro ne doit pas dépasser ' . LONGUEUR_TELEPHONE . ' caractères.';
        } elseif (!preg_match('/^\+?[0-9][0-9 .()-]{5,}$/', $v['telephone'])) {
            $err['telephone'] = 'Veuillez saisir un numéro de téléphone valide.';
        }
    }

    if ($mdp === '') {
        $err['mot_de_passe'] = 'Veuillez saisir un mot de passe.';
    } elseif (longueur($mdp) < MDP_MIN) {
        $err['mot_de_passe'] = 'Le mot de passe doit contenir au moins ' . MDP_MIN . ' caractères.';
    } elseif (strlen($mdp) > MDP_MAX) {
        $err['mot_de_passe'] = 'Le mot de passe est trop long (' . MDP_MAX . ' octets maximum).';
    }

    if ($conf === '') {
        $err['confirmation'] = 'Veuillez confirmer votre mot de passe.';
    } elseif (!isset($err['mot_de_passe']) && $mdp !== $conf) {
        $err['confirmation'] = 'Les deux mots de passe ne sont pas identiques.';
    }

    return [$v, $err, $mdp];
}
