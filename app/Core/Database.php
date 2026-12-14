<?php
namespace App\Core;

use PDO;

/**
 * app/Core/Database.php - Kết nối PDO dùng chung (1 kết nối cho mỗi request)
 */
class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $c   = require __DIR__ . '/../Config/database.php';
            $dsn = "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset={$c['charset']}";
            self::$pdo = new PDO($dsn, $c['user'], $c['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            require_once __DIR__ . '/CatalogSync.php';
            CatalogSync::syncIfNeeded(self::$pdo);
        }
        return self::$pdo;
    }
}
