<?php
declare(strict_types=1);

function e(?string $valeur): string
{
    return htmlspecialchars($valeur ?? '', ENT_QUOTES, 'UTF-8');
}

function rediriger(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function longueur(string $texte): int
{
    return function_exists('mb_strlen') ? mb_strlen($texte, 'UTF-8') : (int) preg_match_all('/./su', $texte);
}

function lire_filtres(array $get): array
{
    $erreurs = [];
    $q = (isset($get['q']) && is_string($get['q'])) ? trim($get['q']) : '';
    $moins5 = !empty($get['moins_de_5']);
    $mieuxNotes = !empty($get['mieux_notes']);

    $nutriAutorises = ['A', 'B', 'C', 'D', 'E'];
    $nutriscore = [];
    if (isset($get['nutriscore'])) {
        $brut = is_array($get['nutriscore']) ? $get['nutriscore'] : [$get['nutriscore']];
        foreach ($brut as $n) {
            if (is_string($n) && in_array($n, $nutriAutorises, true)) {
                $nutriscore[] = $n;
            }
        }
        $nutriscore = array_values(array_unique($nutriscore));
    }

    $catAutorisees = ['Plat chaud', 'Plat froid', 'Salade', 'Sandwich', 'Bowl', 'Dessert'];
    $categories = [];
    if (isset($get['categorie']) && is_array($get['categorie'])) {
        foreach ($get['categorie'] as $c) {
            if (is_string($c) && in_array($c, $catAutorisees, true)) {
                $categories[] = $c;
            }
        }
        $categories = array_values(array_unique($categories));
    }

    $prixMin = null;
    if (isset($get['prix_min']) && is_string($get['prix_min']) && trim($get['prix_min']) !== '') {
        $val = str_replace(',', '.', trim($get['prix_min']));
        if (is_numeric($val) && (float) $val >= 0) {
            $prixMin = (float) $val;
        } else {
            $erreurs['prix_min'] = 'Prix minimum invalide.';
        }
    }

    $prixMax = null;
    if (isset($get['prix_max']) && is_string($get['prix_max']) && trim($get['prix_max']) !== '') {
        $val = str_replace(',', '.', trim($get['prix_max']));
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
        'q'           => $q,
        'moins5'      => $moins5,
        'mieux_notes' => $mieuxNotes,
        'nutriscore'  => $nutriscore,
        'categories'  => $categories,
        'prix_min'    => $prixMin,
        'prix_max'    => $prixMax,
    ], $erreurs];
}

function filtres_actifs(array $f): bool
{
    return $f['q'] !== ''
        || $f['moins5']
        || $f['mieux_notes']
        || !empty($f['nutriscore'])
        || !empty($f['categories'])
        || $f['prix_min'] !== null
        || $f['prix_max'] !== null;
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

function formater_note(float $note): string
{
    return number_format($note, 1, ',', ' ');
}

function formater_date(string $dateSql): string
{
    $date = DateTime::createFromFormat('Y-m-d', $dateSql);
    return $date ? $date->format('d/m/Y') : '';
}