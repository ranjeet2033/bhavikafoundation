<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
$adminUser = require_permission('hr_management');

$adminActive = 'hr';
$adminHeading = 'HR Management & Operations Hub';

$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'create_dept') {
        $name = clean_str($_POST['name'] ?? '', 100);
        $code = strtoupper(clean_str($_POST['code'] ?? '', 30));
        $head = clean_str($_POST['head_name'] ?? '', 120);
        if ($name !== '' && $code !== '') {
            try {
                $pdo->prepare('INSERT INTO departments (name, code, head_name) VALUES (?, ?, ?)')->execute([$name, $code, $head ?: null]);
                audit_log('department_created', 'department', $code, ['name' => $name]);
                flash_set('success', 'Department added: ' . $name);
            } catch (Throwable $e) {
                flash_set('danger', 'Department code already exists.');
            }
        } else {
            flash_set('danger', 'Department name and code are required.');
        }
    } elseif ($action === 'update_dept') {
        $id = (int)($_POST['id'] ?? 0);
        $name = clean_str($_POST['name'] ?? '', 100);
        $code = strtoupper(clean_str($_POST['code'] ?? '', 30));
        $head = clean_str($_POST['head_name'] ?? '', 120);
        if ($id > 0 && $name !== '' && $code !== '') {
            try {
                $pdo->prepare('UPDATE departments SET name=?, code=?, head_name=? WHERE id=?')->execute([$name, $code, $head ?: null, $id]);
                audit_log('department_updated', 'department', $id, ['code' => $code, 'name' => $name]);
                flash_set('success', 'Department updated.');
            } catch (Throwable $e) {
                flash_set('danger', 'Update failed (duplicate department code?).');
            }
        }
    } elseif ($action === 'delete_dept') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM employees WHERE department_id = ?');
            $cntStmt->execute([$id]);
            if ((int)$cntStmt->fetchColumn() > 0) {
                flash_set('danger', 'Cannot delete department with assigned employees. Reassign employees first.');
            } else {
                $pdo->prepare('DELETE FROM departments WHERE id = ?')->execute([$id]);
                audit_log('department_deleted', 'department', $id);
                flash_set('success', 'Department deleted.');
            }
        }
    }
    header('Location: hr.php');
    exit;
}

$departments = $pdo->query(
    'SELECT d.*,
            (SELECT COUNT(*) FROM employees e WHERE e.department_id = d.id) AS staff_count,
            (SELECT COUNT(*) FROM employees e WHERE e.department_id = d.id AND e.status = "active") AS active_count
     FROM departments d ORDER BY d.name ASC'
)->fetchAll();

$hrStats = [
    'employees' => (int)$pdo->query("SELECT COUNT(*) FROM employees WHERE status='active'")->fetchColumn(),
    'total_employees' => (int)$pdo->query("SELECT COUNT(*) FROM employees")->fetchColumn(),
    'offers' => (int)$pdo->query("SELECT COUNT(*) FROM offer_letters WHERE status='issued'")->fetchColumn(),
    'appointments' => (int)$pdo->query("SELECT COUNT(*) FROM appointment_letters WHERE status='issued'")->fetchColumn(),
    'experience' => (int)$pdo->query("SELECT COUNT(*) FROM experience_certificates WHERE status='issued'")->fetchColumn(),
    'relieving' => (int)$pdo->query("SELECT COUNT(*) FROM relieving_letters WHERE status='issued'")->fetchColumn(),
    'id_cards' => (int)$pdo->query("SELECT COUNT(*) FROM id_cards WHERE status='active'")->fetchColumn(),
    'pending_salary' => (int)$pdo->query("SELECT COUNT(*) FROM salary_records WHERE payment_status='pending'")->fetchColumn(),
    'pending_careers' => (int)$pdo->query("SELECT COUNT(*) FROM job_applications WHERE status='received'")->fetchColumn(),
];

$recentHistory = $pdo->query(
    'SELECT h.*, e.full_name, e.emp_code
     FROM employee_history h
     INNER JOIN employees e ON e.id = h.employee_id
     ORDER BY h.id DESC LIMIT 8'
)->fetchAll();

