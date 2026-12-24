<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
$adminUser = require_permission('volunteers');

$pdo = db();

$search = clean_str($_GET['q'] ?? '', 100);
$statusF = in_array($_GET['status'] ?? '', ['pending', 'approved', 'rejected'], true) ? $_GET['status'] : '';
$interestF = clean_str($_GET['interest'] ?? '', 100);

$where = ['1=1'];
$params = [];
if ($search !== '') {
    $where[] = '(first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR phone LIKE ? OR interest_area LIKE ?)';
    $like = "%$search%";
    array_push($params, $like, $like, $like, $like, $like);
}
if ($statusF !== '') {
    $where[] = 'status = ?';
    $params[] = $statusF;
}
if ($interestF !== '') {
    $where[] = 'interest_area = ?';
    $params[] = $interestF;
}
$whereSql = implode(' AND ', $where);

if (isset($_GET['export']) && ($_GET['export'] === 'csv' || $_GET['export'] === 'pdf')) {
    $exp = $pdo->prepare("SELECT id, first_name, last_name, email, phone, interest_area, availability, status, created_at FROM volunteer_applications WHERE $whereSql ORDER BY id DESC");
    $exp->execute($params);
    $rows = $exp->fetchAll();

    if ($_GET['export'] === 'csv') {
        audit_log('volunteers_exported', 'volunteer');
        admin_export_csv('volunteers_' . date('Ymd') . '.csv', ['ID', 'First Name', 'Last Name', 'Email', 'Phone', 'Interest Area', 'Availability', 'Status', 'Date'], array_map('array_values', $rows));
    } else {
        ob_start();
        echo '<html><head><meta charset="UTF-8"><style>body{font-family:DejaVu Sans,sans-serif;font-size:11px;}table{width:100%;border-collapse:collapse;}th,td{border:1px solid #cbd5e1;padding:6px;text-align:left;}th{background:#14532D;color:#fff;}</style></head><body>';
        echo '<h2>Bhavika Welfare Foundation — Volunteers Directory (' . date('d M Y') . ')</h2>';
        echo '<table><thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Interest Area</th><th>Availability</th><th>Status</th></tr></thead><tbody>';
        foreach ($rows as $r) {
            echo '<tr><td>' . e($r['first_name'] . ' ' . $r['last_name']) . '</td><td>' . e($r['email']) . '</td><td>' . e($r['phone']) . '</td><td>' . e($r['interest_area']) . '</td><td>' . e($r['availability']) . '</td><td>' . e(ucfirst($r['status'])) . '</td></tr>';
        }
        echo '</tbody></table></body></html>';
        $html = ob_get_clean();
        audit_log('volunteers_exported_pdf', 'volunteer');
        stream_pdf_from_html($html, 'volunteers_' . date('Ymd') . '.pdf', 'A4', 'landscape');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $action = $_POST['action'] ?? 'status';
    if ($action === 'create') {
        $fn = clean_str($_POST['first_name'] ?? '', 80);
        $ln = clean_str($_POST['last_name'] ?? '', 80);
        $em = strtolower(clean_str($_POST['email'] ?? '', 150));
        $ph = clean_str($_POST['phone'] ?? '', 30);
        $int = clean_str($_POST['interest_area'] ?? 'Community Welfare', 120);
        $av = clean_str($_POST['availability'] ?? 'Flexible', 80);
        $expTxt = clean_str($_POST['experience'] ?? '', 1500);
        if ($fn === '' || $ln === '' || !valid_email($em) || !valid_phone($ph)) {
            flash_set('danger', 'Provide valid name, email, and 10+ digit phone number.');
        } else {
            $pdo->prepare('INSERT INTO volunteer_applications (first_name, last_name, email, phone, interest_area, availability, experience, status) VALUES (?, ?, ?, ?, ?, ?, ?, "pending")')
                ->execute([$fn, $ln, $em, $ph, $int, $av, $expTxt ?: 'Registered via Admin']);
            audit_log('volunteer_created', 'volunteer_application', $pdo->lastInsertId(), ['name' => $fn . ' ' . $ln]);
            flash_set('success', 'Volunteer added.');
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM volunteer_applications WHERE id = ?')->execute([$id]);
        audit_log('volunteer_deleted', 'volunteer_application', $id);
        flash_set('success', 'Volunteer record deleted.');
    } else {
        $id = (int)($_POST['id'] ?? 0);
        $status = in_array($_POST['status'] ?? '', ['pending', 'approved', 'rejected'], true) ? $_POST['status'] : 'pending';
        $pdo->prepare('UPDATE volunteer_applications SET status = ? WHERE id = ?')->execute([$status, $id]);
        audit_log('volunteer_status_updated', 'volunteer_application', $id, ['status' => $status]);
        flash_set('success', 'Volunteer status updated.');
    }
    header('Location: volunteers.php');
    exit;
}

$page = isset($_GET['page']) && ctype_digit((string)$_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 10;

$cnt = $pdo->prepare("SELECT COUNT(*) FROM volunteer_applications WHERE $whereSql");
$cnt->execute($params);
$totalRows = (int)$cnt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare("SELECT * FROM volunteer_applications WHERE $whereSql ORDER BY id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$volunteers = $stmt->fetchAll();

// KPI Stats
$kpiTotal = (int)$pdo->query('SELECT COUNT(*) FROM volunteer_applications')->fetchColumn();
$kpiPending = (int)$pdo->query("SELECT COUNT(*) FROM volunteer_applications WHERE status='pending'")->fetchColumn();
$kpiApproved = (int)$pdo->query("SELECT COUNT(*) FROM volunteer_applications WHERE status='approved'")->fetchColumn();
$kpiRejected = (int)$pdo->query("SELECT COUNT(*) FROM volunteer_applications WHERE status='rejected'")->fetchColumn();

$filterQuery = array_filter(['q' => $search ?: null, 'status' => $statusF ?: null, 'interest' => $interestF ?: null]);

$adminActive = 'volunteers';
$adminHeading = 'Volunteer Applications';
require_once __DIR__ . '/includes/layout_top.php';
?>

<!-- KPI Row -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0d6efd;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Total Volunteers</div><div class="fs-3 fw-bold text-dark lh-1"><?php echo $kpiTotal; ?></div></div>
                <span class="erp-kpi-icon bg-primary-subtle text-primary"><i class="fa-solid fa-hands-helping"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#f59e0b;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Pending Review</div><div class="fs-3 fw-bold text-warning lh-1"><?php echo $kpiPending; ?></div></div>
                <span class="erp-kpi-icon bg-warning-subtle text-warning"><i class="fa-solid fa-clock"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#198754;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Approved Volunteers</div><div class="fs-3 fw-bold text-success lh-1"><?php echo $kpiApproved; ?></div></div>
                <span class="erp-kpi-icon bg-success-subtle text-success"><i class="fa-solid fa-circle-check"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#dc3545;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Rejected</div><div class="fs-3 fw-bold text-danger lh-1"><?php echo $kpiRejected; ?></div></div>
                <span class="erp-kpi-icon bg-danger-subtle text-danger"><i class="fa-solid fa-circle-xmark"></i></span>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 p-3 p-md-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold mb-0">Volunteers Directory (<?php echo $totalRows; ?>)</h2>
            <small class="text-muted">Review volunteer registrations, approve outreach members &amp; export lists</small>
        </div>
        <div class="d-flex flex-wrap gap-2 no-print">
            <a href="../volunteer.php" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-3"><i class="fa-solid fa-globe me-1"></i> Public Form</a>
            <a href="volunteers.php?<?php echo e(http_build_query(array_merge($filterQuery, ['export' => 'csv']))); ?>" class="btn btn-sm btn-outline-success rounded-pill px-3"><i class="fa-solid fa-file-excel me-1"></i> CSV</a>
            <a href="volunteers.php?<?php echo e(http_build_query(array_merge($filterQuery, ['export' => 'pdf']))); ?>" class="btn btn-sm btn-outline-dark rounded-pill px-3"><i class="fa-solid fa-file-pdf me-1"></i> PDF</a>
            <button type="button" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#addVolModal">
                <i class="fa-solid fa-user-plus me-1"></i> Add Volunteer
            </button>
        </div>
    </div>

    <form method="GET" class="row g-2 mb-3 no-print bg-light p-2 rounded-3">
        <div class="col-md-4"><input type="text" name="q" class="form-control form-control-sm" placeholder="Search name, email, phone..." value="<?php echo e($search); ?>"></div>
        <div class="col-md-3">
            <select name="interest" class="form-select form-select-sm">
                <option value="">All Interest Areas</option>
                <?php foreach (['Healthcare & Medical Relief', 'Education & Mentoring', 'Women Empowerment', 'Elderly Care & Community Welfare'] as $opt): ?>
                    <option value="<?php echo e($opt); ?>" <?php echo $interestF===$opt?'selected':''; ?>><?php echo e($opt); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <select name="status" class="form-select form-select-sm">
                <option value="">All Status</option>
                <option value="pending" <?php echo $statusF==='pending'?'selected':''; ?>>Pending</option>
                <option value="approved" <?php echo $statusF==='approved'?'selected':''; ?>>Approved</option>
                <option value="rejected" <?php echo $statusF==='rejected'?'selected':''; ?>>Rejected</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-1">
            <button class="btn btn-sm btn-success w-100 fw-semibold" type="submit">Filter</button>
            <?php if ($search !== '' || $statusF !== '' || $interestF !== ''): ?>
                <a href="volunteers.php" class="btn btn-sm btn-outline-secondary">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if (empty($volunteers)): ?>
        <div class="text-center py-5">
            <div class="text-muted mb-2"><i class="fa-solid fa-hands-helping fa-2x"></i></div>
            <h3 class="h6 fw-bold mb-1">No Volunteer Applications Found</h3>
            <p class="small text-muted mb-0">Volunteer registrations from the public form or added here will appear in this directory.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-uppercase text-muted">
                    <tr><th>Applicant</th><th>Interest &amp; Availability</th><th>Experience</th><th>Status</th><th class="no-print text-end">Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($volunteers as $v): ?>
                        <?php
                        $stBadge = match ($v['status']) {
                            'approved' => 'bg-success',
                            'rejected' => 'bg-danger',
                            default => 'bg-warning text-dark',
                        };
                        ?>
                        <tr>
                            <td class="small">
                                <div class="fw-bold text-dark"><?php echo e($v['first_name'] . ' ' . $v['last_name']); ?></div>
                                <div class="text-muted"><?php echo e($v['email']); ?> &middot; <?php echo e($v['phone']); ?></div>
                                <span class="badge <?php echo $stBadge; ?> mt-1"><?php echo e(ucfirst($v['status'])); ?></span>
                            </td>
                            <td class="small">
                                <div class="fw-semibold text-dark"><?php echo e($v['interest_area']); ?></div>
                                <span class="text-muted"><?php echo e($v['availability']); ?></span>
                            </td>
                            <td class="small text-muted" style="max-width:240px;">
                                <?php echo e(mb_strimwidth((string)$v['experience'], 0, 90, '...')); ?>
                                <?php if (mb_strlen((string)$v['experience']) > 90): ?>
                                    <button type="button" class="btn btn-link btn-sm p-0 text-success btn-view-exp" data-bs-toggle="modal" data-bs-target="#volExpModal" data-name="<?php echo e($v['first_name'] . ' ' . $v['last_name']); ?>" data-exp="<?php echo e($v['experience']); ?>">Read more</button>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="POST" class="d-flex gap-1">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="status">
                                    <input type="hidden" name="id" value="<?php echo (int)$v['id']; ?>">
                                    <select name="status" class="form-select form-select-sm" style="width:105px;">
                                        <?php foreach (['pending', 'approved', 'rejected'] as $st): ?>
                                            <option value="<?php echo $st; ?>" <?php echo $v['status']===$st?'selected':''; ?>><?php echo ucfirst($st); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button class="btn btn-sm btn-outline-success py-0 px-2" type="submit">Save</button>
                                </form>
                            </td>
                            <td class="no-print text-end text-nowrap">
                                <div class="d-inline-flex gap-1">
                                    <?php if ($v['status'] === 'approved'): ?>
                                        <a href="verification.php" class="btn btn-sm btn-outline-primary py-0 px-2" title="Issue Volunteer Certificate"><i class="fa-solid fa-certificate"></i></a>
                                    <?php endif; ?>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Delete this volunteer record?');">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo (int)$v['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav class="mt-3 no-print"><ul class="pagination pagination-sm justify-content-center mb-0">
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <li class="page-item <?php echo $p === $page ? 'active' : ''; ?>">
                        <a class="page-link" href="volunteers.php?<?php echo e(http_build_query(array_merge($filterQuery, ['page' => $p]))); ?>"><?php echo $p; ?></a>
                    </li>
                <?php endfor; ?>
            </ul></nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Add Volunteer Modal -->
<div class="modal fade" id="addVolModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold">Add Volunteer</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="create">
                    <div class="row g-2">
                        <div class="col-12 col-sm-6"><label class="form-label small fw-bold">First Name *</label><input type="text" name="first_name" class="form-control form-control-sm" required></div>
                        <div class="col-12 col-sm-6"><label class="form-label small fw-bold">Last Name *</label><input type="text" name="last_name" class="form-control form-control-sm" required></div>
                        <div class="col-12 col-sm-6"><label class="form-label small fw-bold">Email *</label><input type="email" name="email" class="form-control form-control-sm" required></div>
                        <div class="col-12 col-sm-6"><label class="form-label small fw-bold">Phone (10+ digits) *</label><input type="tel" name="phone" class="form-control form-control-sm" required></div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-bold">Interest Area</label>
                            <select name="interest_area" class="form-select form-select-sm">
                                <?php foreach (['Healthcare & Medical Relief', 'Education & Mentoring', 'Women Empowerment', 'Elderly Care & Community Welfare'] as $opt): ?>
                                    <option value="<?php echo e($opt); ?>"><?php echo e($opt); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-bold">Availability</label>
                            <select name="availability" class="form-select form-select-sm">
                                <?php foreach (['Weekdays (Morning)', 'Weekdays (Evening)', 'Weekends', 'Flexible'] as $av): ?>
                                    <option value="<?php echo e($av); ?>"><?php echo e($av); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12"><label class="form-label small fw-bold">Experience / Notes</label><textarea name="experience" rows="2" class="form-control form-control-sm"></textarea></div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-success fw-bold rounded-pill px-4">Add Volunteer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Experience Detail Modal -->
<div class="modal fade" id="volExpModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold">Volunteer Experience: <span id="veName" class="text-success"></span></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body small text-secondary" id="veBody" style="white-space:pre-line;"></div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.btn-view-exp').forEach(function (btn) {
    btn.addEventListener('click', function () {
        document.getElementById('veName').textContent = btn.getAttribute('data-name');
        document.getElementById('veBody').textContent = btn.getAttribute('data-exp');
    });
});
</script>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
