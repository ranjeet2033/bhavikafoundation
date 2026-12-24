<?php
declare(strict_types=1);

function role_permissions_map(): array
{
    return [
        'super_admin' => ['*'],
        'admin' => ['*'],
        'director' => [
            'dashboard',
            'directors',
            'company_documents',
            'reports',
            'verification',
            'inquiries',
            'audit_logs',
            'settings_security',
        ],
        'hr_manager' => [
            'dashboard',
            'employees',
            'hr_management',
            'offer_letters',
            'appointment_letters',
            'experience_certificates',
            'relieving_letters',
            'id_cards',
            'salary_management',
            'career_applications',
            'volunteers',
            'inquiries',
            'verification',
            'settings_security',
        ],
        'document_manager' => [
            'dashboard',
            'company_documents',
            'verification',
            'reports',
            'settings_security',
        ],
        'csr_manager' => [
            'dashboard',
            'csr_projects',
            'csr_partnerships',
            'csr_proposals',
            'inquiries',
            'donors',
            'reports',
            'settings_security',
        ],
        'finance_manager' => [
            'dashboard',
            'donors',
            'donations',
            'salary_management',
            'reports',
            'verification',
            'settings_security',
        ],
        'finance' => [
            'dashboard',
            'donors',
            'donations',
            'reports',
            'verification',
            'settings_security',
        ],
        'staff' => [
            'dashboard',
            'csr_projects',
            'volunteers',
            'settings_security',
        ],
    ];
}

function has_permission(string $permission, ?array $user = null): bool
{
    $user = $user ?? current_admin();
    if (!$user) {
        return false;
    }
    $map = role_permissions_map();
    $roleSlug = (string)($user['role_slug'] ?? '');
    $perms = $map[$roleSlug] ?? [];
    if (in_array('*', $perms, true)) {
        return true;
    }
    return in_array($permission, $perms, true);
}

function require_permission(string $permission): array
{
    $user = require_admin();
    if (!has_permission($permission, $user)) {
        audit_log('unauthorized_access_attempt', 'permission', $permission, ['role' => $user['role_slug']]);
        http_response_code(403);
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>403 Forbidden</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head><body class="bg-light p-5"><div class="card mx-auto p-4 shadow-sm" style="max-width:520px;"><h2 class="h4 fw-bold text-danger mb-2">403 Forbidden</h2><p class="text-muted mb-3">Your role (<strong>' . e($user['role_name']) . '</strong>) is not authorized to access the <strong>' . e($permission) . '</strong> module.</p><a href="index.php" class="btn btn-success btn-sm">Return to Dashboard</a></div></body></html>';
        exit;
    }
    return $user;
}

function admin_export_csv(string $filename, array $headers, array $rows): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    if ($out !== false) {
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $headers);
        foreach ($rows as $row) {
            fputcsv($out, $row);
        }
        fclose($out);
    }
    exit;
}
