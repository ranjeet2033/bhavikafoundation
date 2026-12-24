<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
$adminUser = require_permission('relieving_letters');

$pdo = db();

$search = clean_str($_GET['q'] ?? '', 100);
$statusF = in_array($_GET['status'] ?? '', ['issued', 'inactive', 'revoked'], true) ? $_GET['status'] : '';

$where = ['1=1'];
$params = [];
if ($search !== '') {
    $where[] = '(rl.letter_no LIKE ? OR e.full_name LIKE ? OR e.emp_code LIKE ? OR rl.designation LIKE ?)';
    $like = "%$search%";
    array_push($params, $like, $like, $like, $like);
}
if ($statusF !== '') {
    $where[] = 'rl.status = ?';
    $params[] = $statusF;
}
$whereSql = implode(' AND ', $where);

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $exp = $pdo->prepare(
        "SELECT rl.letter_no, e.emp_code, e.full_name, rl.designation, rl.department_name, rl.joining_date, rl.last_working_date, rl.authorized_signatory, rl.issued_at, rl.status, rl.revoke_reason
         FROM relieving_letters rl INNER JOIN employees e ON e.id=rl.employee_id
         WHERE $whereSql ORDER BY rl.id DESC"
    );
    $exp->execute($params);
    audit_log('relieving_letters_exported', 'relieving_letter');
    admin_export_csv(
        'relieving_letters_' . date('Ymd') . '.csv',
        ['Letter No', 'Emp Code', 'Employee Name', 'Designation', 'Department', 'Joining Date', 'Last Working Date', 'Authorized Approval', 'Issued Date', 'Status', 'Revoke Reason'],
        array_map('array_values', $exp->fetchAll())
    );
}

$adminActive = 'relieving_letters';
$adminHeading = 'Relieving Letters';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'issue') {
        $empId = (int)($_POST['employee_id'] ?? 0);
        $emp = $pdo->prepare('SELECT e.*, d.name AS dept_name FROM employees e LEFT JOIN departments d ON d.id=e.department_id WHERE e.id = ? LIMIT 1');
        $emp->execute([$empId]);
        if ($eRow = $emp->fetch()) {
            $joinDate = clean_str($_POST['joining_date'] ?? '', 20) ?: $eRow['joining_date'];
            $lastDate = clean_str($_POST['last_working_date'] ?? date('Y-m-d'), 20) ?: date('Y-m-d');
            if (strtotime($lastDate) < strtotime($joinDate)) {
                flash_set('danger', 'Last working date cannot be earlier than joining date.');
                header('Location: relieving-letters.php');
                exit;
            }
            $letterNo = 'BWF/REL/' . date('Y') . '/' . strtoupper(bin2hex(random_bytes(2))) . random_int(10, 99);
            $qr = generate_qr_token(16);
            $desig = clean_str($_POST['designation'] ?? '', 120) ?: $eRow['designation'];
            $deptName = clean_str($_POST['department_name'] ?? '', 120) ?: ($eRow['dept_name'] ?: 'Operations');
            $signatory = clean_str($_POST['authorized_signatory'] ?? 'Babita Singh (Director)', 120);
            $remarks = clean_str($_POST['remarks'] ?? 'All organizational handovers and clearances have been completed satisfactorily.', 1000);
            $markInactive = !empty($_POST['mark_inactive']);

            $pdo->beginTransaction();
            $pdo->prepare(
                'INSERT INTO relieving_letters (employee_id, letter_no, designation, department_name, joining_date, last_working_date, authorized_signatory, remarks, qr_token, status, issued_by, issued_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "issued", ?, CURDATE())'
            )->execute([$empId, $letterNo, $desig, $deptName, $joinDate, $lastDate, $signatory, $remarks, $qr, (int)$adminUser['id']]);
            if ($markInactive) {
                $pdo->prepare('UPDATE employees SET relieving_date = ?, status = "inactive", deactivated_at = NOW(), deactivated_reason = ?, updated_by = ? WHERE id = ?')
                    ->execute([$lastDate, 'Relieved (' . $letterNo . ')', (int)$adminUser['id'], $empId]);
            } else {
                $pdo->prepare('UPDATE employees SET relieving_date = ?, updated_by = ? WHERE id = ?')
                    ->execute([$lastDate, (int)$adminUser['id'], $empId]);
            }
            $pdo->prepare('INSERT INTO verification_history (entity_type, entity_ref, action, new_status, notes, performed_by) VALUES ("relieving_letter", ?, "issued", "issued", ?, ?)')
                ->execute([$letterNo, 'Relieving letter issued to ' . $eRow['full_name'], (int)$adminUser['id']]);
            $pdo->commit();

            record_employee_history($empId, 'relieving_issued', 'Relieving Letter issued: ' . $letterNo, ['last_working_date' => $lastDate]);
            audit_log('relieving_letter_issued', 'relieving_letter', $letterNo, ['employee_id' => $empId]);
            flash_set('success', 'Relieving Letter issued: ' . $letterNo);
        } else {
            flash_set('danger', 'Selected employee was not found.');
        }
    } elseif ($action === 'revoke') {
        $id = (int)($_POST['id'] ?? 0);
        $reason = clean_str($_POST['revoke_reason'] ?? 'Revoked by HR', 255) ?: 'Revoked by HR';
        $st = $pdo->prepare('SELECT employee_id, letter_no, status FROM relieving_letters WHERE id = ? LIMIT 1');
        $st->execute([$id]);
        if ($row = $st->fetch()) {
            $pdo->prepare('UPDATE relieving_letters SET status="revoked", revoke_reason=?, revoked_by=?, revoked_at=NOW() WHERE id=?')
                ->execute([$reason, (int)$adminUser['id'], $id]);
            $pdo->prepare('INSERT INTO verification_history (entity_type, entity_ref, action, previous_status, new_status, notes, performed_by) VALUES ("relieving_letter", ?, "revoked", ?, "revoked", ?, ?)')
                ->execute([$row['letter_no'], $row['status'], $reason, (int)$adminUser['id']]);
            record_employee_history((int)$row['employee_id'], 'letter_revoked', 'Relieving Letter revoked: ' . $row['letter_no'] . ' (' . $reason . ')');
            audit_log('relieving_letter_revoked', 'relieving_letter', $row['letter_no'], ['reason' => $reason]);
            flash_set('success', 'Relieving Letter revoked.');
        }
    }
    header('Location: relieving-letters.php');
    exit;
}

