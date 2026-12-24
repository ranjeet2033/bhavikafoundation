<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
$adminUser = require_permission('experience_certificates');

$pdo = db();

$search = clean_str($_GET['q'] ?? '', 100);
$statusF = in_array($_GET['status'] ?? '', ['issued', 'inactive', 'revoked'], true) ? $_GET['status'] : '';

$where = ['1=1'];
$params = [];
if ($search !== '') {
    $where[] = '(ec.certificate_no LIKE ? OR e.full_name LIKE ? OR e.emp_code LIKE ? OR ec.designation LIKE ?)';
    $like = "%$search%";
    array_push($params, $like, $like, $like, $like);
}
if ($statusF !== '') {
    $where[] = 'ec.status = ?';
    $params[] = $statusF;
}
$whereSql = implode(' AND ', $where);

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $exp = $pdo->prepare(
        "SELECT ec.certificate_no, e.emp_code, e.full_name, ec.designation, ec.department_name, ec.joining_date, ec.end_date, ec.authorized_signatory, ec.issued_at, ec.status, ec.revoke_reason
         FROM experience_certificates ec INNER JOIN employees e ON e.id=ec.employee_id
         WHERE $whereSql ORDER BY ec.id DESC"
    );
    $exp->execute($params);
    audit_log('experience_certs_exported', 'experience_certificate');
    admin_export_csv(
        'experience_certificates_' . date('Ymd') . '.csv',
        ['Certificate No', 'Emp Code', 'Employee Name', 'Designation', 'Department', 'From Date', 'To Date', 'Authorized Signatory', 'Issued Date', 'Status', 'Revoke Reason'],
        array_map('array_values', $exp->fetchAll())
    );
}

$adminActive = 'experience_certificates';
$adminHeading = 'Experience Certificates';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'issue') {
        $empId = (int)($_POST['employee_id'] ?? 0);
        $emp = $pdo->prepare('SELECT e.*, d.name AS dept_name FROM employees e LEFT JOIN departments d ON d.id=e.department_id WHERE e.id = ? LIMIT 1');
        $emp->execute([$empId]);
        if ($eRow = $emp->fetch()) {
            $joinDate = clean_str($_POST['joining_date'] ?? '', 20) ?: $eRow['joining_date'];
            $endDate = clean_str($_POST['end_date'] ?? date('Y-m-d'), 20) ?: date('Y-m-d');
            if (strtotime($endDate) < strtotime($joinDate)) {
                flash_set('danger', 'End date cannot be earlier than joining date.');
                header('Location: experience-certificates.php');
                exit;
            }
            $certNo = 'BWF/EXP/' . date('Y') . '/' . strtoupper(bin2hex(random_bytes(2))) . random_int(10, 99);
            $qr = generate_qr_token(16);
            $desig = clean_str($_POST['designation'] ?? '', 120) ?: $eRow['designation'];
            $deptName = clean_str($_POST['department_name'] ?? '', 120) ?: ($eRow['dept_name'] ?: 'Operations');
            $signatory = clean_str($_POST['authorized_signatory'] ?? 'Babita Singh (Director)', 120);
            $remarks = clean_str($_POST['remarks'] ?? 'During this tenure, their conduct and performance were found to be sincere and satisfactory.', 1000);

            $pdo->prepare(
                'INSERT INTO experience_certificates (employee_id, certificate_no, designation, department_name, joining_date, end_date, authorized_signatory, remarks, qr_token, status, issued_by, issued_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "issued", ?, CURDATE())'
            )->execute([$empId, $certNo, $desig, $deptName, $joinDate, $endDate, $signatory, $remarks, $qr, (int)$adminUser['id']]);
            $pdo->prepare('INSERT INTO verification_history (entity_type, entity_ref, action, new_status, notes, performed_by) VALUES ("experience_certificate", ?, "issued", "issued", ?, ?)')
                ->execute([$certNo, 'Experience certificate issued to ' . $eRow['full_name'], (int)$adminUser['id']]);
            record_employee_history($empId, 'experience_issued', 'Experience Certificate issued: ' . $certNo);
            audit_log('experience_cert_issued', 'experience_certificate', $certNo, ['employee_id' => $empId]);
            flash_set('success', 'Experience Certificate issued: ' . $certNo);
        } else {
            flash_set('danger', 'Selected employee was not found.');
        }
    } elseif ($action === 'revoke') {
        $id = (int)($_POST['id'] ?? 0);
        $reason = clean_str($_POST['revoke_reason'] ?? 'Revoked by HR', 255) ?: 'Revoked by HR';
        $st = $pdo->prepare('SELECT employee_id, certificate_no, status FROM experience_certificates WHERE id = ? LIMIT 1');
        $st->execute([$id]);
        if ($row = $st->fetch()) {
            $pdo->prepare('UPDATE experience_certificates SET status="revoked", revoke_reason=?, revoked_by=?, revoked_at=NOW() WHERE id=?')
                ->execute([$reason, (int)$adminUser['id'], $id]);
            $pdo->prepare('INSERT INTO verification_history (entity_type, entity_ref, action, previous_status, new_status, notes, performed_by) VALUES ("experience_certificate", ?, "revoked", ?, "revoked", ?, ?)')
                ->execute([$row['certificate_no'], $row['status'], $reason, (int)$adminUser['id']]);
            record_employee_history((int)$row['employee_id'], 'letter_revoked', 'Experience Certificate revoked: ' . $row['certificate_no'] . ' (' . $reason . ')');
            audit_log('experience_cert_revoked', 'experience_certificate', $row['certificate_no'], ['reason' => $reason]);
            flash_set('success', 'Experience Certificate revoked.');
        }
    }
    header('Location: experience-certificates.php');
    exit;
}

