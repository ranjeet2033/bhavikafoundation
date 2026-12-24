<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
require_permission('employees');

$id = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = db()->prepare('SELECT * FROM employee_attachments WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$att = $stmt->fetch();
if (!$att) {
    http_response_code(404);
    exit('Attachment not found.');
}

$full = BWF_ROOT . '/' . ltrim((string)$att['file_path'], '/\\');
$base = realpath(BWF_ROOT . '/storage/employee_attachments');
$real = realpath($full);
if (!$base || !$real || !str_starts_with($real, $base . DIRECTORY_SEPARATOR) || !is_file($real)) {
    http_response_code(404);
    exit('File missing.');
}

$ext = pathinfo($real, PATHINFO_EXTENSION) ?: 'pdf';
$name = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string)$att['title']) . '.' . $ext;
header('Content-Type: ' . ($att['file_mime'] ?: 'application/octet-stream'));
header('Content-Disposition: attachment; filename="' . $name . '"');
header('Content-Length: ' . filesize($real));
header('X-Content-Type-Options: nosniff');
readfile($real);
exit;
