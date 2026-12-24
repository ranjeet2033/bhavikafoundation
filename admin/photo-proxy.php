<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
require_permission('employees');

$empId = isset($_GET['emp']) && ctype_digit((string)$_GET['emp']) ? (int)$_GET['emp'] : 0;
$path = '';
if ($empId > 0) {
    $stmt = db()->prepare('SELECT photo_path FROM employees WHERE id = ? LIMIT 1');
    $stmt->execute([$empId]);
    $path = (string)($stmt->fetchColumn() ?: '');
}

$fallback = BWF_ROOT . '/images/logo.jpg';
$fullPath = $path !== '' ? realpath(BWF_ROOT . '/' . ltrim($path, '/\\')) : false;
$allowedRoots = [
    realpath(BWF_ROOT . '/storage/staff_photos'),
    realpath(BWF_ROOT . '/images'),
];

$valid = false;
if ($fullPath !== false && is_file($fullPath)) {
    foreach ($allowedRoots as $root) {
        if ($root !== false && str_starts_with($fullPath, $root . DIRECTORY_SEPARATOR)) {
            $valid = true;
            break;
        }
    }
}

$serve = $valid ? $fullPath : $fallback;
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($serve) ?: 'image/jpeg';
if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
    $mime = 'image/jpeg';
}
header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=300');
readfile($serve);
exit;
