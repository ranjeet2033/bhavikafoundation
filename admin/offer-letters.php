<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
$adminUser = require_permission('offer_letters');

$pdo = db();

$search = clean_str($_GET['q'] ?? '', 100);
$statusF = in_array($_GET['status'] ?? '', ['issued', 'inactive', 'revoked'], true) ? $_GET['status'] : '';

$where = ['1=1'];
$params = [];
if ($search !== '') {
    $where[] = '(ol.letter_no LIKE ? OR e.full_name LIKE ? OR e.emp_code LIKE ? OR ol.designation LIKE ?)';
    $like = "%$search%";
    array_push($params, $like, $like, $like, $like);
}
if ($statusF !== '') {
    $where[] = 'ol.status = ?';
    $params[] = $statusF;
}
$whereSql = implode(' AND ', $where);

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $exp = $pdo->prepare(
        "SELECT ol.letter_no, e.emp_code, e.full_name, ol.designation, ol.salary_ctc, ol.joining_date, ol.work_location, ol.issued_at, ol.status, ol.revoke_reason
         FROM offer_letters ol INNER JOIN employees e ON e.id=ol.employee_id
         WHERE $whereSql ORDER BY ol.id DESC"
    );
    $exp->execute($params);
    audit_log('offer_letters_exported', 'offer_letter');
    admin_export_csv(
        'offer_letters_' . date('Ymd') . '.csv',
        ['Letter No', 'Emp Code', 'Employee Name', 'Designation', 'Annual CTC', 'Joining Date', 'Work Location', 'Issued Date', 'Status', 'Revoke Reason'],
        array_map('array_values', $exp->fetchAll())
    );
}

$adminActive = 'offer_letters';
$adminHeading = 'Offer Letter Generator';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'issue') {
        $empId = (int)($_POST['employee_id'] ?? 0);
        $emp = $pdo->prepare('SELECT * FROM employees WHERE id = ? LIMIT 1');
        $emp->execute([$empId]);
        if ($eRow = $emp->fetch()) {
            $letterNo = 'BWF/OL/' . date('Y') . '/' . strtoupper(bin2hex(random_bytes(2))) . random_int(10, 99);
            $qr = generate_qr_token(16);
            $desig = clean_str($_POST['designation'] ?? '', 120) ?: $eRow['designation'];
            $ctc = max(0.0, isset($_POST['salary_ctc']) && $_POST['salary_ctc'] !== '' ? (float)$_POST['salary_ctc'] : (float)$eRow['salary_ctc']);
            $joinDate = clean_str($_POST['joining_date'] ?? '', 20) ?: $eRow['joining_date'];
            $loc = clean_str($_POST['work_location'] ?? '', 150) ?: $eRow['work_location'];
            $terms = clean_str($_POST['terms_text'] ?? 'Standard Section 8 employment terms, confidentiality, and code of conduct apply.', 2000);
            $pdo->prepare(
                'INSERT INTO offer_letters (employee_id, letter_no, designation, salary_ctc, joining_date, work_location, terms_text, qr_token, issued_by, issued_at, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), "issued")'
            )->execute([$empId, $letterNo, $desig, $ctc, $joinDate, $loc, $terms, $qr, (int)$adminUser['id']]);
            $pdo->prepare('INSERT INTO verification_history (entity_type, entity_ref, action, new_status, notes, performed_by) VALUES ("offer_letter", ?, "issued", "issued", ?, ?)')
                ->execute([$letterNo, 'Offer letter issued to ' . $eRow['full_name'], (int)$adminUser['id']]);
            record_employee_history($empId, 'offer_issued', 'Offer Letter issued: ' . $letterNo, ['designation' => $desig, 'ctc' => $ctc]);
            audit_log('offer_letter_issued', 'offer_letter', $letterNo, ['employee_id' => $empId]);
            flash_set('success', 'Offer letter generated: ' . $letterNo);
        } else {
            flash_set('danger', 'Selected employee was not found.');
        }
    } elseif ($action === 'revoke') {
        $id = (int)($_POST['id'] ?? 0);
        $reason = clean_str($_POST['revoke_reason'] ?? 'Revoked by HR', 255) ?: 'Revoked by HR';
        $st = $pdo->prepare('SELECT employee_id, letter_no, status FROM offer_letters WHERE id = ? LIMIT 1');
        $st->execute([$id]);
        if ($row = $st->fetch()) {
            $pdo->prepare('UPDATE offer_letters SET status="revoked", revoke_reason=?, revoked_by=?, revoked_at=NOW() WHERE id=?')
                ->execute([$reason, (int)$adminUser['id'], $id]);
            $pdo->prepare('INSERT INTO verification_history (entity_type, entity_ref, action, previous_status, new_status, notes, performed_by) VALUES ("offer_letter", ?, "revoked", ?, "revoked", ?, ?)')
                ->execute([$row['letter_no'], $row['status'], $reason, (int)$adminUser['id']]);
            record_employee_history((int)$row['employee_id'], 'letter_revoked', 'Offer Letter revoked: ' . $row['letter_no'] . ' (' . $reason . ')');
            audit_log('offer_letter_revoked', 'offer_letter', $row['letter_no'], ['reason' => $reason]);
            flash_set('success', 'Offer letter revoked.');
        }
    }
    header('Location: offer-letters.php');
    exit;
}

