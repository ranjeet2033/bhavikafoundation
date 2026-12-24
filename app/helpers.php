<?php
declare(strict_types=1);

function app_url(string $path = ''): string
{
    $base = rtrim((string)($_ENV['APP_URL'] ?? ''), '/');
    if ($base === '' && PHP_SAPI !== 'cli') {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        $scriptDir = preg_replace('#/(admin|api)$#', '', $scriptDir);
        $base = $scheme . '://' . $host . rtrim((string)$scriptDir, '/');
    }
    $cleanPath = ltrim($path, '/');
    return $cleanPath === '' ? $base : $base . '/' . $cleanPath;
}

function get_setting(string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            $rows = db()->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll();
            foreach ($rows as $row) {
                $cache[$row['setting_key']] = (string)$row['setting_value'];
            }
        } catch (Throwable $e) {
            // Fallback gracefully if DB unavailable
        }
    }
    return $cache[$key] ?? $default;
}

function flash_set(string $type, string $message): void
{
    $_SESSION['_flash'] = ['type' => $type, 'message' => $message];
}

function flash_get(): ?array
{
    if (empty($_SESSION['_flash'])) {
        return null;
    }
    $flash = $_SESSION['_flash'];
    unset($_SESSION['_flash']);
    return $flash;
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'item-' . time();
}

function get_verified_stats(): array
{
    $stats = [
        'directors' => 2,
        'projects' => 0,
        'gallery_photos' => 0,
        'news_updates' => 0,
        'public_documents' => 0,
        'focus_pillars' => 6,
    ];
    try {
        $pdo = db();
        $stats['directors'] = (int)$pdo->query("SELECT COUNT(*) FROM directors WHERE status = 'active'")->fetchColumn();
        $stats['projects'] = (int)$pdo->query("SELECT COUNT(*) FROM csr_projects")->fetchColumn();
        $stats['gallery_photos'] = (int)$pdo->query("SELECT COUNT(*) FROM gallery_items WHERE status = 'active'")->fetchColumn();
        $stats['news_updates'] = (int)$pdo->query("SELECT COUNT(*) FROM news_updates WHERE status = 'published'")->fetchColumn();
        $stats['public_documents'] = (int)$pdo->query("SELECT COUNT(*) FROM company_documents WHERE visibility = 'public'")->fetchColumn();
    } catch (Throwable $e) {
        // Keep defaults
    }
    return $stats;
}

function record_employee_history(int $employeeId, string $eventType, string $summary, array $details = []): void
{
    try {
        $uid = isset($_SESSION['admin_user_id']) ? (int)$_SESSION['admin_user_id'] : null;
        db()->prepare(
            'INSERT INTO employee_history (employee_id, event_type, summary, details_json, performed_by)
             VALUES (?, ?, ?, ?, ?)'
        )->execute([
            $employeeId,
            substr($eventType, 0, 60),
            substr($summary, 0, 255),
            !empty($details) ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
            $uid,
        ]);
    } catch (Throwable $e) {
    }
}