$recentSalaries = $pdo->query(
    'SELECT s.*, e.full_name, e.emp_code
     FROM salary_records s
     INNER JOIN employees e ON e.id = s.employee_id
     ORDER BY s.id DESC LIMIT 6'
)->fetchAll();

$hrModules = [
    ['href' => 'employees.php', 'icon' => 'fa-users', 'color' => 'success', 'title' => 'Employee Directory', 'desc' => 'Add, edit, filter & manage staff profiles', 'count' => $hrStats['total_employees'] . ' Staff'],
    ['href' => 'offer-letters.php', 'icon' => 'fa-file-signature', 'color' => 'primary', 'title' => 'Offer Letters', 'desc' => 'Generate & issue QR-verified offer letters', 'count' => $hrStats['offers'] . ' Issued'],
    ['href' => 'appointment-letters.php', 'icon' => 'fa-file-contract', 'color' => 'info', 'title' => 'Appointment Letters', 'desc' => 'Official employment appointment PDFs', 'count' => $hrStats['appointments'] . ' Issued'],
    ['href' => 'experience-certificates.php', 'icon' => 'fa-award', 'color' => 'warning', 'title' => 'Experience Certs', 'desc' => 'Issue verifiable service certificates', 'count' => $hrStats['experience'] . ' Issued'],
    ['href' => 'relieving-letters.php', 'icon' => 'fa-file-export', 'color' => 'secondary', 'title' => 'Relieving Letters', 'desc' => 'Exit clearance & relieving PDFs', 'count' => $hrStats['relieving'] . ' Issued'],
    ['href' => 'id-cards.php', 'icon' => 'fa-id-card', 'color' => 'success', 'title' => 'Smart ID Cards', 'desc' => 'Tech-era QR ID cards for staff & board', 'count' => $hrStats['id_cards'] . ' Active'],
    ['href' => 'salary.php', 'icon' => 'fa-indian-rupee-sign', 'color' => 'dark', 'title' => 'Salary & Payroll', 'desc' => 'Monthly payroll, revisions & exports', 'count' => $hrStats['pending_salary'] . ' Pending'],
    ['href' => 'careers.php', 'icon' => 'fa-briefcase', 'color' => 'danger', 'title' => 'Career Applications', 'desc' => 'Review incoming job applicants', 'count' => $hrStats['pending_careers'] . ' New'],
];

require_once __DIR__ . '/includes/layout_top.php';
?>

<style>
.hr-kpi {
    border: 1px solid #e6ece8;
    border-top: 3px solid #14532D;
    transition: transform 0.18s ease, box-shadow 0.18s ease;
}
.hr-kpi:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 22px rgba(20, 83, 45, 0.08) !important;
}
.hr-kpi-icon {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.1rem;
}
.hr-tile {
    border: 1px solid #e5ece7;
    transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
    text-decoration: none;
    color: inherit;
    position: relative;
}
.hr-tile:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 26px rgba(20, 83, 45, 0.10) !important;
    border-color: #22C55E;
}
.hr-tile-icon {
    width: 40px;
    height: 40px;
    border-radius: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1rem;
}
.hr-timeline-item {
    position: relative;
    padding-left: 18px;
    border-left: 2px solid #dcfce7;
    padding-bottom: 14px;
}
.hr-timeline-item:last-child {
    padding-bottom: 0;
    border-left-color: transparent;
}
.hr-timeline-dot {
    position: absolute;
    left: -6px;
    top: 4px;
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: #22C55E;
    border: 2px solid #fff;
    box-shadow: 0 0 0 2px #dcfce7;
}
</style>

