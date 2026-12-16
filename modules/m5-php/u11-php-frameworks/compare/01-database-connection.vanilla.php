<?php
// Plain PHP: write the connection yourself, with credentials in the code.
$host = getenv('DB_HOST') ?: '127.0.0.1';
$pdo = new PDO("mysql:host=$host;dbname=productDB;charset=utf8mb4", 'root', 'root', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
