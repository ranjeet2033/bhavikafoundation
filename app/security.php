<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $submitted = null): bool
{
    $token = $submitted ?? ($_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    if (!is_string($token) || $token === '' || empty($_SESSION['_csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['_csrf_token'], $token);
}

function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function clean_str(?string $value, int $maxLen = 500): string
{
    $v = trim((string)$value);
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '';
    if (mb_strlen($v, 'UTF-8') > $maxLen) {
        $v = mb_substr($v, 0, $maxLen, 'UTF-8');
    }
    return $v;
}

function valid_email(string $email): bool
{
    return (bool)filter_var($email, FILTER_VALIDATE_EMAIL);
}

function valid_phone(string $phone): bool
{
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    return strlen($digits) >= 10 && strlen($digits) <= 15;
}

function valid_pan(string $pan): bool
{
    return (bool)preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/', strtoupper($pan));
}

function mask_pan(?string $pan): ?string
{
    $pan = strtoupper(trim((string)$pan));
    if ($pan === '' || !valid_pan($pan)) {
        return null;
    }
    return substr($pan, 0, 2) . 'XXXXX' . substr($pan, -3);
}

function is_safe_upload_filename(string $origName): bool
{
    $lower = strtolower(basename($origName));
    if ($lower === '' || str_contains($lower, "\0")) {
        return false;
    }
    return !preg_match('/\.(php\d*|phtml|phar|exe|bat|cmd|sh|bash|js|jsp|asp|aspx|cgi|pl|py|rb|dll|so|msi|vbs|hta|html|htm|svg)\b/i', $lower);
}

/**
 * Secure file upload helper storing files outside direct web execution.
 *
 * @param array<string,mixed> $file
 * @param array<string,string> $allowedMimeToExt
 */
function upload_file_secure(array $file, string $targetSubdir, array $allowedMimeToExt, int $maxBytes = 5242880): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'File upload failed or no file selected.'];
    }
    if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxBytes) {
        return ['ok' => false, 'error' => 'File size exceeds allowed limit.'];
    }
    $tmpPath = (string)($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return ['ok' => false, 'error' => 'Invalid upload source.'];
    }
    $origName = basename((string)($file['name'] ?? 'file'));
    if (!is_safe_upload_filename($origName)) {
        return ['ok' => false, 'error' => 'Unsafe or executable filename rejected.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string)$finfo->file($tmpPath);
    if (!isset($allowedMimeToExt[$mime])) {
        return ['ok' => false, 'error' => 'Unsupported file format (' . $mime . ').'];
    }

    if (str_starts_with($mime, 'image/') && @getimagesize($tmpPath) === false) {
        return ['ok' => false, 'error' => 'Uploaded file is not a valid image.'];
    }
    if ($mime === 'application/pdf') {
        $fh = fopen($tmpPath, 'rb');
        $hdr = $fh ? fread($fh, 5) : '';
        if ($fh) {
            fclose($fh);
        }
        if ($hdr !== '%PDF-') {
            return ['ok' => false, 'error' => 'Invalid PDF file signature.'];
        }
    }

    $ext = $allowedMimeToExt[$mime];
    $safeName = bin2hex(random_bytes(16)) . '.' . $ext;
    $destDir = BWF_ROOT . '/storage/' . trim($targetSubdir, '/\\');
    if (!is_dir($destDir)) {
        @mkdir($destDir, 0750, true);
    }

    $destPath = $destDir . '/' . $safeName;
    if (!move_uploaded_file($tmpPath, $destPath)) {
        return ['ok' => false, 'error' => 'Unable to save uploaded file.'];
    }

    return [
        'ok' => true,
        'relative_path' => 'storage/' . trim($targetSubdir, '/\\') . '/' . $safeName,
        'mime' => $mime,
        'size' => (int)$file['size'],
        'sha256' => hash_file('sha256', $destPath) ?: '',
    ];
}

/**
 * Strict public image upload helper storing validated raster images in images/.
 */
function upload_public_image_secure(array $file, string $prefix = 'img_', int $maxBytes = 5242880): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Image upload failed or no file selected.'];
    }
    if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxBytes) {
        return ['ok' => false, 'error' => 'Image file too large (max 5 MB).'];
    }
    $tmpPath = (string)($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return ['ok' => false, 'error' => 'Invalid upload source.'];
    }
    $origName = basename((string)($file['name'] ?? 'image.jpg'));
    if (!is_safe_upload_filename($origName)) {
        return ['ok' => false, 'error' => 'Unsafe or executable filename rejected.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string)$finfo->file($tmpPath);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime]) || @getimagesize($tmpPath) === false) {
        return ['ok' => false, 'error' => 'Invalid image format. Only JPG, PNG, and WEBP are permitted.'];
    }

    $safePrefix = preg_replace('/[^A-Za-z0-9_-]/', '', $prefix) ?: 'img_';
    $fname = $safePrefix . bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
    $destPath = BWF_ROOT . '/images/' . $fname;
    if (!move_uploaded_file($tmpPath, $destPath)) {
        return ['ok' => false, 'error' => 'Unable to save uploaded image.'];
    }

    return [
        'ok' => true,
        'filename' => $fname,
        'relative_path' => 'images/' . $fname,
        'mime' => $mime,
    ];
}

