<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config.php';
$adminUser = require_admin();
if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
}
$adminActive = $adminActive ?? 'dashboard';
$adminTitle = $adminTitle ?? 'Admin Dashboard | Bhavika Welfare Foundation';

$sidebarGroups = [
    'Overview' => [
        ['key' => 'dashboard', 'perm' => 'dashboard', 'href' => 'index.php', 'icon' => 'fa-gauge-high', 'label' => 'Dashboard'],
    ],
    'Governance & Compliance' => [
        ['key' => 'directors', 'perm' => 'directors', 'href' => 'directors.php', 'icon' => 'fa-user-tie', 'label' => 'Directors'],
        ['key' => 'documents', 'perm' => 'company_documents', 'href' => 'documents.php', 'icon' => 'fa-folder-open', 'label' => 'Company Documents'],
        ['key' => 'verification', 'perm' => 'verification', 'href' => 'verification.php', 'icon' => 'fa-qrcode', 'label' => 'Verification'],
    ],
    'HR & Payroll' => [
        ['key' => 'employees', 'perm' => 'employees', 'href' => 'employees.php', 'icon' => 'fa-users', 'label' => 'Employees'],
        ['key' => 'hr', 'perm' => 'hr_management', 'href' => 'hr.php', 'icon' => 'fa-sitemap', 'label' => 'HR Management'],
        ['key' => 'offer_letters', 'perm' => 'offer_letters', 'href' => 'offer-letters.php', 'icon' => 'fa-file-signature', 'label' => 'Offer Letters'],
        ['key' => 'appointment_letters', 'perm' => 'appointment_letters', 'href' => 'appointment-letters.php', 'icon' => 'fa-file-contract', 'label' => 'Appointment Letters'],
        ['key' => 'experience_certificates', 'perm' => 'experience_certificates', 'href' => 'experience-certificates.php', 'icon' => 'fa-award', 'label' => 'Experience Certs'],
        ['key' => 'relieving_letters', 'perm' => 'relieving_letters', 'href' => 'relieving-letters.php', 'icon' => 'fa-file-export', 'label' => 'Relieving Letters'],
        ['key' => 'id_cards', 'perm' => 'id_cards', 'href' => 'id-cards.php', 'icon' => 'fa-id-card', 'label' => 'Smart ID Cards'],
        ['key' => 'salary_management', 'perm' => 'salary_management', 'href' => 'salary.php', 'icon' => 'fa-indian-rupee-sign', 'label' => 'Salary & Payroll'],
    ],
    'CSR & Finance' => [
        ['key' => 'projects', 'perm' => 'csr_projects', 'href' => 'projects.php', 'icon' => 'fa-diagram-project', 'label' => 'CSR Projects'],
        ['key' => 'csr_partnerships', 'perm' => 'csr_partnerships', 'href' => 'csr-partnerships.php', 'icon' => 'fa-handshake', 'label' => 'CSR Partnerships'],
        ['key' => 'csr_proposals', 'perm' => 'csr_proposals', 'href' => 'csr-proposals.php', 'icon' => 'fa-file-lines', 'label' => 'CSR Proposals'],
        ['key' => 'donors', 'perm' => 'donors', 'href' => 'donors.php', 'icon' => 'fa-user-check', 'label' => 'Donors'],
        ['key' => 'donations', 'perm' => 'donations', 'href' => 'donations.php', 'icon' => 'fa-hand-holding-heart', 'label' => 'Donations'],
        ['key' => 'reports', 'perm' => 'reports', 'href' => 'reports.php', 'icon' => 'fa-chart-column', 'label' => 'Reports & Analytics'],
    ],
    'Outreach & Hiring' => [
        ['key' => 'careers', 'perm' => 'career_applications', 'href' => 'careers.php', 'icon' => 'fa-briefcase', 'label' => 'Career Applications'],
        ['key' => 'volunteers', 'perm' => 'volunteers', 'href' => 'volunteers.php', 'icon' => 'fa-hands-helping', 'label' => 'Volunteers'],
        ['key' => 'inquiries', 'perm' => 'inquiries', 'href' => 'inquiries.php', 'icon' => 'fa-envelope-open-text', 'label' => 'Inquiries & Newsletter'],
    ],
    'System & Security' => [
        ['key' => 'users', 'perm' => 'user_management', 'href' => 'users.php', 'icon' => 'fa-users-gear', 'label' => 'User Management'],
        ['key' => 'audit', 'perm' => 'audit_logs', 'href' => 'audit-logs.php', 'icon' => 'fa-shield-halved', 'label' => 'Audit Logs'],
        ['key' => 'settings', 'perm' => 'settings_security', 'href' => 'settings.php', 'icon' => 'fa-sliders', 'label' => 'Settings'],
    ],
];

