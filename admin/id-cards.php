<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
$adminUser = require_permission('id_cards');

$pdo = db();

$search = clean_str($_GET['q'] ?? '', 100);
$typeF = in_array($_GET['type'] ?? '', ['employee', 'director'], true) ? $_GET['type'] : '';
$statusF = in_array($_GET['status'] ?? '', ['active', 'revoked', 'expired'], true) ? $_GET['status'] : '';

$where = ['1=1'];
$params = [];
if ($search !== '') {
    $where[] = '(c.card_number LIKE ? OR COALESCE(e.full_name, dir.full_name) LIKE ? OR COALESCE(e.emp_code, dir.director_code) LIKE ?)';
    $like = "%$search%";
    array_push($params, $like, $like, $like);
}
if ($typeF !== '') {
    $where[] = 'c.holder_type = ?';
    $params[] = $typeF;
}
if ($statusF !== '') {
    $where[] = 'c.status = ?';
    $params[] = $statusF;
}
$whereSql = implode(' AND ', $where);

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $exp = $pdo->prepare(
        "SELECT c.card_number, c.holder_type, COALESCE(e.emp_code, dir.director_code) AS holder_code,
                COALESCE(e.full_name, dir.full_name) AS holder_name, COALESCE(e.designation, dir.designation) AS holder_role,
                c.issue_date, c.expiry_date, c.status, c.revoke_reason
         FROM id_cards c
         LEFT JOIN employees e ON c.holder_type='employee' AND e.id=c.holder_id
         LEFT JOIN directors dir ON c.holder_type='director' AND dir.id=c.holder_id
         WHERE $whereSql ORDER BY c.id DESC"
    );
    $exp->execute($params);
    audit_log('id_cards_exported', 'id_card');
    admin_export_csv(
        'id_cards_' . date('Ymd') . '.csv',
        ['Card Number', 'Holder Type', 'Holder ID', 'Holder Name', 'Designation', 'Issue Date', 'Expiry Date', 'Status', 'Revoke Reason'],
        array_map('array_values', $exp->fetchAll())
    );
}