<!-- Top KPI Strip -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card hr-kpi shadow-sm rounded-4 p-3 h-100 bg-white">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted fw-semibold mb-1">Active Staff</div>
                    <div class="fs-3 fw-bold text-success lh-1"><?php echo $hrStats['employees']; ?></div>
                </div>
                <span class="hr-kpi-icon bg-success-subtle text-success"><i class="fa-solid fa-user-check"></i></span>
            </div>
            <div class="mt-3 pt-2 border-top border-light">
                <a href="employees.php" class="small text-success fw-semibold text-decoration-none">Open Directory <i class="fa-solid fa-arrow-right ms-1" style="font-size:0.75rem;"></i></a>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card hr-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0d6efd;">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted fw-semibold mb-1">Issued HR Letters</div>
                    <div class="fs-3 fw-bold text-primary lh-1"><?php echo $hrStats['offers'] + $hrStats['appointments'] + $hrStats['experience'] + $hrStats['relieving']; ?></div>
                </div>
                <span class="hr-kpi-icon bg-primary-subtle text-primary"><i class="fa-solid fa-file-signature"></i></span>
            </div>
            <div class="mt-3 pt-2 border-top border-light">
                <a href="offer-letters.php" class="small text-primary fw-semibold text-decoration-none">Manage Letters <i class="fa-solid fa-arrow-right ms-1" style="font-size:0.75rem;"></i></a>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card hr-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#198754;">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted fw-semibold mb-1">Active Smart IDs</div>
                    <div class="fs-3 fw-bold text-dark lh-1"><?php echo $hrStats['id_cards']; ?></div>
                </div>
                <span class="hr-kpi-icon bg-success-subtle text-success"><i class="fa-solid fa-id-card"></i></span>
            </div>
            <div class="mt-3 pt-2 border-top border-light">
                <a href="id-cards.php" class="small text-success fw-semibold text-decoration-none">Manage ID Cards <i class="fa-solid fa-arrow-right ms-1" style="font-size:0.75rem;"></i></a>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card hr-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#f59e0b;">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted fw-semibold mb-1">Departments</div>
                    <div class="fs-3 fw-bold text-dark lh-1"><?php echo count($departments); ?></div>
                </div>
                <span class="hr-kpi-icon bg-warning-subtle text-warning"><i class="fa-solid fa-sitemap"></i></span>
            </div>
            <div class="mt-3 pt-2 border-top border-light small text-muted">
                <?php echo $hrStats['pending_salary']; ?> pending salary entries
            </div>
        </div>
    </div>
</div>

