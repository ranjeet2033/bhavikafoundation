<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

$id = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    http_response_code(404);
    exit('Document not found.');
}

$stmt = db()->prepare(
    'SELECT d.*, COALESCE(c.allow_public, 1) AS allow_public
     FROM company_documents d
     LEFT JOIN document_categories c ON c.id = d.category_id
     WHERE d.id = ? LIMIT 1'
);
$stmt->execute([$id]);
$doc = $stmt->fetch();

if (!$doc) {
    http_response_code(404);
    exit('Document not found.');
}

$isExpired = !empty($doc['expiry_date']) && strtotime($doc['expiry_date']) < strtotime('today');
$isPubliclyDownloadable = $doc['visibility'] === 'public'
    && (int)$doc['is_approved'] === 1
    && $doc['status'] === 'active'
    && !$isExpired
    && (int)$doc['allow_public'] === 1;

if (!$isPubliclyDownloadable) {
    $admin = current_admin();
    if (!$admin || !has_permission('company_documents', $admin)) {
        http_response_code(403);
        exit('Access denied. This document is restricted or inactive.');
    }
}

$fullPath = BWF_ROOT . '/' . ltrim((string)$doc['file_path'], '/\\');
$realBase = realpath(BWF_ROOT . '/storage/documents');
$realTarget = realpath($fullPath);

if (!$realBase || !$realTarget || !str_starts_with($realTarget, $realBase . DIRECTORY_SEPARATOR) || !is_file($realTarget)) {
    http_response_code(404);
    exit('Document file missing on server.');
}

$safeFilename = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string)$doc['title']) . '.pdf';
$disposition = isset($_GET['dl']) ? 'attachment' : 'inline';

header('Content-Type: application/pdf');
header('Content-Disposition: ' . $disposition . '; filename="' . $safeFilename . '"');
header('Content-Length: ' . filesize($realTarget));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');
readfile($realTarget);
exit;