$adminActive = 'id_cards';
$adminHeading = 'Smart ID Cards Registry';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'issue') {
        $holderType = ($_POST['holder_type'] ?? 'employee') === 'director' ? 'director' : 'employee';
        $holderId = $holderType === 'director' ? (int)($_POST['director_id'] ?? 0) : (int)($_POST['employee_id'] ?? 0);
        $expiry = clean_str($_POST['expiry_date'] ?? '', 20) ?: null;
        if ($holderId > 0) {
            $prefix = $holderType === 'director' ? 'BWF-DIR-' : 'BWF-EMP-';
            $cardNo = $prefix . date('Y') . '-' . random_int(1000, 9999);
            $qr = generate_qr_token(16);
            $pdo->prepare(
                'INSERT INTO id_cards (holder_type, holder_id, card_number, qr_token, issue_date, expiry_date, status, issued_by)
                 VALUES (?, ?, ?, ?, CURDATE(), ?, "active", ?)'
            )->execute([$holderType, $holderId, $cardNo, $qr, $expiry, (int)$adminUser['id']]);
            $vType = $holderType === 'director' ? 'director_id' : 'employee_id';
            $pdo->prepare('INSERT INTO verification_history (entity_type, entity_ref, action, new_status, notes, performed_by) VALUES (?, ?, "issued", "active", "Smart ID card issued", ?)')
                ->execute([$vType, $cardNo, (int)$adminUser['id']]);
            if ($holderType === 'employee') {
                record_employee_history($holderId, 'id_card_issued', 'Smart ID Card issued: ' . $cardNo);
            }
            audit_log('id_card_issued', 'id_card', $cardNo, ['holder_type' => $holderType, 'holder_id' => $holderId]);
            flash_set('success', 'Smart ID card issued: ' . $cardNo);
        } else {
            flash_set('danger', 'Please select a valid employee or director.');
        }
    } elseif ($action === 'revoke') {
        $id = (int)($_POST['id'] ?? 0);
        $reason = clean_str($_POST['revoke_reason'] ?? 'Revoked by Admin', 255) ?: 'Revoked by Admin';
        $st = $pdo->prepare('SELECT card_number, holder_type, holder_id, status FROM id_cards WHERE id = ? LIMIT 1');
        $st->execute([$id]);
        if ($row = $st->fetch()) {
            $pdo->prepare('UPDATE id_cards SET status = "revoked", revoke_reason = ?, revoked_by = ?, revoked_at = NOW() WHERE id = ?')
                ->execute([$reason, (int)$adminUser['id'], $id]);
            $vType = $row['holder_type'] === 'director' ? 'director_id' : 'employee_id';
            $pdo->prepare('INSERT INTO verification_history (entity_type, entity_ref, action, previous_status, new_status, notes, performed_by) VALUES (?, ?, "revoked", ?, "revoked", ?, ?)')
                ->execute([$vType, $row['card_number'], $row['status'], $reason, (int)$adminUser['id']]);
            audit_log('id_card_revoked', 'id_card', $row['card_number'], ['reason' => $reason]);
            flash_set('success', 'ID card revoked: ' . $row['card_number']);
        }
    } elseif ($action === 'reactivate') {
        $id = (int)($_POST['id'] ?? 0);
        $st = $pdo->prepare('SELECT card_number, holder_type, status FROM id_cards WHERE id = ? LIMIT 1');
        $st->execute([$id]);
        if ($row = $st->fetch()) {
            $pdo->prepare('UPDATE id_cards SET status = "active", revoke_reason = NULL, revoked_by = NULL, revoked_at = NULL WHERE id = ?')->execute([$id]);
            $vType = $row['holder_type'] === 'director' ? 'director_id' : 'employee_id';
            $pdo->prepare('INSERT INTO verification_history (entity_type, entity_ref, action, previous_status, new_status, notes, performed_by) VALUES (?, ?, "reactivated", ?, "active", "ID card reactivated", ?)')
                ->execute([$vType, $row['card_number'], $row['status'], (int)$adminUser['id']]);
            audit_log('id_card_reactivated', 'id_card', $row['card_number']);
            flash_set('success', 'ID card reactivated: ' . $row['card_number']);
        }
    } elseif ($action === 'regenerate_qr') {
        $id = (int)($_POST['id'] ?? 0);
        $st = $pdo->prepare('SELECT card_number, holder_type, status FROM id_cards WHERE id = ? LIMIT 1');
        $st->execute([$id]);
        if ($row = $st->fetch()) {
            $newQr = generate_qr_token(16);
            $pdo->prepare('UPDATE id_cards SET qr_token = ? WHERE id = ?')->execute([$newQr, $id]);
            $vType = $row['holder_type'] === 'director' ? 'director_id' : 'employee_id';
            $pdo->prepare('INSERT INTO verification_history (entity_type, entity_ref, action, previous_status, new_status, notes, performed_by) VALUES (?, ?, "qr_regenerated", ?, ?, "QR token regenerated", ?)')
                ->execute([$vType, $row['card_number'], $row['status'], $row['status'], (int)$adminUser['id']]);
            audit_log('id_card_qr_regenerated', 'id_card', $row['card_number']);
            flash_set('success', 'QR token regenerated for ' . $row['card_number']);
        }
    }
    header('Location: id-cards.php');
    exit;
}

$page = isset($_GET['page']) && ctype_digit((string)$_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 10;

$cntStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM id_cards c
     LEFT JOIN employees e ON c.holder_type='employee' AND e.id=c.holder_id
     LEFT JOIN directors dir ON c.holder_type='director' AND dir.id=c.holder_id
     WHERE $whereSql"
);
$cntStmt->execute($params);
$total = (int)$cntStmt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    "SELECT c.*, COALESCE(e.full_name, dir.full_name) AS holder_name,
            COALESCE(e.designation, dir.designation) AS holder_role,
            COALESCE(e.emp_code, dir.director_code) AS holder_code
     FROM id_cards c
     LEFT JOIN employees e ON c.holder_type='employee' AND e.id=c.holder_id
     LEFT JOIN directors dir ON c.holder_type='director' AND dir.id=c.holder_id
     WHERE $whereSql
     ORDER BY c.id DESC LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$cards = $stmt->fetchAll();

