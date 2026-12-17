<?php
declare(strict_types=1);

/**
 * Retourne l'unique instance PDO partagée par toute l'application.
 * Les identifiants ne sont jamais affichés : l'erreur détaillée reste dans les logs serveur.
 */
function pdo(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        error_log('Connexion à la base impossible (code ' . $e->getCode() . ').');
        throw new RuntimeException('Base de données indisponible.');
    }

    return $pdo;
}
