<?php
declare(strict_types=1);

/** Échappement systématique pour tout affichage (anti-XSS). */
function e(?string $valeur): string
{
    return htmlspecialchars($valeur ?? '', ENT_QUOTES, 'UTF-8');
}

function rediriger(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/** Longueur en caractères (UTF-8), sans dépendre de l'extension mbstring. */
function longueur(string $texte): int
{
    return function_exists('mb_strlen') ? mb_strlen($texte, 'UTF-8') : (int) preg_match_all('/./su', $texte);
}
