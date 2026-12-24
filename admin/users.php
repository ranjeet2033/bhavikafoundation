<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
$adminUser = require_permission('user_management');

$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $name = clean_str($_POST['full_name'] ?? '', 120);
        $email = strtolower(clean_str($_POST['email'] ?? '', 150));
        $phone = clean_str($_POST['phone'] ?? '', 30);
        $roleId = (int)($_POST['role_id'] ?? 0);
        $pass = (string)($_POST['password'] ?? '');

        if ($name === '' || !valid_email($email) || $roleId <= 0 || strlen($pass) < 10) {
            flash_set('danger', 'Provide valid name, email, role, and password (min 10 characters).');
        } else {
            $rChk = $pdo->prepare('SELECT id FROM roles WHERE id = ? LIMIT 1');
            $rChk->execute([$roleId]);
            if (!$rChk->fetch()) {
                flash_set('danger', 'Selected role does not exist.');
            } else {
                try {
                    $pdo->prepare(
                        'INSERT INTO admin_users (role_id, full_name, email, phone, password_hash, status) VALUES (?, ?, ?, ?, ?, "active")'
                    )->execute([$roleId, $name, $email, $phone ?: null, password_hash($pass, PASSWORD_DEFAULT)]);
                    audit_log('admin_user_created', 'admin_user', $email, ['role_id' => $roleId]);
                    flash_set('success', 'User created successfully.');
                } catch (Throwable $e) {
                    flash_set('danger', 'Email already exists.');
                }
            }
        }
    } elseif ($action === 'update_role_status') {
        $uid = (int)($_POST['user_id'] ?? 0);
        $roleId = (int)($_POST['role_id'] ?? 0);
        $status = in_array($_POST['status'] ?? '', ['active', 'locked', 'inactive'], true) ? $_POST['status'] : 'active';
        $rStmt = $pdo->prepare('SELECT slug FROM roles WHERE id = ? LIMIT 1');
        $rStmt->execute([$roleId]);
        $targetSlug = (string)($rStmt->fetchColumn() ?: '');
        if ($targetSlug === '') {
            flash_set('danger', 'Invalid role selected.');
        } elseif ($uid === (int)$adminUser['id'] && $status !== 'active') {
            flash_set('danger', 'You cannot deactivate your own active account.');
        } elseif ($uid === (int)$adminUser['id'] && $adminUser['role_slug'] === 'super_admin' && $targetSlug !== 'super_admin') {
            flash_set('danger', 'You cannot remove your own Super Admin role.');
        } else {
            $pdo->prepare('UPDATE admin_users SET role_id = ?, status = ?, locked_until = NULL, failed_attempts = 0 WHERE id = ?')
                ->execute([$roleId, $status, $uid]);
            if ($status !== 'active') {
                $pdo->prepare('UPDATE user_sessions SET revoked_at = NOW() WHERE user_id = ?')->execute([$uid]);
            }
            audit_log('admin_user_updated', 'admin_user', $uid, ['role_id' => $roleId, 'role_slug' => $targetSlug, 'status' => $status]);
            flash_set('success', 'User role & status updated.');
        }
    } elseif ($action === 'reset_password') {
        $uid = (int)($_POST['user_id'] ?? 0);
        $newPass = (string)($_POST['new_password'] ?? '');
        if ($uid > 0 && strlen($newPass) >= 10) {
            $pdo->prepare('UPDATE admin_users SET password_hash = ?, failed_attempts = 0, locked_until = NULL WHERE id = ?')
                ->execute([password_hash($newPass, PASSWORD_DEFAULT), $uid]);
            $pdo->prepare('UPDATE user_sessions SET revoked_at = NOW() WHERE user_id = ?')->execute([$uid]);
            audit_log('admin_user_password_reset', 'admin_user', $uid);
            flash_set('success', 'User password reset and active sessions revoked.');
        } else {
            flash_set('danger', 'New password must be at least 10 characters.');
        }
    } elseif ($action === 'reset_2fa') {
        $uid = (int)($_POST['user_id'] ?? 0);
        if ($uid > 0) {
            $pdo->prepare('UPDATE admin_users SET two_factor_enabled = 0, two_factor_secret = NULL WHERE id = ?')->execute([$uid]);
            audit_log('admin_user_2fa_reset', 'admin_user', $uid);
            flash_set('success', 'Two-factor authentication disabled for user.');
        }
    }
    header('Location: users.php');
    exit;
}

