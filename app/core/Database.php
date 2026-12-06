<?php
/**
 * Capa de acceso a datos: entrega UNA conexión PDO compartida
 * por toda la petición.
 */
class Database
{
    private static ?PDO $pdo = null;

    public static function conexion(): PDO
    {
        if (self::$pdo === null) {
            $db = config('db');

            $dsn = "mysql:host={$db['host']};port={$db['port']};"
                 . "dbname={$db['name']};charset={$db['charset']}";

            self::$pdo = new PDO($dsn, $db['user'], $db['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);

            // Misma zona horaria en PHP y en MySQL (NOW(), CURDATE()...)
            self::$pdo->exec("SET time_zone = '" . date('P') . "'");
        }

        return self::$pdo;
    }
}