$page = isset($_GET['page']) && ctype_digit((string)$_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 10;

$cnt = $pdo->prepare("SELECT COUNT(*) FROM experience_certificates ec INNER JOIN employees e ON e.id=ec.employee_id WHERE $whereSql");
$cnt->execute($params);
$total = (int)$cnt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare("SELECT ec.*, e.full_name, e.emp_code FROM experience_certificates ec INNER JOIN employees e ON e.id=ec.employee_id WHERE $whereSql ORDER BY ec.id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$certs = $stmt->fetchAll();
$employees = $pdo->query('SELECT e.id, e.emp_code, e.full_name, e.designation, e.joining_date, d.name AS dept_name FROM employees e LEFT JOIN departments d ON d.id=e.department_id ORDER BY e.full_name ASC')->fetchAll();

$kpiTotal = (int)$pdo->query('SELECT COUNT(*) FROM experience_certificates')->fetchColumn();
$kpiIssued = (int)$pdo->query("SELECT COUNT(*) FROM experience_certificates WHERE status='issued'")->fetchColumn();
$kpiRevoked = (int)$pdo->query("SELECT COUNT(*) FROM experience_certificates WHERE status='revoked'")->fetchColumn();
$kpiMonth = (int)$pdo->query("SELECT COUNT(*) FROM experience_certificates WHERE DATE_FORMAT(issued_at, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')")->fetchColumn();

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
        <div class="card ltr-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#f59e0b;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Total Certificates</div><div class="fs-3 fw-bold text-dark lh-1"><?php echo $kpiTotal; ?></div></div>
                <span class="ltr-kpi-icon bg-warning-subtle text-warning"><i class="fa-solid fa-award"></i></span>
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

<!-- Full-Width Experience Certificates Registry -->
<div class="card border-0 shadow-sm rounded-4 p-3 p-md-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold mb-0">Issued Experience Certificates (<?php echo $total; ?>)</h2>
            <small class="text-muted">Tech-era verified digital credentials linked to /verify/ registry</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="experience-certificates.php?<?php echo e($exportQuery); ?>" class="btn btn-sm btn-outline-success rounded-pill px-3"><i class="fa-solid fa-file-excel me-1"></i> Export CSV</a>
            <button type="button" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#issueExpModal">
                <i class="fa-solid fa-plus me-1"></i> Issue Experience Cert
            </button>
        </div>
    </div>

    <form method="GET" class="row g-2 mb-3 bg-light p-2 rounded-3">
        <div class="col-md-6">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                <input type="text" name="q" class="form-control" placeholder="Search certificate no, employee, role..." value="<?php echo e($search); ?>">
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
                <a href="experience-certificates.php" class="btn btn-sm btn-outline-secondary">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if (empty($certs)): ?>
        <div class="text-center py-5">
            <div class="text-muted mb-2"><i class="fa-solid fa-award fa-2x"></i></div>
            <h3 class="h6 fw-bold mb-1">No Experience Certificates Found</h3>
            <p class="small text-muted mb-3">Issue a tech-era QR-verified experience certificate for an employee.</p>
            <button type="button" class="btn btn-sm btn-success rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#issueExpModal">
                <i class="fa-solid fa-plus me-1"></i> Issue Experience Cert
            </button>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-uppercase text-muted">
                    <tr><th>Certificate No &amp; Date</th><th>Employee &amp; Role</th><th>Service Duration</th><th>Status</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($certs as $c): ?>
                        <tr>
                            <td class="small">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="rounded-2 p-2 bg-warning-subtle text-warning flex-shrink-0"><i class="fa-solid fa-award"></i></span>
                                    <div>
                                        <div class="fw-bold text-dark font-monospace"><?php echo e($c['certificate_no']); ?></div>
                                        <span class="text-muted"><?php echo e(date('d M Y', strtotime($c['issued_at']))); ?></span>
                                    </div>
                                </div>
                            </td>
                            <td class="small">
                                <a href="employee-profile.php?id=<?php echo (int)$c['employee_id']; ?>" class="fw-semibold text-dark text-decoration-none"><?php echo e($c['full_name']); ?></a>
                                <div class="text-muted"><?php echo e($c['designation']); ?> &bull; <?php echo e($c['department_name']); ?></div>
                            </td>
                            <td class="small">
                                <div><?php echo e(date('d M Y', strtotime($c['joining_date'])) . ' - ' . date('d M Y', strtotime($c['end_date']))); ?></div>
                                <span class="text-muted"><?php echo e($c['authorized_signatory']); ?></span>
                            </td>
                            <td class="small">
                                <span class="badge bg-<?php echo $c['status']==='issued'?'success':'danger'; ?>"><?php echo e(ucfirst($c['status'])); ?></span>
                                <?php if ($c['status'] === 'revoked' && !empty($c['revoke_reason'])): ?>
                                    <div class="text-danger" style="font-size:0.72rem;"><?php echo e($c['revoke_reason']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                    <a href="../verify/?t=<?php echo urlencode($c['qr_token']); ?>" target="_blank" class="btn btn-sm btn-outline-secondary py-0 px-2" title="Verify QR"><i class="fa-solid fa-qrcode"></i></a>
                                    <a href="print-experience.php?id=<?php echo (int)$c['id']; ?>" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2">Print</a>
                                    <a href="print-experience.php?id=<?php echo (int)$c['id']; ?>&pdf=1" class="btn btn-sm btn-outline-success py-0 px-2">PDF</a>
                                    <?php if ($c['status'] === 'issued'): ?>
                                        <button type="button"
                                                class="btn btn-sm btn-outline-danger py-0 px-2 btn-revoke-exp"
                                                data-bs-toggle="modal"
                                                data-bs-target="#revokeExpModal"
                                                data-id="<?php echo (int)$c['id']; ?>"
                                                data-no="<?php echo e($c['certificate_no']); ?>">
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
                        <a class="page-link" href="experience-certificates.php?<?php echo e(http_build_query(['q' => $search, 'status' => $statusF, 'page' => $p])); ?>"><?php echo $p; ?></a>
                    </li>
                <?php endfor; ?>
            </ul></nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Issue Experience Certificate Modal -->
<div class="modal fade" id="issueExpModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold"><i class="fa-solid fa-award text-success me-2"></i>Generate Experience Certificate</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <?php if (empty($employees)): ?>
                <div class="modal-body">
                    <div class="alert alert-warning small mb-0">No employees found. Add an employee in <a href="employees.php" class="fw-bold">Employees</a> first.</div>
                </div>
            <?php else: ?>
                <form method="POST" id="expGenForm">
                    <div class="modal-body">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="issue">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Employee *</label>
                                <select name="employee_id" id="expEmp" class="form-select form-select-sm" required onchange="fillExpDefaults()">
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
                            <div class="col-md-6"><label class="form-label small fw-bold">Authorized Signatory *</label><input type="text" name="authorized_signatory" id="expSig" class="form-control form-control-sm" value="Babita Singh (Director)" required></div>
                            <div class="col-md-6"><label class="form-label small fw-bold">Designation *</label><input type="text" name="designation" id="expDesig" class="form-control form-control-sm" required></div>
                            <div class="col-md-6"><label class="form-label small fw-bold">Department *</label><input type="text" name="department_name" id="expDept" class="form-control form-control-sm" required></div>
                            <div class="col-md-6"><label class="form-label small fw-bold">From Date *</label><input type="date" name="joining_date" id="expJoin" class="form-control form-control-sm" required></div>
                            <div class="col-md-6"><label class="form-label small fw-bold">To Date *</label><input type="date" name="end_date" id="expEnd" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>" required></div>
                            <div class="col-12"><label class="form-label small fw-bold">Conduct &amp; Performance Remarks</label><textarea name="remarks" id="expRemarks" rows="3" class="form-control form-control-sm">During this tenure, their conduct and performance were found to be sincere and satisfactory.</textarea></div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold" onclick="previewExp()"><i class="fa-regular fa-eye me-1"></i>Preview</button>
                        <button class="btn btn-sm btn-success rounded-pill px-4 fw-bold" type="submit"><i class="fa-solid fa-check me-1"></i>Issue Cert</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Preview Modal -->
<div class="modal fade" id="expPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4 overflow-hidden">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title h6 fw-bold">Experience Certificate Preview (Draft)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="expPreviewBody"></div>
            <div class="modal-footer border-0 bg-light">
                <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Back</button>
                <button type="button" class="btn btn-sm btn-success rounded-pill px-4 fw-bold" onclick="document.getElementById('expGenForm').submit();">Confirm &amp; Issue Certificate</button>
            </div>
        </div>
    </div>
</div>

<!-- Revoke Certificate Modal -->
<div class="modal fade" id="revokeExpModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold text-danger">Revoke Experience Certificate</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="revoke">
                    <input type="hidden" name="id" id="revokeExpId" value="">
                    <p class="small text-muted mb-2">Revoking certificate <strong id="revokeExpNo" class="text-dark"></strong> will mark its QR verification as <strong>REVOKED</strong>.</p>
                    <label class="form-label small fw-bold">Reason for Revocation *</label>
                    <input type="text" name="revoke_reason" class="form-control form-control-sm" required placeholder="e.g. Date correction / re-issued">
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-danger fw-bold rounded-pill px-4">Revoke Certificate</button>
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
function fillExpDefaults() {
    const sel = document.getElementById('expEmp');
    if (!sel || !sel.selectedOptions.length) return;
    const o = sel.selectedOptions[0];
    document.getElementById('expDesig').value = o.dataset.desig || '';
    document.getElementById('expDept').value = o.dataset.dept || '';
    document.getElementById('expJoin').value = o.dataset.join || '';
}
function previewExp() {
    const sel = document.getElementById('expEmp');
    if (!sel || !sel.selectedOptions.length) return;
    const o = sel.selectedOptions[0];
    const remarksEsc = escHtml(document.getElementById('expRemarks').value).replace(/\n/g, '<br>');
    const html = `
        <div class="border-bottom pb-2 mb-3 d-flex justify-content-between align-items-center">
            <div><strong class="text-success">BHAVIKA WELFARE FOUNDATION</strong><div class="small text-muted">Section 8 Company &bull; Certificate of Experience</div></div>
            <span class="badge bg-warning text-dark">DRAFT PREVIEW</span>
        </div>
        <p class="small">This certifies that <strong>${escHtml(o.dataset.name)}</strong> (${escHtml(o.dataset.code)}) served as <strong>${escHtml(document.getElementById('expDesig').value)}</strong> in <strong>${escHtml(document.getElementById('expDept').value)}</strong> from <strong>${escHtml(document.getElementById('expJoin').value)}</strong> to <strong>${escHtml(document.getElementById('expEnd').value)}</strong>.</p>
        <div class="bg-light p-3 rounded-3 small mb-3">${remarksEsc}</div>
        <div class="small"><strong>Signatory:</strong> ${escHtml(document.getElementById('expSig').value)}</div>
    `;
    document.getElementById('expPreviewBody').innerHTML = html;
    new bootstrap.Modal(document.getElementById('expPreviewModal')).show();
}
document.querySelectorAll('.btn-revoke-exp').forEach(function (btn) {
    btn.addEventListener('click', function () {
        document.getElementById('revokeExpId').value = btn.getAttribute('data-id');
        document.getElementById('revokeExpNo').textContent = btn.getAttribute('data-no');
    });
});
document.addEventListener('DOMContentLoaded', fillExpDefaults);
</script>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