$search = clean_str($_GET['q'] ?? '', 100);
$roleF = isset($_GET['role']) && ctype_digit((string)$_GET['role']) ? (int)$_GET['role'] : 0;
$statusF = in_array($_GET['status'] ?? '', ['active', 'locked', 'inactive'], true) ? $_GET['status'] : '';

$where = ['1=1'];
$params = [];
if ($search !== '') {
    $where[] = '(u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
    $like = "%$search%";
    array_push($params, $like, $like, $like);
}
if ($roleF > 0) {
    $where[] = 'u.role_id = ?';
    $params[] = $roleF;
}
if ($statusF !== '') {
    $where[] = 'u.status = ?';
    $params[] = $statusF;
}

$roles = $pdo->query('SELECT r.*, (SELECT COUNT(*) FROM admin_users au WHERE au.role_id = r.id) AS user_count FROM roles r ORDER BY r.id ASC')->fetchAll();
$uStmt = $pdo->prepare('SELECT u.*, r.name AS role_name, r.slug AS role_slug FROM admin_users u INNER JOIN roles r ON r.id=u.role_id WHERE ' . implode(' AND ', $where) . ' ORDER BY u.id ASC');
$uStmt->execute($params);
$users = $uStmt->fetchAll();

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    audit_log('admin_users_exported', 'admin_user');
    $csvRows = [];
    foreach ($users as $u) {
        $csvRows[] = [$u['id'], $u['full_name'], $u['email'], $u['phone'] ?: '-', $u['role_name'], $u['status'], $u['two_factor_enabled'] ? 'Enabled' : 'Off', $u['last_login_at'] ?: 'Never'];
    }
    admin_export_csv('admin_users_' . date('Ymd') . '.csv', ['ID', 'Full Name', 'Email', 'Phone', 'Role', 'Status', '2FA', 'Last Login'], $csvRows);
}

// KPI Stats
$kpiTotal = (int)$pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
$kpiActive = (int)$pdo->query("SELECT COUNT(*) FROM admin_users WHERE status='active'")->fetchColumn();
$kpi2fa = (int)$pdo->query('SELECT COUNT(*) FROM admin_users WHERE two_factor_enabled = 1')->fetchColumn();
$kpiLocked = (int)$pdo->query("SELECT COUNT(*) FROM admin_users WHERE status IN ('locked','inactive')")->fetchColumn();

$permMap = role_permissions_map();
$permLabels = [
    '*' => 'Full System Access (All Modules)',
    'dashboard' => 'Dashboard',
    'directors' => 'Directors',
    'company_documents' => 'Documents',
    'verification' => 'Verification',
    'employees' => 'Employees',
    'hr_management' => 'HR Hub',
    'offer_letters' => 'Offer Letters',
    'appointment_letters' => 'Appointment Letters',
    'experience_certificates' => 'Experience Certs',
    'relieving_letters' => 'Relieving Letters',
    'id_cards' => 'Smart ID Cards',
    'salary_management' => 'Salary & Payroll',
    'csr_projects' => 'CSR Projects',
    'csr_partnerships' => 'CSR Partnerships',
    'csr_proposals' => 'CSR Proposals',
    'donors' => 'Donors',
    'donations' => 'Donations',
    'reports' => 'Reports',
    'career_applications' => 'Careers',
    'volunteers' => 'Volunteers',
    'user_management' => 'User Management',
    'audit_logs' => 'Audit Logs',
    'settings_security' => 'Settings & 2FA',
];

$adminActive = 'users';
$adminHeading = 'User & Role Management';
require_once __DIR__ . '/includes/layout_top.php';
?>

<!-- KPI Row -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0d6efd;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Total Portal Users</div><div class="fs-3 fw-bold text-dark lh-1"><?php echo $kpiTotal; ?></div></div>
                <span class="erp-kpi-icon bg-primary-subtle text-primary"><i class="fa-solid fa-users-gear"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#198754;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Active Accounts</div><div class="fs-3 fw-bold text-success lh-1"><?php echo $kpiActive; ?></div></div>
                <span class="erp-kpi-icon bg-success-subtle text-success"><i class="fa-solid fa-user-check"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0dcaf0;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">2FA Protected</div><div class="fs-3 fw-bold text-dark lh-1"><?php echo $kpi2fa; ?></div></div>
                <span class="erp-kpi-icon bg-info-subtle text-info"><i class="fa-solid fa-shield-halved"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#dc3545;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Locked / Inactive</div><div class="fs-3 fw-bold text-danger lh-1"><?php echo $kpiLocked; ?></div></div>
                <span class="erp-kpi-icon bg-danger-subtle text-danger"><i class="fa-solid fa-user-lock"></i></span>
            </div>
        </div>
    </div>
</div>