<!-- HR Operations Quick-Launch Grid -->
<div class="mb-4">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h2 class="h6 fw-bold mb-0 text-uppercase text-muted" style="letter-spacing:0.6px;">HR Operations Suite</h2>
        <a href="verification.php" class="small text-success text-decoration-none fw-semibold"><i class="fa-solid fa-qrcode me-1"></i>Verification Registry &rarr;</a>
    </div>
    <div class="row g-3">
        <?php foreach ($hrModules as $m): ?>
            <div class="col-6 col-md-4 col-xl-3">
                <a href="<?php echo e($m['href']); ?>" class="card hr-tile shadow-sm rounded-4 p-3 h-100 d-flex flex-column justify-content-between bg-white">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <span class="hr-tile-icon bg-<?php echo e($m['color']); ?>-subtle text-<?php echo e($m['color']); ?>">
                                <i class="fa-solid <?php echo e($m['icon']); ?>"></i>
                            </span>
                            <span class="badge bg-light text-dark border rounded-pill px-2 py-1"><?php echo e($m['count']); ?></span>
                        </div>
                        <div class="fw-bold text-dark mb-1" style="font-size:0.92rem;"><?php echo e($m['title']); ?></div>
                        <div class="text-muted" style="font-size:0.78rem;line-height:1.4;"><?php echo e($m['desc']); ?></div>
                    </div>
                    <div class="mt-2 pt-2 border-top border-light d-flex justify-content-between align-items-center small text-success fw-semibold" style="font-size:0.76rem;">
                        <span>Open Module</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Departments CRUD + Recent Activity -->
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h2 class="h6 fw-bold mb-0">Departments &amp; Headcount</h2>
                    <small class="text-muted">Manage organizational units and department leads</small>
                </div>
                <button type="button" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#addDeptModal">
                    <i class="fa-solid fa-plus me-1"></i> Add Department
                </button>
            </div>
            <?php if (empty($departments)): ?>
                <p class="small text-muted mb-0">No departments configured yet.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-uppercase text-muted">
                            <tr>
                                <th>Code</th>
                                <th>Department</th>
                                <th>Head</th>
                                <th>Staff</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($departments as $dp): ?>
                                <?php $did = (int)$dp['id']; ?>
                                <tr>
                                    <td><span class="badge bg-success-subtle text-success border border-success-subtle"><?php echo e($dp['code']); ?></span></td>
                                    <td class="small fw-semibold">
                                        <a href="employees.php?dept=<?php echo $did; ?>" class="text-decoration-none text-dark"><?php echo e($dp['name']); ?></a>
                                    </td>
                                    <td class="small text-muted"><?php echo e($dp['head_name'] ?: '-'); ?></td>
                                    <td class="small">
                                        <span class="fw-bold text-success"><?php echo (int)$dp['active_count']; ?></span>
                                        <span class="text-muted">/ <?php echo (int)$dp['staff_count']; ?></span>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-secondary py-0 px-2 btn-edit-dept"
                                                data-bs-toggle="modal"
                                                data-bs-target="#editDeptModal"
                                                data-id="<?php echo $did; ?>"
                                                data-name="<?php echo e($dp['name']); ?>"
                                                data-code="<?php echo e($dp['code']); ?>"
                                                data-head="<?php echo e((string)$dp['head_name']); ?>"
                                                title="Edit Department">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                        <?php if ((int)$dp['staff_count'] === 0): ?>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('Delete department <?php echo e($dp['name']); ?>?');">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="action" value="delete_dept">
                                                <input type="hidden" name="id" value="<?php echo $did; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="Delete Department">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Recent Payroll Snapshot -->
        <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0"><i class="fa-solid fa-indian-rupee-sign text-success me-1"></i> Recent Payroll Entries</h2>
                <a href="salary.php" class="small text-success text-decoration-none fw-semibold">Open Salary &rarr;</a>
            </div>
            <?php if (empty($recentSalaries)): ?>
                <div class="text-center py-4 bg-light rounded-3">
                    <i class="fa-solid fa-file-invoice-dollar text-muted fa-2x mb-2 d-block"></i>
                    <p class="small text-muted mb-2">No salary records generated yet.</p>
                    <a href="salary.php" class="btn btn-sm btn-outline-success rounded-pill px-3">Record Monthly Salary</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light small"><tr><th>Employee</th><th>Month</th><th>Net Salary</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php foreach ($recentSalaries as $sr): ?>
                                <tr>
                                    <td class="small"><strong><?php echo e($sr['full_name']); ?></strong> <span class="text-muted">(<?php echo e($sr['emp_code']); ?>)</span></td>
                                    <td class="small"><?php echo e($sr['pay_month']); ?></td>
                                    <td class="small fw-bold text-success">INR <?php echo number_format((float)$sr['net_salary'], 2); ?></td>
                                    <td><span class="badge bg-<?php echo $sr['payment_status']==='paid'?'success':'warning text-dark'; ?>"><?php echo e(ucfirst($sr['payment_status'])); ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-5">
        <!-- Recent Employee Lifecycle Activity -->
        <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0"><i class="fa-solid fa-clock-rotate-left text-success me-1"></i> Recent HR Activity</h2>
                <a href="employees.php" class="small text-success text-decoration-none fw-semibold">All Staff &rarr;</a>
            </div>
            <?php if (empty($recentHistory)): ?>
                <div class="text-center py-4 text-muted small bg-light rounded-3">
                    <i class="fa-regular fa-calendar-check fa-2x mb-2 d-block"></i>
                    No employee lifecycle activity recorded yet.
                </div>
            <?php else: ?>
                <div class="ps-1">
                    <?php foreach ($recentHistory as $rh): ?>
                        <div class="hr-timeline-item small">
                            <span class="hr-timeline-dot"></span>
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div>
                                    <a href="employee-profile.php?id=<?php echo (int)$rh['employee_id']; ?>" class="fw-bold text-dark text-decoration-none"><?php echo e($rh['full_name']); ?></a>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle ms-1" style="font-size:0.7rem;"><?php echo e($rh['event_type']); ?></span>
                                </div>
                                <span class="text-muted text-nowrap" style="font-size:0.74rem;"><?php echo e(date('d M H:i', strtotime($rh['created_at']))); ?></span>
                            </div>
                            <div class="text-muted mt-1" style="font-size:0.8rem;"><?php echo e($rh['summary']); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- HR Quick Actions & Compliance Summary -->
        <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 bg-white">
            <h2 class="h6 fw-bold mb-3"><i class="fa-solid fa-bolt text-warning me-1"></i> Quick HR Workflows</h2>
            <div class="d-grid gap-2">
                <a href="employees.php" class="btn btn-sm btn-outline-success text-start d-flex justify-content-between align-items-center rounded-3 py-2 px-3">
                    <span><i class="fa-solid fa-user-plus me-2"></i>Onboard New Employee</span>
                    <i class="fa-solid fa-chevron-right small"></i>
                </a>
                <a href="offer-letters.php" class="btn btn-sm btn-outline-primary text-start d-flex justify-content-between align-items-center rounded-3 py-2 px-3">
                    <span><i class="fa-solid fa-file-signature me-2"></i>Issue Offer / Appointment Letter</span>
                    <i class="fa-solid fa-chevron-right small"></i>
                </a>
                <a href="id-cards.php" class="btn btn-sm btn-outline-dark text-start d-flex justify-content-between align-items-center rounded-3 py-2 px-3">
                    <span><i class="fa-solid fa-id-card me-2"></i>Generate Tech-Era Smart ID Card</span>
                    <i class="fa-solid fa-chevron-right small"></i>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Add Department Modal -->