$initials = '';
foreach (preg_split('/\s+/', trim((string)$adminUser['full_name'])) ?: [] as $part) {
    if ($part !== '') {
        $initials .= strtoupper(substr($part, 0, 1));
    }
    if (strlen($initials) >= 2) {
        break;
    }
}
$initials = $initials ?: 'BW';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($adminTitle); ?></title>
    <link rel="icon" type="image/jpeg" href="../images/logo.jpg">
    <link rel="apple-touch-icon" href="../images/logo.jpg">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --forest: #14532D;
            --forest-dark: #071E12;
            --mint: #22C55E;
        }
        body { background: #F1F5F2; font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; }
        .admin-sidebar {
            width: 272px;
            background: linear-gradient(180deg, #071E12 0%, #0D331E 55%, #14532D 100%);
            color: #fff;
            display: flex;
            flex-direction: column;
        }
        @media (min-width: 992px) {
            .admin-sidebar {
                position: sticky;
                top: 0;
                height: 100vh;
                overflow-y: auto;
            }
        }
        .admin-sidebar::-webkit-scrollbar { width: 5px; }
        .admin-sidebar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.18); border-radius: 99px; }

        .sidebar-search {
            background: rgba(255,255,255,0.08);
            border: 1px solid rgba(255,255,255,0.14);
            color: #fff;
            font-size: 0.8rem;
            border-radius: 10px;
            padding: 7px 10px 7px 30px;
        }
        .sidebar-search::placeholder { color: rgba(255,255,255,0.48); }
        .sidebar-search:focus {
            background: rgba(255,255,255,0.14);
            border-color: var(--mint);
            color: #fff;
            box-shadow: none;
        }
        .sidebar-group-title {
            font-size: 0.67rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: rgba(134, 239, 172, 0.72);
            padding: 10px 10px 4px 10px;
            margin-top: 4px;
        }
        .admin-sidebar .nav-link {
            color: rgba(255,255,255,0.80);
            border-radius: 10px;
            border-left: 3px solid transparent;
            padding: 8px 12px;
            font-size: 0.845rem;
            font-weight: 500;
            margin-bottom: 2px;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.16s ease;
        }
        .admin-sidebar .nav-link:hover {
            background: rgba(255,255,255,0.10);
            color: #fff;
            transform: translateX(2px);
        }
        .admin-sidebar .nav-link.active {
            background: rgba(34, 197, 94, 0.18);
            border-left-color: #22C55E;
            color: #fff;
            font-weight: 600;
            box-shadow: inset 0 0 0 1px rgba(34, 197, 94, 0.22);
        }
        .admin-sidebar .nav-link.active i { color: #4ADE80; }
        .admin-sidebar .nav-link i { width: 18px; text-align: center; font-size: 0.9rem; }

        .sidebar-user-card {
            background: rgba(0, 0, 0, 0.22);
            border: 1px solid rgba(255,255,255,0.10);
            border-radius: 12px;
            padding: 10px;
        }
        .sidebar-avatar {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: #22C55E;
            color: #052E16;
            font-weight: 800;
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        @media (max-width: 991.98px) {
            .admin-sidebar { width: 100%; height: auto; }
            #adminMenu.show, #adminMenu.collapsing { max-height: 75vh; overflow-y: auto; padding-right: 4px; }
        }
        main.admin-main { min-width: 0; overflow-x: hidden; }
        .table-responsive { -webkit-overflow-scrolling: touch; }
        .erp-kpi { border: 1px solid #e6ece8; border-top: 3px solid #14532D; transition: transform .18s ease, box-shadow .18s ease; }
        .erp-kpi:hover { transform: translateY(-2px); box-shadow: 0 10px 22px rgba(20,83,45,.08) !important; }
        .erp-kpi-icon { width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0; }
        @media (max-width: 575.98px) {
            .erp-kpi { padding: 0.75rem !important; }
            .erp-kpi .fs-3 { font-size: 1.35rem !important; }
            .erp-kpi .fs-4 { font-size: 1.1rem !important; }
            .erp-kpi-icon { width: 36px; height: 36px; font-size: 0.95rem; border-radius: 10px; }
            .admin-topbar h1.h5 { font-size: 1.05rem; }
        }
        /* Unified ERP Modal / Popup Design */
        .modal-backdrop.show { backdrop-filter: blur(3px); background-color: rgba(7, 30, 18, 0.45); opacity: 1 !important; }
        .modal-content {
            border: 1px solid #e2e8f0 !important;
            border-radius: 1rem !important;
            box-shadow: 0 24px 48px -12px rgba(7, 30, 18, 0.24) !important;
            overflow: hidden;
        }
        .modal-header {
            background: linear-gradient(135deg, #f0fdf4 0%, #f8fafc 100%);
            border-bottom: 1px solid #e2e8f0 !important;
            padding: 0.95rem 1.35rem !important;
            align-items: center;
        }
        .modal-header:has(.text-danger) {
            background: linear-gradient(135deg, #fef2f2 0%, #fff 100%);
            border-bottom-color: #fecaca !important;
        }
        .modal-header .modal-title {
            font-size: 0.98rem !important;
            font-weight: 700 !important;
            color: #0f172a;
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }
        .modal-header .btn-close {
            background-color: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 50%;
            padding: 0.45rem;
            font-size: 0.7rem;
            opacity: 0.75;
            transition: all 0.15s ease;
        }
        .modal-header .btn-close:hover { opacity: 1; background-color: #f1f5f9; }
        .modal-body {
            padding: 1.25rem 1.35rem !important;
            max-height: 72vh;
            overflow-y: auto;
        }
        .modal-body .form-label {
            color: #334155;
            font-size: 0.78rem;
            font-weight: 600 !important;
            margin-bottom: 0.3rem;
        }
        .modal-body .form-control,
        .modal-body .form-select {
            border-radius: 0.55rem;
            border-color: #cbd5e1;
            font-size: 0.85rem;
            padding: 0.42rem 0.72rem;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .modal-body .form-control:focus,
        .modal-body .form-select:focus {
            border-color: #16a34a;
            box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.16);
        }
        .modal-footer {
            background: #f8fafc;
            border-top: 1px solid #e2e8f0 !important;
            padding: 0.85rem 1.35rem !important;
            gap: 0.45rem;
        }
        @media (max-width: 575.98px) {
            .modal-dialog { margin: 0.65rem; }
            .modal-header, .modal-footer { padding: 0.8rem 1rem !important; }
            .modal-body { padding: 1rem !important; max-height: 75vh; }
        }
        @media print {
            .admin-sidebar, .admin-topbar, .no-print { display: none !important; }
            main { padding: 0 !important; }
        }
    </style>
</head>
<body>
<div class="d-lg-flex">
    <aside class="admin-sidebar p-3 flex-shrink-0">
        <!-- Brand Header -->
        <div class="d-flex align-items-center justify-content-between mb-3 pb-3 border-bottom border-light border-opacity-10">
            <a href="index.php" class="text-white text-decoration-none d-flex align-items-center gap-2">
                <img src="../images/logo.jpg" alt="Logo" style="height: 38px; width: 38px; object-fit: cover; border-radius: 10px; background: #fff; padding: 2px;">
                <div class="lh-sm">
                    <div class="fw-bold" style="font-size:0.9rem;letter-spacing:0.2px;">Bhavika Welfare</div>
                    <small class="text-success-emphasis" style="font-size:0.68rem;color:#86EFAC !important;">ERP &amp; Operations Portal</small>
                </div>
            </a>
            <button class="btn btn-sm btn-outline-light d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#adminMenu">
                <i class="fa-solid fa-bars"></i>
            </button>
        </div>

        <div class="collapse d-lg-block flex-grow-1" id="adminMenu">
            <!-- Quick Menu Search -->
            <div class="position-relative mb-2">
                <i class="fa-solid fa-magnifying-glass position-absolute text-white-50" style="left:11px;top:10px;font-size:0.75rem;"></i>
                <input type="text" id="sidebarSearchInput" class="form-control sidebar-search" placeholder="Search module...">
            </div>
            <nav class="nav flex-column" id="sidebarNav">
                <?php foreach ($sidebarGroups as $groupLabel => $items): ?>
                    <?php
                    $visibleItems = array_filter($items, static fn(array $it): bool => has_permission($it['perm'], $adminUser));
                    if (empty($visibleItems)) {
                        continue;
                    }
                    ?>
                    <div class="sidebar-group" data-group>
                        <div class="sidebar-group-title"><?php echo e($groupLabel); ?></div>
                        <?php foreach ($visibleItems as $item): ?>
                            <a class="nav-link <?php echo $adminActive === $item['key'] ? 'active' : ''; ?>"
                               href="<?php echo e($item['href']); ?>"
                               data-label="<?php echo e(strtolower($item['label'])); ?>">
                                <i class="fa-solid <?php echo e($item['icon']); ?>"></i>
                                <span><?php echo e($item['label']); ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </nav>

            <!-- Footer Links & User Card -->
            <div class="mt-3 pt-2 border-top border-light border-opacity-10">
                <a class="nav-link" href="../index.php" target="_blank"><i class="fa-solid fa-globe"></i><span>Public Website</span></a>
                <a class="nav-link text-warning" href="logout.php"><i class="fa-solid fa-right-from-bracket"></i><span>Sign Out</span></a>
                <div class="sidebar-user-card d-flex align-items-center gap-2 mt-2">
                    <div class="sidebar-avatar"><?php echo e($initials); ?></div>
                    <div class="lh-sm overflow-hidden">
                        <div class="small fw-semibold text-white text-truncate"><?php echo e($adminUser['full_name']); ?></div>
                        <div class="text-white-50 text-truncate" style="font-size:0.7rem;">
                            <span class="d-inline-block rounded-circle bg-success me-1" style="width:6px;height:6px;"></span><?php echo e($adminUser['role_name']); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </aside>

    <main class="admin-main flex-grow-1 p-2 p-sm-3 p-lg-4">
        <div class="admin-topbar d-flex flex-wrap justify-content-between align-items-center mb-3 mb-md-4 bg-white p-2 p-sm-3 rounded-4 shadow-sm gap-2">
            <div>
                <h1 class="h5 fw-bold mb-0 text-dark"><?php echo e($adminHeading ?? 'Dashboard'); ?></h1>
                <small class="text-muted">
                    Signed in as <strong><?php echo e($adminUser['full_name']); ?></strong>
                    <span class="badge bg-success bg-opacity-10 text-success ms-1"><?php echo e($adminUser['role_name']); ?></span>
                    <?php if ((int)$adminUser['two_factor_enabled'] === 1): ?>
                        <span class="badge bg-primary bg-opacity-10 text-primary ms-1">2FA On</span>
                    <?php endif; ?>
                </small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="../index.php" target="_blank" class="btn btn-sm btn-outline-success rounded-pill px-3"><i class="fa-solid fa-globe me-1"></i> Website</a>
                <a href="settings.php" class="btn btn-sm btn-outline-secondary rounded-pill px-3"><i class="fa-solid fa-lock me-1"></i> Security</a>
                <a href="logout.php" class="btn btn-sm btn-outline-danger rounded-pill px-3"><i class="fa-solid fa-right-from-bracket me-1"></i> Logout</a>
            </div>
        </div>
        <?php if ($flash = flash_get()): ?>
            <div class="alert alert-<?php echo e($flash['type'] === 'success' ? 'success' : ($flash['type'] === 'warning' ? 'warning' : 'danger')); ?> alert-dismissible fade show rounded-3">
                <?php echo e($flash['message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
<script>
document.getElementById('sidebarSearchInput')?.addEventListener('input', function () {
    var q = this.value.trim().toLowerCase();
    document.querySelectorAll('#sidebarNav [data-group]').forEach(function (grp) {
        var visible = 0;
        grp.querySelectorAll('.nav-link').forEach(function (link) {
            var match = q === '' || (link.getAttribute('data-label') || '').indexOf(q) !== -1;
            link.classList.toggle('d-none', !match);
            if (match) visible++;
        });
        grp.classList.toggle('d-none', visible === 0);
    });
});
</script>
