<?php
declare(strict_types=1);

// Block direct browser access
if (PHP_SAPI !== 'cli' && realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

/**
 * Example Database Configuration File.
 * Copy this file to db-config.php and enter your server database credentials.
 * db-config.php is ignored by Git so live credentials are never overwritten on push/pull.
 */
return [
    'host' => $_ENV['DB_HOST'] ?? '127.0.0.1',
    'port' => $_ENV['DB_PORT'] ?? '3306',
    'name' => $_ENV['DB_NAME'] ?? 'bhavika_foundation',
    'user' => $_ENV['DB_USER'] ?? 'root',
    'pass' => $_ENV['DB_PASS'] ?? '',
];
