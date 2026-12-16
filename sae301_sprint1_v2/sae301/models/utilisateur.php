<?php
declare(strict_types=1);

/** Requêtes SQL de la table UTILISATEUR (toutes préparées). */

function utilisateur_par_email(string $email): ?array
{
    $stmt = pdo()->prepare(
        'SELECT id_utilisateur, prenom, mot_de_passe FROM UTILISATEUR WHERE email = :email LIMIT 1'
    );
    $stmt->execute([':email' => $email]);
    $ligne = $stmt->fetch();
    return $ligne === false ? null : $ligne;
}

function email_existe(string $email): bool
{
    $stmt = pdo()->prepare('SELECT 1 FROM UTILISATEUR WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    return $stmt->fetchColumn() !== false;
}

/** Insère un utilisateur (mot de passe déjà hashé) et retourne son identifiant. */
function creer_utilisateur(string $nom, string $prenom, string $email, ?string $telephone, string $hash): int
{
    $stmt = pdo()->prepare(
        'INSERT INTO UTILISATEUR (nom, prenom, email, telephone, date_inscription, mot_de_passe)
         VALUES (:nom, :prenom, :email, :telephone, :date_inscription, :mot_de_passe)'
    );
    $stmt->execute([
        ':nom'              => $nom,
        ':prenom'           => $prenom,
        ':email'            => $email,
        ':telephone'        => $telephone,
        ':date_inscription' => date('Y-m-d'),
        ':mot_de_passe'     => $hash,
    ]);
    return (int) pdo()->lastInsertId();
}
