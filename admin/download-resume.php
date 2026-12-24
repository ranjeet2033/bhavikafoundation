<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
require_permission('career_applications');

$id = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = db()->prepare('SELECT full_name, resume_path FROM job_applications WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row || empty($row['resume_path'])) {
    http_response_code(404);
    exit('Resume not found.');
}

$full = BWF_ROOT . '/' . ltrim((string)$row['resume_path'], '/\\');
$base = realpath(BWF_ROOT . '/storage');
$real = realpath($full);
if (!$base || !$real || !str_starts_with($real, $base . DIRECTORY_SEPARATOR) || !is_file($real)) {
    http_response_code(404);
    exit('File missing.');
}
$ext = strtolower(pathinfo($real, PATHINFO_EXTENSION) ?: 'pdf');
$name = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string)$row['full_name']) . '_Resume.' . $ext;
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $name . '"');
header('Content-Length: ' . filesize($real));
header('X-Content-Type-Options: nosniff');
readfile($real);
exit;
