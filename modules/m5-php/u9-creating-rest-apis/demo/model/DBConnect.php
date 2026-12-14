<?php

// One shared database connection (the Singleton from Unit 8).
class DBConnect
{
    private static ?DBConnect $singleton = null;
    private PDO $dbh;

    private function __construct()
    {
        // Inside the dev container the database is called 'db'. On your own computer it is 127.0.0.1.
        $host = gethostbyname('db') !== 'db' ? 'db' : '127.0.0.1';
        $this->dbh = new PDO("mysql:host=$host;dbname=apidemo;charset=utf8mb4", 'root', 'root', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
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
}
