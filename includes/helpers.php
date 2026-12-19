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

/** Lit et valide les filtres passés dans l'URL (GET) pour recherche.php. */
function lire_filtres(array $get): array
{
    $erreurs = [];
    $moins5 = !empty($get['moins_de_5']);
    $nutriscore = (($get['nutriscore'] ?? '') === 'A') ? 'A' : '';

    $prixMin = null;
    if (isset($get['prix_min']) && trim((string) $get['prix_min']) !== '') {
        $val = str_replace(',', '.', trim((string) $get['prix_min']));
        if (is_numeric($val) && (float) $val >= 0) {
            $prixMin = (float) $val;
        } else {
            $erreurs['prix_min'] = 'Prix minimum invalide.';
        }
    }

    $prixMax = null;
    if (isset($get['prix_max']) && trim((string) $get['prix_max']) !== '') {
        $val = str_replace(',', '.', trim((string) $get['prix_max']));
        if (is_numeric($val) && (float) $val >= 0) {
            $prixMax = (float) $val;
        } else {
            $erreurs['prix_max'] = 'Prix maximum invalide.';
        }
    }

    if ($prixMin !== null && $prixMax !== null && $prixMin > $prixMax) {
        $erreurs['prix_min'] = 'Le prix minimum doit être inférieur ou égal au prix maximum.';
    }

    return [[
        'moins5'     => $moins5,
        'nutriscore' => $nutriscore,
        'prix_min'   => $prixMin,
        'prix_max'   => $prixMax,
    ], $erreurs];
}

function filtres_actifs(array $f): bool
{
    return $f['moins5'] || $f['nutriscore'] !== '' || $f['prix_min'] !== null || $f['prix_max'] !== null;
}

function formater_prix_nombre(float $prix): string
{
    return number_format($prix, 2, ',', ' ');
}

function libelle_nombre_plats(int $nb): string
{
    if ($nb === 0) {
        return 'Aucun plat trouvé';
    }
    return $nb === 1 ? '1 plat trouvé' : $nb . ' plats trouvés';
}