<?php

function get_db_connection(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        // Fallbacks below are for running under XAMPP/plain Apache without docker-compose,
        // matching XAMPP's default MySQL (root, no password). Docker always overrides these
        // explicitly via docker-compose.yml's `environment:` block, so it's unaffected.
        $host = getenv('DB_HOST') ?: 'localhost';
        $port = getenv('DB_PORT') ?: '3306';
        $database = getenv('DB_DATABASE') ?: 'nutriclass';
        $username = getenv('DB_USERNAME') ?: 'root';
        $password = getenv('DB_PASSWORD') ?: '';

        $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";

        $pdo = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }

    return $pdo;
}