$page = isset($_GET['page']) && ctype_digit((string)$_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 10;

$cnt = $pdo->prepare("SELECT COUNT(*) FROM relieving_letters rl INNER JOIN employees e ON e.id=rl.employee_id WHERE $whereSql");
$cnt->execute($params);
$total = (int)$cnt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare("SELECT rl.*, e.full_name, e.emp_code FROM relieving_letters rl INNER JOIN employees e ON e.id=rl.employee_id WHERE $whereSql ORDER BY rl.id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$letters = $stmt->fetchAll();
$employees = $pdo->query('SELECT e.id, e.emp_code, e.full_name, e.designation, e.joining_date, d.name AS dept_name FROM employees e LEFT JOIN departments d ON d.id=e.department_id ORDER BY e.full_name ASC')->fetchAll();

$kpiTotal = (int)$pdo->query('SELECT COUNT(*) FROM relieving_letters')->fetchColumn();
$kpiIssued = (int)$pdo->query("SELECT COUNT(*) FROM relieving_letters WHERE status='issued'")->fetchColumn();
$kpiRevoked = (int)$pdo->query("SELECT COUNT(*) FROM relieving_letters WHERE status='revoked'")->fetchColumn();
$kpiMonth = (int)$pdo->query("SELECT COUNT(*) FROM relieving_letters WHERE DATE_FORMAT(issued_at, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')")->fetchColumn();

$exportQuery = http_build_query(array_filter(['export' => 'csv', 'q' => $search, 'status' => $statusF]));

require_once __DIR__ . '/includes/layout_top.php';
?>

<style>
.ltr-kpi { border: 1px solid #e6ece8; border-top: 3px solid #14532D; transition: transform .18s ease, box-shadow .18s ease; }
.ltr-kpi:hover { transform: translateY(-2px); box-shadow: 0 10px 22px rgba(20,83,45,.08) !important; }
.ltr-kpi-icon { width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; }
</style>

<!-- KPI Row -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card ltr-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#64748b;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Total Relieving Letters</div><div class="fs-3 fw-bold text-dark lh-1"><?php echo $kpiTotal; ?></div></div>
                <span class="ltr-kpi-icon bg-secondary-subtle text-secondary"><i class="fa-solid fa-file-export"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card ltr-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#198754;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Active / Issued</div><div class="fs-3 fw-bold text-success lh-1"><?php echo $kpiIssued; ?></div></div>
                <span class="ltr-kpi-icon bg-success-subtle text-success"><i class="fa-solid fa-circle-check"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card ltr-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0dcaf0;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Issued This Month</div><div class="fs-3 fw-bold text-dark lh-1"><?php echo $kpiMonth; ?></div></div>
                <span class="ltr-kpi-icon bg-info-subtle text-info"><i class="fa-regular fa-calendar-check"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card ltr-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#dc3545;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Revoked</div><div class="fs-3 fw-bold text-danger lh-1"><?php echo $kpiRevoked; ?></div></div>
                <span class="ltr-kpi-icon bg-danger-subtle text-danger"><i class="fa-solid fa-ban"></i></span>
            </div>
        </div>
    </div>
</div>

<!-- Full-Width Relieving Letters Registry -->
<div class="card border-0 shadow-sm rounded-4 p-3 p-md-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold mb-0">Issued Relieving Letters (<?php echo $total; ?>)</h2>
            <small class="text-muted">Exit clearance records linked to /verify/ registry</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="relieving-letters.php?<?php echo e($exportQuery); ?>" class="btn btn-sm btn-outline-success rounded-pill px-3"><i class="fa-solid fa-file-excel me-1"></i> Export CSV</a>
            <button type="button" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#issueRelModal">
                <i class="fa-solid fa-plus me-1"></i> Issue Relieving Letter
            </button>
        </div>
    </div>

    <form method="GET" class="row g-2 mb-3 bg-light p-2 rounded-3">
        <div class="col-md-6">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                <input type="text" name="q" class="form-control" placeholder="Search letter no, employee, role..." value="<?php echo e($search); ?>">
            </div>
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select form-select-sm">
                <option value="">All Status</option>
                <option value="issued" <?php echo $statusF==='issued'?'selected':''; ?>>Issued</option>
                <option value="revoked" <?php echo $statusF==='revoked'?'selected':''; ?>>Revoked</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-1">
            <button class="btn btn-sm btn-success w-100 fw-semibold" type="submit">Filter</button>
            <?php if ($search !== '' || $statusF !== ''): ?>
                <a href="relieving-letters.php" class="btn btn-sm btn-outline-secondary">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if (empty($letters)): ?>
        <div class="text-center py-5">
            <div class="text-muted mb-2"><i class="fa-solid fa-file-export fa-2x"></i></div>
            <h3 class="h6 fw-bold mb-1">No Relieving Letters Found</h3>
            <p class="small text-muted mb-3">Generate an official exit clearance &amp; relieving letter for an employee.</p>
            <button type="button" class="btn btn-sm btn-success rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#issueRelModal">
                <i class="fa-solid fa-plus me-1"></i> Issue Relieving Letter
            </button>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-uppercase text-muted">
                    <tr><th>Letter No &amp; Date</th><th>Employee &amp; Role</th><th>Last Working Day</th><th>Status</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($letters as $rl): ?>
                        <tr>
                            <td class="small">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="rounded-2 p-2 bg-secondary-subtle text-secondary flex-shrink-0"><i class="fa-solid fa-file-export"></i></span>
                                    <div>
                                        <div class="fw-bold text-dark font-monospace"><?php echo e($rl['letter_no']); ?></div>
                                        <span class="text-muted"><?php echo e(date('d M Y', strtotime($rl['issued_at']))); ?></span>
                                    </div>
                                </div>
                            </td>
                            <td class="small">
                                <a href="employee-profile.php?id=<?php echo (int)$rl['employee_id']; ?>" class="fw-semibold text-dark text-decoration-none"><?php echo e($rl['full_name']); ?></a>
                                <div class="text-muted"><?php echo e($rl['designation']); ?> &bull; <?php echo e($rl['department_name']); ?></div>
                            </td>
                            <td class="small">
                                <div><?php echo e(date('d M Y', strtotime($rl['last_working_date']))); ?></div>
                                <span class="text-muted">Joined: <?php echo e(date('d M Y', strtotime($rl['joining_date']))); ?></span>
                            </td>
                            <td class="small">
                                <span class="badge bg-<?php echo $rl['status']==='issued'?'success':'danger'; ?>"><?php echo e(ucfirst($rl['status'])); ?></span>
                                <?php if ($rl['status'] === 'revoked' && !empty($rl['revoke_reason'])): ?>
                                    <div class="text-danger" style="font-size:0.72rem;"><?php echo e($rl['revoke_reason']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                    <a href="../verify/?t=<?php echo urlencode($rl['qr_token']); ?>" target="_blank" class="btn btn-sm btn-outline-secondary py-0 px-2" title="Verify QR"><i class="fa-solid fa-qrcode"></i></a>
                                    <a href="print-relieving.php?id=<?php echo (int)$rl['id']; ?>" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2">Print</a>
                                    <a href="print-relieving.php?id=<?php echo (int)$rl['id']; ?>&pdf=1" class="btn btn-sm btn-outline-success py-0 px-2">PDF</a>
                                    <?php if ($rl['status'] === 'issued'): ?>
                                        <button type="button"
                                                class="btn btn-sm btn-outline-danger py-0 px-2 btn-revoke-rel"
                                                data-bs-toggle="modal"
                                                data-bs-target="#revokeRelModal"
                                                data-id="<?php echo (int)$rl['id']; ?>"
                                                data-no="<?php echo e($rl['letter_no']); ?>">
                                            Revoke
                                        </button>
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
                        <a class="page-link" href="relieving-letters.php?<?php echo e(http_build_query(['q' => $search, 'status' => $statusF, 'page' => $p])); ?>"><?php echo $p; ?></a>
                    </li>
                <?php endfor; ?>
            </ul></nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Issue Relieving Letter Modal -->
<div class="modal fade" id="issueRelModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold"><i class="fa-solid fa-file-export text-success me-2"></i>Generate Relieving Letter</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <?php if (empty($employees)): ?>
                <div class="modal-body">
                    <div class="alert alert-warning small mb-0">No employees found. Add an employee in <a href="employees.php" class="fw-bold">Employees</a> first.</div>
                </div>
            <?php else: ?>
                <form method="POST" id="relGenForm">
                    <div class="modal-body">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="issue">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Employee *</label>
                                <select name="employee_id" id="relEmp" class="form-select form-select-sm" required onchange="fillRelDefaults()">
                                    <?php foreach ($employees as $emp): ?>
                                        <option value="<?php echo (int)$emp['id']; ?>"
                                            data-name="<?php echo e($emp['full_name']); ?>"
                                            data-code="<?php echo e($emp['emp_code']); ?>"
                                            data-desig="<?php echo e($emp['designation']); ?>"
                                            data-dept="<?php echo e($emp['dept_name'] ?: 'Operations'); ?>"
                                            data-join="<?php echo e($emp['joining_date']); ?>">
                                            <?php echo e($emp['emp_code'] . ' — ' . $emp['full_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6"><label class="form-label small fw-bold">Authorized Approval *</label><input type="text" name="authorized_signatory" id="relSig" class="form-control form-control-sm" value="Babita Singh (Director)" required></div>
                            <div class="col-md-6"><label class="form-label small fw-bold">Designation *</label><input type="text" name="designation" id="relDesig" class="form-control form-control-sm" required></div>
                            <div class="col-md-6"><label class="form-label small fw-bold">Department *</label><input type="text" name="department_name" id="relDept" class="form-control form-control-sm" required></div>
                            <div class="col-md-6"><label class="form-label small fw-bold">Joining Date *</label><input type="date" name="joining_date" id="relJoin" class="form-control form-control-sm" required></div>
                            <div class="col-md-6"><label class="form-label small fw-bold">Last Working Date *</label><input type="date" name="last_working_date" id="relLast" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>" required></div>
                            <div class="col-12"><label class="form-label small fw-bold">Clearance Remarks</label><textarea name="remarks" id="relRemarks" rows="2" class="form-control form-control-sm">All organizational handovers and clearances have been completed satisfactorily.</textarea></div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="mark_inactive" value="1" id="relMarkInactive" checked>
                                    <label class="form-check-label small text-muted" for="relMarkInactive">Mark employee status as Inactive upon issuance</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold" onclick="previewRel()"><i class="fa-regular fa-eye me-1"></i>Preview</button>
                        <button class="btn btn-sm btn-success rounded-pill px-4 fw-bold" type="submit"><i class="fa-solid fa-check me-1"></i>Issue Letter</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Preview Modal -->
<div class="modal fade" id="relPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4 overflow-hidden">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title h6 fw-bold">Relieving Letter Preview (Draft)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="relPreviewBody"></div>
            <div class="modal-footer border-0 bg-light">
                <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Back</button>
                <button type="button" class="btn btn-sm btn-success rounded-pill px-4 fw-bold" onclick="document.getElementById('relGenForm').submit();">Confirm &amp; Issue Letter</button>
            </div>
        </div>
    </div>
</div>

<!-- Revoke Relieving Modal -->
<div class="modal fade" id="revokeRelModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold text-danger">Revoke Relieving Letter</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="revoke">
                    <input type="hidden" name="id" id="revokeRelId" value="">
                    <p class="small text-muted mb-2">Revoking letter <strong id="revokeRelNo" class="text-dark"></strong> will mark its QR verification as <strong>REVOKED</strong>.</p>
                    <label class="form-label small fw-bold">Reason for Revocation *</label>
                    <input type="text" name="revoke_reason" class="form-control form-control-sm" required placeholder="e.g. Date correction / withdrawal of resignation">
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-danger fw-bold rounded-pill px-4">Revoke Letter</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function escHtml(str) {
    return String(str || '').replace(/[&<>"']/g, function (m) {
        return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m];
    });
}
function fillRelDefaults() {
    const sel = document.getElementById('relEmp');
    if (!sel || !sel.selectedOptions.length) return;
    const o = sel.selectedOptions[0];
    document.getElementById('relDesig').value = o.dataset.desig || '';
    document.getElementById('relDept').value = o.dataset.dept || '';
    document.getElementById('relJoin').value = o.dataset.join || '';
}
function previewRel() {
    const sel = document.getElementById('relEmp');
    if (!sel || !sel.selectedOptions.length) return;
    const o = sel.selectedOptions[0];
    const remarksEsc = escHtml(document.getElementById('relRemarks').value).replace(/\n/g, '<br>');
    const html = `
        <div class="border-bottom pb-2 mb-3 d-flex justify-content-between align-items-center">
            <div><strong class="text-success">BHAVIKA WELFARE FOUNDATION</strong><div class="small text-muted">Section 8 Company &bull; Official Relieving Letter</div></div>
            <span class="badge bg-warning text-dark">DRAFT PREVIEW</span>
        </div>
        <p class="small">Dear <strong>${escHtml(o.dataset.name)}</strong> (${escHtml(o.dataset.code)}),</p>
        <p class="small">You are hereby relieved from your duties as <strong>${escHtml(document.getElementById('relDesig').value)}</strong> in <strong>${escHtml(document.getElementById('relDept').value)}</strong> effective close of working hours on <strong>${escHtml(document.getElementById('relLast').value)}</strong> (Joining: ${escHtml(document.getElementById('relJoin').value)}).</p>
        <div class="bg-light p-3 rounded-3 small mb-3">${remarksEsc}</div>
        <div class="small"><strong>Authorized Approval:</strong> ${escHtml(document.getElementById('relSig').value)}</div>
    `;
    document.getElementById('relPreviewBody').innerHTML = html;
    new bootstrap.Modal(document.getElementById('relPreviewModal')).show();
}
document.querySelectorAll('.btn-revoke-rel').forEach(function (btn) {
    btn.addEventListener('click', function () {
        document.getElementById('revokeRelId').value = btn.getAttribute('data-id');
        document.getElementById('revokeRelNo').textContent = btn.getAttribute('data-no');
    });
});
document.addEventListener('DOMContentLoaded', fillRelDefaults);
</script>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
