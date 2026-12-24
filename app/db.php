<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dbCfgFile = BWF_ROOT . '/db-config.php';
    $dbCfg = is_file($dbCfgFile) ? (array)require $dbCfgFile : [];

    $host = (string)($dbCfg['host'] ?? $_ENV['DB_HOST'] ?? '127.0.0.1');
    $port = (string)($dbCfg['port'] ?? $_ENV['DB_PORT'] ?? '3306');
    $name = (string)($dbCfg['name'] ?? $_ENV['DB_NAME'] ?? 'bhavika_foundation');
    $user = (string)($dbCfg['user'] ?? $_ENV['DB_USER'] ?? 'root');
    $pass = (string)($dbCfg['pass'] ?? $_ENV['DB_PASS'] ?? '');

    $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    $pdo = new PDO($dsn, $user, $pass, $options);
    return $pdo;
}