$employees = $pdo->query("SELECT id, emp_code, full_name FROM employees WHERE status='active' ORDER BY full_name ASC")->fetchAll();
$directors = $pdo->query("SELECT id, director_code, full_name FROM directors WHERE status='active' ORDER BY display_order ASC")->fetchAll();

// KPI Stats
$kpiTotal = (int)$pdo->query('SELECT COUNT(*) FROM id_cards')->fetchColumn();
$kpiActive = (int)$pdo->query("SELECT COUNT(*) FROM id_cards WHERE status='active'")->fetchColumn();
$kpiEmp = (int)$pdo->query("SELECT COUNT(*) FROM id_cards WHERE holder_type='employee'")->fetchColumn();
$kpiDir = (int)$pdo->query("SELECT COUNT(*) FROM id_cards WHERE holder_type='director'")->fetchColumn();

$exportQuery = http_build_query(array_filter(['export' => 'csv', 'q' => $search, 'type' => $typeF, 'status' => $statusF]));

require_once __DIR__ . '/includes/layout_top.php';
?>

<!-- KPI Row -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0d6efd;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Total Smart IDs</div><div class="fs-3 fw-bold text-dark lh-1"><?php echo $kpiTotal; ?></div></div>
                <span class="erp-kpi-icon bg-primary-subtle text-primary"><i class="fa-solid fa-id-card"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#198754;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Active Credentials</div><div class="fs-3 fw-bold text-success lh-1"><?php echo $kpiActive; ?></div></div>
                <span class="erp-kpi-icon bg-success-subtle text-success"><i class="fa-solid fa-shield-check"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#f59e0b;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Director IDs</div><div class="fs-3 fw-bold text-dark lh-1"><?php echo $kpiDir; ?></div></div>
                <span class="erp-kpi-icon bg-warning-subtle text-warning"><i class="fa-solid fa-user-tie"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0dcaf0;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Employee IDs</div><div class="fs-3 fw-bold text-dark lh-1"><?php echo $kpiEmp; ?></div></div>
                <span class="erp-kpi-icon bg-info-subtle text-info"><i class="fa-solid fa-users"></i></span>
            </div>
        </div>
    </div>
</div>

