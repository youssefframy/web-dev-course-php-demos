<?php
namespace com\icemalta\jobapp\api\model;

use PDO;
use RuntimeException;

class DBConnect
{
    private static ?DBConnect $singleton = null;
    private PDO $dbh;

    private function __construct()
    {
        // The credentials live in api/.env, which is never committed. This file is in api/model, so the
        // api folder is one level up.
        $env = @parse_ini_file(dirname(__DIR__) . '/.env');
        if ($env === false) {
            throw new RuntimeException('Missing api/.env file. Copy api/.env.example to api/.env and fill it in.');
        }

        $this->dbh = new PDO(
            "mysql:host={$env['DB_HOST']};dbname={$env['DB_NAME']};charset=utf8mb4",
            $env['DB_USER'],
            $env['DB_PASS'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_PERSISTENT => true,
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