/**
 * Strict PDF-only upload helper blocking disguised executables and double extensions.
 */
function upload_pdf_secure(array $file, string $targetSubdir = 'documents', int $maxBytes = 10485760): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'PDF upload failed or no file selected.'];
    }
    if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxBytes) {
        return ['ok' => false, 'error' => 'PDF file size must be between 1 byte and 10 MB.'];
    }
    $tmpPath = (string)($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return ['ok' => false, 'error' => 'Invalid upload source.'];
    }

    $origName = basename((string)($file['name'] ?? 'document.pdf'));
    $lowerName = strtolower($origName);
    if (!str_ends_with($lowerName, '.pdf')) {
        return ['ok' => false, 'error' => 'Only .pdf files are permitted.'];
    }
    if (preg_match('/\.(php|phtml|phar|exe|bat|cmd|sh|js|jsp|asp|aspx|cgi|pl|py)\b/i', $lowerName)) {
        return ['ok' => false, 'error' => 'Executable or unsafe filename rejected.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string)$finfo->file($tmpPath);
    if ($mime !== 'application/pdf') {
        return ['ok' => false, 'error' => 'Invalid MIME type (' . $mime . '). Only valid PDF files are accepted.'];
    }

    $fh = fopen($tmpPath, 'rb');
    $header = $fh ? fread($fh, 5) : '';
    if ($fh) {
        fclose($fh);
    }
    if ($header !== '%PDF-') {
        return ['ok' => false, 'error' => 'File header is not a valid PDF signature.'];
    }

    $safeName = bin2hex(random_bytes(16)) . '.pdf';
    $destDir = BWF_ROOT . '/storage/' . trim($targetSubdir, '/\\');
    if (!is_dir($destDir)) {
        @mkdir($destDir, 0750, true);
    }

    $destPath = $destDir . '/' . $safeName;
    if (!move_uploaded_file($tmpPath, $destPath)) {
        return ['ok' => false, 'error' => 'Unable to store uploaded PDF.'];
    }

    return [
        'ok' => true,
        'relative_path' => 'storage/' . trim($targetSubdir, '/\\') . '/' . $safeName,
        'original_filename' => clean_str($origName, 255),
        'mime' => $mime,
        'size' => (int)$file['size'],
        'sha256' => hash_file('sha256', $destPath) ?: '',
    ];
}

function is_sensitive_document_text(string $title, string $description): bool
{
    $haystack = strtolower($title . ' ' . $description);
    return (bool)preg_match('/\b(aadhaar|aadhar|kyc|signature|bank account|ifsc|account number|private pan|personal pan)\b/i', $haystack);
}
