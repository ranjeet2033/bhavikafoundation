<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
$adminUser = require_permission('dashboard');

$adminActive = 'dashboard';
$adminHeading = 'Admin Dashboard Overview';
require_once __DIR__ . '/includes/layout_top.php';

$pdo = db();
$kpi = [
    'total_employees' => (int)$pdo->query("SELECT COUNT(*) FROM employees")->fetchColumn(),
    'active_directors' => (int)$pdo->query("SELECT COUNT(*) FROM directors WHERE status = 'active'")->fetchColumn(),
    'total_documents' => (int)$pdo->query("SELECT COUNT(*) FROM company_documents")->fetchColumn(),
    'active_projects' => (int)$pdo->query("SELECT COUNT(*) FROM csr_projects WHERE status = 'active'")->fetchColumn(),
    'total_donors' => (int)$pdo->query("SELECT COUNT(*) FROM donors")->fetchColumn(),
    'total_donations_sum' => ((int)$pdo->query("SELECT COALESCE(SUM(amount_paise),0) FROM donations WHERE status = 'paid'")->fetchColumn()) / 100,
    'total_donations_count' => (int)$pdo->query("SELECT COUNT(*) FROM donations WHERE status = 'paid'")->fetchColumn(),
    'pending_careers' => (int)$pdo->query("SELECT COUNT(*) FROM job_applications WHERE status = 'received'")->fetchColumn(),
    'pending_volunteers' => (int)$pdo->query("SELECT COUNT(*) FROM volunteer_applications WHERE status = 'pending'")->fetchColumn(),
];
$pendingApplications = $kpi['pending_careers'] + $kpi['pending_volunteers'];

$recentActivities = $pdo->query(
    'SELECT a.*, u.full_name FROM audit_logs a LEFT JOIN admin_users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 12'
)->fetchAll();
?>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#14532D;">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted fw-semibold mb-1">Total Employees</div>
                    <div class="fs-3 fw-bold text-dark lh-1"><?php echo $kpi['total_employees']; ?></div>
                    <small class="text-muted">Registered staff</small>
                </div>
                <span class="erp-kpi-icon bg-success-subtle text-success"><i class="fa-solid fa-users"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#198754;">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted fw-semibold mb-1">Active Directors</div>
                    <div class="fs-3 fw-bold text-success lh-1"><?php echo $kpi['active_directors']; ?></div>
                    <small class="text-muted">Board governance</small>
                </div>
                <span class="erp-kpi-icon bg-success-subtle text-success"><i class="fa-solid fa-user-tie"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0d6efd;">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted fw-semibold mb-1">Total Documents</div>
                    <div class="fs-3 fw-bold text-dark lh-1"><?php echo $kpi['total_documents']; ?></div>
                    <small class="text-muted">Compliance vault</small>
                </div>
                <span class="erp-kpi-icon bg-primary-subtle text-primary"><i class="fa-solid fa-folder-open"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0dcaf0;">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted fw-semibold mb-1">Active Projects</div>
                    <div class="fs-3 fw-bold text-dark lh-1"><?php echo $kpi['active_projects']; ?></div>
                    <small class="text-muted">CSR &amp; field work</small>
                </div>
                <span class="erp-kpi-icon bg-info-subtle text-info"><i class="fa-solid fa-diagram-project"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#6366f1;">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted fw-semibold mb-1">Total Donors</div>
                    <div class="fs-3 fw-bold text-dark lh-1"><?php echo $kpi['total_donors']; ?></div>
                    <small class="text-muted">Unique contributors</small>
                </div>
                <span class="erp-kpi-icon bg-primary-subtle text-primary"><i class="fa-solid fa-user-check"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#198754;">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted fw-semibold mb-1">Total Donations</div>
                    <div class="fs-4 fw-bold text-success lh-1">&#8377;<?php echo number_format($kpi['total_donations_sum'], 2); ?></div>
                    <small class="text-muted"><?php echo $kpi['total_donations_count']; ?> paid transaction(s)</small>
                </div>
                <span class="erp-kpi-icon bg-success-subtle text-success"><i class="fa-solid fa-hand-holding-heart"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#f59e0b;">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted fw-semibold mb-1">Pending Applications</div>
                    <div class="fs-3 fw-bold text-warning lh-1"><?php echo $pendingApplications; ?></div>
                    <small class="text-muted"><?php echo $kpi['pending_careers']; ?> career, <?php echo $kpi['pending_volunteers']; ?> volunteer</small>
                </div>
                <span class="erp-kpi-icon bg-warning-subtle text-warning"><i class="fa-solid fa-inbox"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#212529;">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted fw-semibold mb-1">Your Role Access</div>
                    <div class="fs-5 fw-bold text-dark lh-sm"><?php echo e($adminUser['role_name']); ?></div>
                    <small class="text-muted">Role-enforced portal</small>
                </div>
                <span class="erp-kpi-icon bg-dark-subtle text-dark"><i class="fa-solid fa-shield-halved"></i></span>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 p-3 p-md-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-bold mb-0"><i class="fa-solid fa-clock-rotate-left text-success me-2"></i>Recent Activities</h2>
        <?php if (has_permission('audit_logs', $adminUser)): ?>
            <a href="audit-logs.php" class="small text-success text-decoration-none">Full Audit Logs &rarr;</a>
        <?php endif; ?>
    </div>
    <?php if (empty($recentActivities)): ?>
        <p class="text-muted small mb-0">No recorded activities yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>Timestamp</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Module / Entity</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentActivities as $act): ?>
                        <tr>
                            <td class="small text-nowrap"><?php echo e(date('d M Y H:i', strtotime($act['created_at']))); ?></td>
                            <td class="small fw-semibold"><?php echo e($act['full_name'] ?: 'System'); ?></td>
                            <td class="small"><span class="badge bg-light text-dark border"><?php echo e($act['action']); ?></span></td>
                            <td class="small text-muted"><?php echo e($act['entity_type'] . ($act['entity_id'] ? ' #' . $act['entity_id'] : '')); ?></td>
                            <td class="small text-muted"><?php echo e($act['ip_address']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