<div class="modal fade" id="addDeptModal" tabindex="-1" aria-labelledby="addDeptModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold" id="addDeptModalLabel">Add New Department</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="create_dept">
                    <div class="mb-2"><label class="form-label small fw-bold">Department Name *</label><input type="text" name="name" class="form-control form-control-sm" required placeholder="e.g. Field Operations"></div>
                    <div class="mb-2"><label class="form-label small fw-bold">Department Code *</label><input type="text" name="code" class="form-control form-control-sm" placeholder="e.g. OPS" required maxlength="30"></div>
                    <div class="mb-0"><label class="form-label small fw-bold">Department Head</label><input type="text" name="head_name" class="form-control form-control-sm" placeholder="Optional"></div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-sm btn-success fw-bold rounded-pill px-4" type="submit">Add Department</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Department Modal -->
<div class="modal fade" id="editDeptModal" tabindex="-1" aria-labelledby="editDeptModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold" id="editDeptModalLabel">Edit Department</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="update_dept">
                    <input type="hidden" name="id" id="editDeptId" value="">
                    <div class="mb-2"><label class="form-label small fw-bold">Department Name *</label><input type="text" name="name" id="editDeptName" class="form-control form-control-sm" required></div>
                    <div class="mb-2"><label class="form-label small fw-bold">Department Code *</label><input type="text" name="code" id="editDeptCode" class="form-control form-control-sm" required maxlength="30"></div>
                    <div class="mb-0"><label class="form-label small fw-bold">Department Head</label><input type="text" name="head_name" id="editDeptHead" class="form-control form-control-sm"></div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-sm btn-success fw-bold rounded-pill px-4" type="submit">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.btn-edit-dept').forEach(function (btn) {
    btn.addEventListener('click', function () {
        document.getElementById('editDeptId').value = btn.getAttribute('data-id');
        document.getElementById('editDeptName').value = btn.getAttribute('data-name');
        document.getElementById('editDeptCode').value = btn.getAttribute('data-code');
        document.getElementById('editDeptHead').value = btn.getAttribute('data-head');
    });
});
</script>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