<!-- Full-Width Admin Portal Users -->
<div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold mb-0">Admin Portal Users (<?php echo count($users); ?>)</h2>
            <small class="text-muted">Manage roles, account status, 2FA &amp; password resets</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="users.php?<?php echo e(http_build_query(array_filter(['export' => 'csv', 'q' => $search ?: null, 'role' => $roleF ?: null, 'status' => $statusF ?: null]))); ?>" class="btn btn-sm btn-outline-success rounded-pill px-3"><i class="fa-solid fa-file-excel me-1"></i> Export CSV</a>
            <button type="button" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#createUserModal">
                <i class="fa-solid fa-user-plus me-1"></i> Create User
            </button>
        </div>
    </div>

            <form method="GET" class="row g-2 mb-3 bg-light p-2 rounded-3">
                <div class="col-md-4"><input type="text" name="q" class="form-control form-control-sm" placeholder="Search name, email, phone..." value="<?php echo e($search); ?>"></div>
                <div class="col-md-3">
                    <select name="role" class="form-select form-select-sm">
                        <option value="0">All Roles</option>
                        <?php foreach ($roles as $r): ?>
                            <option value="<?php echo (int)$r['id']; ?>" <?php echo $roleF===(int)$r['id']?'selected':''; ?>><?php echo e($r['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Status</option>
                        <?php foreach (['active' => 'Active', 'locked' => 'Locked', 'inactive' => 'Inactive'] as $st => $sl): ?>
                            <option value="<?php echo $st; ?>" <?php echo $statusF===$st?'selected':''; ?>><?php echo $sl; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-1">
                    <button class="btn btn-sm btn-success w-100 fw-semibold" type="submit">Filter</button>
                    <?php if ($search !== '' || $roleF > 0 || $statusF !== ''): ?>
                        <a href="users.php" class="btn btn-sm btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </div>
            </form>

            <?php if (empty($users)): ?>
                <div class="text-center py-4 text-muted small">No users match the selected filters.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-uppercase text-muted">
                            <tr><th>User</th><th>Security</th><th>Role &amp; Status</th><th class="text-end">Actions</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                                <?php $uid = (int)$u['id']; ?>
                                <tr>
                                    <td class="small">
                                        <div class="fw-bold text-dark"><?php echo e($u['full_name']); ?></div>
                                        <div class="text-muted"><?php echo e($u['email']); ?></div>
                                        <?php if (!empty($u['last_login_at'])): ?>
                                            <div class="text-muted" style="font-size:0.72rem;">Last login: <?php echo e(date('d M Y H:i', strtotime($u['last_login_at']))); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small">
                                        <span class="badge bg-<?php echo $u['two_factor_enabled'] ? 'success' : 'light text-dark border'; ?>">
                                            2FA: <?php echo $u['two_factor_enabled'] ? 'On' : 'Off'; ?>
                                        </span>
                                        <?php if ((int)$u['failed_attempts'] > 0): ?>
                                            <div class="text-danger mt-1" style="font-size:0.72rem;"><?php echo (int)$u['failed_attempts']; ?> failed attempt(s)</div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="POST" class="d-flex flex-wrap gap-1 align-items-center">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="update_role_status">
                                            <input type="hidden" name="user_id" value="<?php echo $uid; ?>">
                                            <select name="role_id" class="form-select form-select-sm" style="width:150px;">
                                                <?php foreach ($roles as $r): ?>
                                                    <option value="<?php echo (int)$r['id']; ?>" <?php echo (int)$u['role_id']===(int)$r['id']?'selected':''; ?>><?php echo e($r['name']); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <select name="status" class="form-select form-select-sm" style="width:95px;">
                                                <?php foreach (['active', 'locked', 'inactive'] as $st): ?>
                                                    <option value="<?php echo $st; ?>" <?php echo $u['status']===$st?'selected':''; ?>><?php echo ucfirst($st); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button class="btn btn-sm btn-outline-success py-0 px-2" type="submit">Save</button>
                                        </form>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <div class="d-inline-flex gap-1">
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-primary py-0 px-2 btn-reset-pass"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#resetPassModal"
                                                    data-uid="<?php echo $uid; ?>"
                                                    data-name="<?php echo e($u['full_name']); ?>"
                                                    title="Reset Password">
                                                <i class="fa-solid fa-key"></i>
                                            </button>
                                            <?php if ($u['two_factor_enabled']): ?>
                                                <form method="POST" class="d-inline" onsubmit="return confirm('Disable 2FA for <?php echo e($u['full_name']); ?>?');">
                                                    <?php echo csrf_field(); ?>
                                                    <input type="hidden" name="action" value="reset_2fa">
                                                    <input type="hidden" name="user_id" value="<?php echo $uid; ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-warning py-0 px-2" title="Reset 2FA"><i class="fa-solid fa-shield-halved"></i></button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
</div>

<!-- Role Access Matrix -->
<div class="card border-0 shadow-sm rounded-4 p-3 p-md-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h3 class="h6 fw-bold mb-0"><i class="fa-solid fa-key text-success me-2"></i>Roles &amp; Module Permissions Matrix (<?php echo count($roles); ?> Roles)</h3>
            <small class="text-muted">Live server-enforced RBAC permissions from <code>role_permissions_map()</code></small>
        </div>
    </div>
    <div class="row g-3">
        <?php foreach ($roles as $rl): ?>
            <?php
            $rSlug = (string)$rl['slug'];
            $rPerms = $permMap[$rSlug] ?? [];
            $isFull = in_array('*', $rPerms, true);
            ?>
            <div class="col-md-6 col-xl-4">
                <div class="p-3 bg-light rounded-3 h-100 border">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <div class="fw-bold text-dark small"><?php echo e($rl['name']); ?></div>
                            <code class="text-muted" style="font-size:0.72rem;"><?php echo e($rSlug); ?></code>
                        </div>
                        <span class="badge bg-white text-dark border"><?php echo (int)$rl['user_count']; ?> user(s)</span>
                    </div>
                    <div class="d-flex flex-wrap gap-1">
                        <?php if ($isFull): ?>
                            <span class="badge bg-success text-white">All Modules (*)</span>
                        <?php elseif (empty($rPerms)): ?>
                            <span class="badge bg-secondary">No Permissions</span>
                        <?php else: ?>
                            <?php foreach ($rPerms as $pKey): ?>
                                <span class="badge bg-success-subtle text-success border border-success-subtle fw-normal" style="font-size:0.7rem;">
                                    <?php echo e($permLabels[$pKey] ?? $pKey); ?>
                                </span>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Create User Modal -->
<div class="modal fade" id="createUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold"><i class="fa-solid fa-user-plus text-success me-2"></i>Create Admin / Manager User</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="create">
                    <div class="mb-2"><label class="form-label small fw-bold">Full Name *</label><input type="text" name="full_name" class="form-control form-control-sm" required></div>
                    <div class="mb-2"><label class="form-label small fw-bold">Email *</label><input type="email" name="email" class="form-control form-control-sm" required></div>
                    <div class="mb-2"><label class="form-label small fw-bold">Phone</label><input type="tel" name="phone" class="form-control form-control-sm"></div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Role *</label>
                        <select name="role_id" class="form-select form-select-sm" required>
                            <?php foreach ($roles as $r): ?>
                                <option value="<?php echo (int)$r['id']; ?>"><?php echo e($r['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-1">
                        <label class="form-label small fw-bold" for="newUserPass">Initial Password (min 10 chars) *</label>
                        <div class="input-group input-group-sm">
                            <input type="password" id="newUserPass" name="password" class="form-control" required minlength="10">
                            <button type="button" class="btn btn-outline-secondary toggle-pass" data-target="newUserPass" title="Show/Hide"><i class="fa-regular fa-eye"></i></button>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-sm btn-success fw-bold rounded-pill px-4" type="submit">Create User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reset Password Modal -->
<div class="modal fade" id="resetPassModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold">Reset User Password</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="reset_password">
                    <input type="hidden" name="user_id" id="rpUid" value="">
                    <p class="small text-muted mb-2">Set a new password for <strong id="rpName" class="text-dark"></strong>. Existing sessions will be signed out.</p>
                    <label class="form-label small fw-bold" for="rpInput">New Password (min 10 characters) *</label>
                    <div class="input-group input-group-sm">
                        <input type="password" id="rpInput" name="new_password" class="form-control" required minlength="10">
                        <button type="button" class="btn btn-outline-secondary toggle-pass" data-target="rpInput"><i class="fa-regular fa-eye"></i></button>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-success fw-bold rounded-pill px-4">Update Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.toggle-pass').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var inp = document.getElementById(btn.getAttribute('data-target'));
        if (!inp) return;
        inp.type = inp.type === 'password' ? 'text' : 'password';
    });
});
document.querySelectorAll('.btn-reset-pass').forEach(function (btn) {
    btn.addEventListener('click', function () {
        document.getElementById('rpUid').value = btn.getAttribute('data-uid');
        document.getElementById('rpName').textContent = btn.getAttribute('data-name');
    });
});
</script>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
