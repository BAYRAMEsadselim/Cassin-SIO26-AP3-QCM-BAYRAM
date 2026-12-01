<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Connexion PDO unique (singleton) à la base de données.
 * Utilisation dans un modèle : $pdo = Database::pdo();
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $db  = require __DIR__ . '/../../config/database.php';
            $dsn = "mysql:host={$db['host']};dbname={$db['name']};charset={$db['charset']}";
            self::$pdo = new PDO($dsn, $db['user'], $db['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return self::$pdo;
    }

    /** Remplace la connexion (utile pour les tests avec une base de test). */
    public static function setPdo(?PDO $pdo): void
    {
        self::$pdo = $pdo;
    }
}
