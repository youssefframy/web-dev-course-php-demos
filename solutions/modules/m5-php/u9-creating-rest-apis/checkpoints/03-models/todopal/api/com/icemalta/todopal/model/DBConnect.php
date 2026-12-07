<?php
namespace com\icemalta\todopal\model;

use PDO;
use RuntimeException;

class DBConnect
{
    private static ?DBConnect $singleton = null;
    private PDO $dbh;

    private function __construct()
    {
        // The credentials live in api/.env, which is never committed.
        // __DIR__ is .../com/icemalta/todopal/model, so four levels up is the api folder.
        $env = @parse_ini_file(dirname(__DIR__, 4) . '/.env');
        if ($env === false) {
            throw new RuntimeException('Missing api/.env file. Copy api/.env.example to api/.env and fill it in.');
        }

        // rowCount() should report the rows an UPDATE matched, not only the rows whose values changed.
        // PHP 8.4 added Pdo\Mysql::ATTR_FOUND_ROWS and 8.5 deprecated the old name, so use whichever exists.
        $foundRows = defined('Pdo\Mysql::ATTR_FOUND_ROWS') ? constant('Pdo\Mysql::ATTR_FOUND_ROWS') : PDO::MYSQL_ATTR_FOUND_ROWS;

        $this->dbh = new PDO(
            "mysql:host={$env['DB_HOST']};dbname={$env['DB_NAME']};charset=utf8mb4",
            $env['DB_USER'],
            $env['DB_PASS'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_PERSISTENT => true,
                $foundRows => true,
            ]
        );
    }

    public static function getInstance(): DBConnect
    {
        self::$singleton = self::$singleton ?? new DBConnect();
        return self::$singleton;
    }

    public function getConnection(): PDO
    {
        return $this->dbh;
    }

    // A PDO connection cannot be serialized, so there is nothing to keep.
    public function __serialize(): array
    {
        return [];
    }

    public function __unserialize(array $data): void
    {
    }
}