$page = isset($_GET['page']) && ctype_digit((string)$_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 10;

$cnt = $pdo->prepare("SELECT COUNT(*) FROM offer_letters ol INNER JOIN employees e ON e.id=ol.employee_id WHERE $whereSql");
$cnt->execute($params);
$total = (int)$cnt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$list = $pdo->prepare("SELECT ol.*, e.full_name, e.emp_code FROM offer_letters ol INNER JOIN employees e ON e.id=ol.employee_id WHERE $whereSql ORDER BY ol.id DESC LIMIT $perPage OFFSET $offset");
$list->execute($params);
$offers = $list->fetchAll();
$employees = $pdo->query("SELECT id, emp_code, full_name, designation, salary_ctc, joining_date, work_location FROM employees WHERE status='active' ORDER BY full_name ASC")->fetchAll();

$kpiTotal = (int)$pdo->query('SELECT COUNT(*) FROM offer_letters')->fetchColumn();
$kpiIssued = (int)$pdo->query("SELECT COUNT(*) FROM offer_letters WHERE status='issued'")->fetchColumn();
$kpiRevoked = (int)$pdo->query("SELECT COUNT(*) FROM offer_letters WHERE status='revoked'")->fetchColumn();
$kpiMonth = (int)$pdo->query("SELECT COUNT(*) FROM offer_letters WHERE DATE_FORMAT(issued_at, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')")->fetchColumn();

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
        <div class="card ltr-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0d6efd;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Total Offer Letters</div><div class="fs-3 fw-bold text-dark lh-1"><?php echo $kpiTotal; ?></div></div>
                <span class="ltr-kpi-icon bg-primary-subtle text-primary"><i class="fa-solid fa-file-signature"></i></span>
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

<!-- Full-Width Offer Letters Registry -->
<div class="card border-0 shadow-sm rounded-4 p-3 p-md-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold mb-0">Issued Offer Letters Registry (<?php echo $total; ?>)</h2>
            <small class="text-muted">Generate QR-verified employment offers &bull; Issued letters are immutable</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="offer-letters.php?<?php echo e($exportQuery); ?>" class="btn btn-sm btn-outline-success rounded-pill px-3"><i class="fa-solid fa-file-excel me-1"></i> Export CSV</a>
            <button type="button" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#issueOfferModal">
                <i class="fa-solid fa-plus me-1"></i> Issue Offer Letter
            </button>
        </div>
    </div>

    <form method="GET" class="row g-2 mb-3 bg-light p-2 rounded-3">
        <div class="col-md-6">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                <input type="text" name="q" class="form-control" placeholder="Search letter no, employee name, code, designation..." value="<?php echo e($search); ?>">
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
                <a href="offer-letters.php" class="btn btn-sm btn-outline-secondary">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if (empty($offers)): ?>
        <div class="text-center py-5">
            <div class="text-muted mb-2"><i class="fa-solid fa-file-signature fa-2x"></i></div>
            <h3 class="h6 fw-bold mb-1">No Offer Letters Found</h3>
            <p class="small text-muted mb-3">Issue an official QR-verified offer letter to get started.</p>
            <button type="button" class="btn btn-sm btn-success rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#issueOfferModal">
                <i class="fa-solid fa-plus me-1"></i> Issue Offer Letter
            </button>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-uppercase text-muted">
                    <tr><th>Letter No &amp; Date</th><th>Employee &amp; Role</th><th>CTC &amp; Joining</th><th>Status</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($offers as $ol): ?>
                        <tr>
                            <td class="small">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="rounded-2 p-2 bg-primary-subtle text-primary flex-shrink-0"><i class="fa-solid fa-file-signature"></i></span>
                                    <div>
                                        <div class="fw-bold text-dark font-monospace"><?php echo e($ol['letter_no']); ?></div>
                                        <span class="text-muted"><?php echo e(date('d M Y', strtotime($ol['issued_at']))); ?></span>
                                    </div>
                                </div>
                            </td>
                            <td class="small">
                                <a href="employee-profile.php?id=<?php echo (int)$ol['employee_id']; ?>" class="fw-semibold text-dark text-decoration-none"><?php echo e($ol['full_name']); ?></a>
                                <div class="text-muted"><?php echo e($ol['designation']); ?> &bull; <?php echo e($ol['emp_code']); ?></div>
                            </td>
                            <td class="small">
                                <div class="fw-semibold text-success">INR <?php echo number_format((float)$ol['salary_ctc'], 0); ?></div>
                                <span class="text-muted">Join: <?php echo e(date('d M Y', strtotime($ol['joining_date']))); ?></span>
                            </td>
                            <td class="small">
                                <span class="badge bg-<?php echo $ol['status']==='issued'?'success':'danger'; ?>"><?php echo e(ucfirst($ol['status'])); ?></span>
                                <?php if ($ol['status'] === 'revoked' && !empty($ol['revoke_reason'])): ?>
                                    <div class="text-danger" style="font-size:0.72rem;"><?php echo e($ol['revoke_reason']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                    <a href="../verify/?t=<?php echo urlencode($ol['qr_token']); ?>" target="_blank" class="btn btn-sm btn-outline-secondary py-0 px-2" title="Verify QR"><i class="fa-solid fa-qrcode"></i></a>
                                    <a href="print-offer.php?id=<?php echo (int)$ol['id']; ?>" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2">Print</a>
                                    <a href="print-offer.php?id=<?php echo (int)$ol['id']; ?>&pdf=1" class="btn btn-sm btn-outline-success py-0 px-2">PDF</a>
                                    <?php if ($ol['status'] === 'issued'): ?>
                                        <button type="button"
                                                class="btn btn-sm btn-outline-danger py-0 px-2 btn-revoke-offer"
                                                data-bs-toggle="modal"
                                                data-bs-target="#revokeOfferModal"
                                                data-id="<?php echo (int)$ol['id']; ?>"
                                                data-no="<?php echo e($ol['letter_no']); ?>">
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
                        <a class="page-link" href="offer-letters.php?<?php echo e(http_build_query(['q' => $search, 'status' => $statusF, 'page' => $p])); ?>"><?php echo $p; ?></a>
                    </li>
                <?php endfor; ?>
            </ul></nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Issue Offer Letter Modal -->
<div class="modal fade" id="issueOfferModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold"><i class="fa-solid fa-file-signature text-success me-2"></i>Generate Offer Letter</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <?php if (empty($employees)): ?>
                <div class="modal-body">
                    <div class="alert alert-warning small mb-0">No active employees found. Add an employee in <a href="employees.php" class="fw-bold">Employees</a> first.</div>
                </div>
            <?php else: ?>
                <form method="POST" id="offerGenForm">
                    <div class="modal-body">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="issue">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Select Employee *</label>
                                <select name="employee_id" id="olEmpSelect" class="form-select form-select-sm" required onchange="fillOfferDefaults()">
                                    <?php foreach ($employees as $emp): ?>
                                        <option value="<?php echo (int)$emp['id']; ?>"
                                            data-name="<?php echo e($emp['full_name']); ?>"
                                            data-code="<?php echo e($emp['emp_code']); ?>"
                                            data-desig="<?php echo e($emp['designation']); ?>"
                                            data-ctc="<?php echo e((string)$emp['salary_ctc']); ?>"
                                            data-join="<?php echo e($emp['joining_date']); ?>"
                                            data-loc="<?php echo e($emp['work_location']); ?>">
                                            <?php echo e($emp['emp_code'] . ' — ' . $emp['full_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6"><label class="form-label small fw-bold">Designation *</label><input type="text" name="designation" id="olDesig" class="form-control form-control-sm" required></div>
                            <div class="col-md-4"><label class="form-label small fw-bold">Annual CTC (INR) *</label><input type="number" step="0.01" min="0" name="salary_ctc" id="olCtc" class="form-control form-control-sm" required></div>
                            <div class="col-md-4"><label class="form-label small fw-bold">Joining Date *</label><input type="date" name="joining_date" id="olJoin" class="form-control form-control-sm" required></div>
                            <div class="col-md-4"><label class="form-label small fw-bold">Work Location *</label><input type="text" name="work_location" id="olLoc" class="form-control form-control-sm" required></div>
                            <div class="col-12"><label class="form-label small fw-bold">Terms &amp; Conditions</label><textarea name="terms_text" id="olTerms" rows="3" class="form-control form-control-sm">Standard Section 8 employment terms, confidentiality, and code of conduct apply.</textarea></div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold" onclick="previewOffer()"><i class="fa-regular fa-eye me-1"></i>Preview</button>
                        <button type="submit" class="btn btn-sm btn-success rounded-pill px-4 fw-bold"><i class="fa-solid fa-check me-1"></i>Issue Letter</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Preview Modal -->
<div class="modal fade" id="offerPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4 overflow-hidden">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title h6 fw-bold">Offer Letter Preview (Draft)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="offerPreviewBody"></div>
            <div class="modal-footer border-0 bg-light">
                <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Back</button>
                <button type="button" class="btn btn-sm btn-success rounded-pill px-4 fw-bold" onclick="document.getElementById('offerGenForm').submit();">Confirm &amp; Issue Letter</button>
            </div>
        </div>
    </div>
</div>

<!-- Revoke Offer Modal -->
<div class="modal fade" id="revokeOfferModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold text-danger">Revoke Offer Letter</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="revoke">
                    <input type="hidden" name="id" id="revokeOfferId" value="">
                    <p class="small text-muted mb-2">Revoking letter <strong id="revokeOfferNo" class="text-dark"></strong> will immediately mark its QR verification as <strong>REVOKED</strong>.</p>
                    <label class="form-label small fw-bold">Reason for Revocation *</label>
                    <input type="text" name="revoke_reason" class="form-control form-control-sm" required placeholder="e.g. Offer declined / superseded by revised letter">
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
function fillOfferDefaults() {
    const sel = document.getElementById('olEmpSelect');
    if (!sel || !sel.selectedOptions.length) return;
    const opt = sel.selectedOptions[0];
    document.getElementById('olDesig').value = opt.dataset.desig || '';
    document.getElementById('olCtc').value = opt.dataset.ctc || '0';
    document.getElementById('olJoin').value = opt.dataset.join || '';
    document.getElementById('olLoc').value = opt.dataset.loc || '';
}
function previewOffer() {
    const sel = document.getElementById('olEmpSelect');
    if (!sel || !sel.selectedOptions.length) return;
    const opt = sel.selectedOptions[0];
    const ctcNum = Number(document.getElementById('olCtc').value || 0);
    const termsEsc = escHtml(document.getElementById('olTerms').value).replace(/\n/g, '<br>');
    const html = `
        <div class="border-bottom pb-2 mb-3 d-flex justify-content-between align-items-center">
            <div><strong class="text-success">BHAVIKA WELFARE FOUNDATION</strong><div class="small text-muted">Section 8 Company &bull; Haldwani, Uttarakhand</div></div>
            <span class="badge bg-warning text-dark">DRAFT PREVIEW</span>
        </div>
        <p class="small">Dear <strong>${escHtml(opt.dataset.name)}</strong> (${escHtml(opt.dataset.code)}),</p>
        <p class="small">We are pleased to offer you the position of <strong>${escHtml(document.getElementById('olDesig').value)}</strong> at <strong>${escHtml(document.getElementById('olLoc').value)}</strong>, joining on <strong>${escHtml(document.getElementById('olJoin').value)}</strong> with an annual CTC of <strong>INR ${ctcNum.toLocaleString('en-IN')}</strong>.</p>
        <div class="bg-light p-3 rounded-3 small mb-3"><strong>Terms &amp; Conditions:</strong><br>${termsEsc}</div>
        <div class="small text-success"><em>A unique Reference No. and QR Verification Code will be attached upon issuance.</em></div>
    `;
    document.getElementById('offerPreviewBody').innerHTML = html;
    new bootstrap.Modal(document.getElementById('offerPreviewModal')).show();
}
document.querySelectorAll('.btn-revoke-offer').forEach(function (btn) {
    btn.addEventListener('click', function () {
        document.getElementById('revokeOfferId').value = btn.getAttribute('data-id');
        document.getElementById('revokeOfferNo').textContent = btn.getAttribute('data-no');
    });
});
document.addEventListener('DOMContentLoaded', fillOfferDefaults);
</script>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