<!-- Full-Width Smart ID Cards Registry -->
<div class="card border-0 shadow-sm rounded-4 p-3 p-md-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold mb-0">Issued Smart ID Cards (<?php echo $total; ?>)</h2>
            <small class="text-muted">Print, export PDF, regenerate QR, or revoke tech-era credentials</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="id-cards.php?<?php echo e($exportQuery); ?>" class="btn btn-sm btn-outline-success rounded-pill px-3"><i class="fa-solid fa-file-excel me-1"></i> Export CSV</a>
            <button type="button" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#issueIdCardModal">
                <i class="fa-solid fa-plus me-1"></i> Issue Smart ID Card
            </button>
        </div>
    </div>

    <form method="GET" class="row g-2 mb-3 bg-light p-2 rounded-3">
        <div class="col-md-5">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                <input type="text" name="q" class="form-control" placeholder="Search card no, name, ID..." value="<?php echo e($search); ?>">
            </div>
        </div>
        <div class="col-md-2">
            <select name="type" class="form-select form-select-sm">
                <option value="">All Types</option>
                <option value="employee" <?php echo $typeF==='employee'?'selected':''; ?>>Employee</option>
                <option value="director" <?php echo $typeF==='director'?'selected':''; ?>>Director</option>
            </select>
        </div>
        <div class="col-md-2">
            <select name="status" class="form-select form-select-sm">
                <option value="">All Status</option>
                <option value="active" <?php echo $statusF==='active'?'selected':''; ?>>Active</option>
                <option value="revoked" <?php echo $statusF==='revoked'?'selected':''; ?>>Revoked</option>
                <option value="expired" <?php echo $statusF==='expired'?'selected':''; ?>>Expired</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-1">
            <button class="btn btn-sm btn-success w-100 fw-semibold" type="submit">Filter</button>
            <?php if ($search !== '' || $typeF !== '' || $statusF !== ''): ?>
                <a href="id-cards.php" class="btn btn-sm btn-outline-secondary">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if (empty($cards)): ?>
        <div class="text-center py-5">
            <div class="text-muted mb-2"><i class="fa-solid fa-id-card fa-2x"></i></div>
            <h3 class="h6 fw-bold mb-1">No ID Cards Found</h3>
            <p class="small text-muted mb-3">Generate a Smart ID card with cryptographic QR verification.</p>
            <button type="button" class="btn btn-sm btn-success rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#issueIdCardModal">
                <i class="fa-solid fa-plus me-1"></i> Issue Smart ID Card
            </button>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-uppercase text-muted">
                    <tr><th>Card No &amp; Type</th><th>Holder</th><th>Validity</th><th>Status</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($cards as $c): ?>
                        <tr>
                            <td class="small">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="rounded-2 p-2 <?php echo $c['holder_type']==='director' ? 'bg-warning-subtle text-warning' : 'bg-info-subtle text-info'; ?> flex-shrink-0"><i class="fa-solid fa-id-card"></i></span>
                                    <div>
                                        <div class="fw-bold text-dark font-monospace"><?php echo e($c['card_number']); ?></div>
                                        <span class="badge bg-light text-dark border"><?php echo e(ucfirst($c['holder_type'])); ?></span>
                                    </div>
                                </div>
                            </td>
                            <td class="small">
                                <div class="fw-semibold text-dark"><?php echo e($c['holder_name'] ?: 'Unknown'); ?></div>
                                <div class="text-muted"><?php echo e(($c['holder_code'] ? $c['holder_code'] . ' &middot; ' : '') . ($c['holder_role'] ?: '')); ?></div>
                            </td>
                            <td class="small">
                                <div>Issued: <?php echo e(date('d M Y', strtotime($c['issue_date']))); ?></div>
                                <span class="text-muted">Exp: <?php echo $c['expiry_date'] ? e(date('d M Y', strtotime($c['expiry_date']))) : 'Ongoing'; ?></span>
                            </td>
                            <td class="small">
                                <span class="badge bg-<?php echo $c['status']==='active'?'success':'danger'; ?>"><?php echo e(ucfirst($c['status'])); ?></span>
                                <?php if ($c['status'] === 'revoked' && !empty($c['revoke_reason'])): ?>
                                    <div class="text-danger" style="font-size:0.72rem;"><?php echo e($c['revoke_reason']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                    <a href="../verify/?t=<?php echo urlencode($c['qr_token']); ?>" target="_blank" class="btn btn-sm btn-outline-secondary py-0 px-2" title="Verify QR"><i class="fa-solid fa-qrcode"></i></a>
                                    <a href="print-id-card.php?id=<?php echo (int)$c['id']; ?>" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2">Print</a>
                                    <a href="print-id-card.php?id=<?php echo (int)$c['id']; ?>&pdf=1" class="btn btn-sm btn-outline-success py-0 px-2">PDF</a>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Regenerate QR token for <?php echo e($c['card_number']); ?>? Previous QR link will stop working.');">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="action" value="regenerate_qr">
                                        <input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>">
                                        <button class="btn btn-sm btn-outline-dark py-0 px-2" type="submit" title="Regenerate QR"><i class="fa-solid fa-rotate"></i></button>
                                    </form>
                                    <?php if ($c['status'] === 'active'): ?>
                                        <button type="button"
                                                class="btn btn-sm btn-outline-danger py-0 px-2 btn-revoke-card"
                                                data-bs-toggle="modal"
                                                data-bs-target="#revokeCardModal"
                                                data-id="<?php echo (int)$c['id']; ?>"
                                                data-no="<?php echo e($c['card_number']); ?>">
                                            Revoke
                                        </button>
                                    <?php else: ?>
                                        <form method="POST" class="d-inline">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="reactivate">
                                            <input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>">
                                            <button class="btn btn-sm btn-outline-success py-0 px-2" type="submit">Activate</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav class="mt-3"><ul class="pagination pagination-sm justify-content-center mb-0">
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <li class="page-item <?php echo $p === $page ? 'active' : ''; ?>">
                        <a class="page-link" href="id-cards.php?<?php echo e(http_build_query(['q' => $search, 'type' => $typeF, 'status' => $statusF, 'page' => $p])); ?>"><?php echo $p; ?></a>
                    </li>
                <?php endfor; ?>
            </ul></nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Issue Smart ID Card Modal -->
<div class="modal fade" id="issueIdCardModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold"><i class="fa-solid fa-id-card-clip text-success me-2"></i>Issue Smart QR ID Card</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="issue">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Holder Type</label>
                        <select name="holder_type" id="idHolderType" class="form-select form-select-sm" onchange="toggleHolderSelect()">
                            <option value="director" <?php echo empty($employees) ? 'selected' : ''; ?>>Director</option>
                            <option value="employee" <?php echo !empty($employees) ? 'selected' : ''; ?>>Employee</option>
                        </select>
                    </div>
                    <div class="mb-3 <?php echo empty($employees) ? 'd-none' : ''; ?>" id="empSelWrap">
                        <label class="form-label small fw-bold">Select Employee</label>
                        <?php if (empty($employees)): ?>
                            <div class="small text-muted bg-light p-2 rounded">No active employees. <a href="employees.php">Add an employee</a> first.</div>
                        <?php else: ?>
                            <select name="employee_id" class="form-select form-select-sm">
                                <?php foreach ($employees as $emp): ?>
                                    <option value="<?php echo (int)$emp['id']; ?>"><?php echo e($emp['emp_code'] . ' — ' . $emp['full_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                    </div>
                    <div class="mb-3 <?php echo !empty($employees) ? 'd-none' : ''; ?>" id="dirSelWrap">
                        <label class="form-label small fw-bold">Select Director</label>
                        <?php if (empty($directors)): ?>
                            <div class="small text-muted bg-light p-2 rounded">No active directors found.</div>
                        <?php else: ?>
                            <select name="director_id" class="form-select form-select-sm">
                                <?php foreach ($directors as $dir): ?>
                                    <option value="<?php echo (int)$dir['id']; ?>"><?php echo e($dir['director_code'] . ' — ' . $dir['full_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                    </div>
                    <div class="mb-1">
                        <label class="form-label small fw-bold">Expiry Date (Optional)</label>
                        <input type="date" name="expiry_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d', strtotime('+1 year')); ?>">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-sm btn-success fw-bold rounded-pill px-4" type="submit"><i class="fa-solid fa-plus me-1"></i>Generate Smart ID Card</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Revoke Card Modal -->
<div class="modal fade" id="revokeCardModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold text-danger">Revoke Smart ID Card</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="revoke">
                    <input type="hidden" name="id" id="revokeCardId" value="">
                    <p class="small text-muted mb-2">Revoking ID card <strong id="revokeCardNo" class="text-dark"></strong> will immediately mark its QR verification as <strong>REVOKED</strong>.</p>
                    <label class="form-label small fw-bold">Reason for Revocation *</label>
                    <input type="text" name="revoke_reason" class="form-control form-control-sm" required placeholder="e.g. Lost card / replaced / employee separated">
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-danger fw-bold rounded-pill px-4">Revoke Card</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleHolderSelect() {
    var v = document.getElementById('idHolderType').value;
    document.getElementById('empSelWrap').classList.toggle('d-none', v !== 'employee');
    document.getElementById('dirSelWrap').classList.toggle('d-none', v !== 'director');
}
document.querySelectorAll('.btn-revoke-card').forEach(function (btn) {
    btn.addEventListener('click', function () {
        document.getElementById('revokeCardId').value = btn.getAttribute('data-id');
        document.getElementById('revokeCardNo').textContent = btn.getAttribute('data-no');
    });
});
</script>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
