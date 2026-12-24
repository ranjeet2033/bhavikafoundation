<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
require_permission('directors');

$dirId = isset($_GET['director_id']) && ctype_digit((string)$_GET['director_id']) ? (int)$_GET['director_id'] : 0;
if ($dirId <= 0) {
    http_response_code(404);
    exit;
}

$stmt = db()->prepare('SELECT photo_path FROM directors WHERE id = ? LIMIT 1');
$stmt->execute([$dirId]);
$rel = (string)($stmt->fetchColumn() ?: '');

$fallback = BWF_ROOT . '/images/logo.jpg';
$fullPath = $rel !== '' ? realpath(BWF_ROOT . '/' . ltrim($rel, '/\\')) : false;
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

$servePath = $valid ? $fullPath : $fallback;
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = (string)$finfo->file($servePath);
if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
    $mime = 'image/jpeg';
}

header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=300');
readfile($servePath);
