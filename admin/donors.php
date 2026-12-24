<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
$adminUser = require_permission('donors');

$pdo = db();

$search = clean_str($_GET['q'] ?? '', 120);
$typeF = in_array($_GET['type'] ?? '', ['individual', 'corporate'], true) ? $_GET['type'] : '';

$where = ['1=1'];
$params = [];
if ($search !== '') {
    $where[] = '(dn.full_name LIKE ? OR dn.email LIKE ? OR dn.phone LIKE ? OR dn.organization_name LIKE ? OR dn.city LIKE ?)';
    $like = "%$search%";
    array_push($params, $like, $like, $like, $like, $like);
}
if ($typeF !== '') {
    $where[] = 'dn.donor_type = ?';
    $params[] = $typeF;
}
$whereSql = implode(' AND ', $where);

if (isset($_GET['export']) && ($_GET['export'] === 'csv' || $_GET['export'] === 'pdf')) {
    $exp = $pdo->prepare(
        "SELECT dn.id, dn.donor_type, dn.full_name, dn.organization_name, dn.email, dn.phone, dn.city,
                COUNT(d.id) AS total_txns,
                COALESCE(SUM(CASE WHEN d.status='paid' THEN d.amount_paise ELSE 0 END), 0)/100 AS total_paid
         FROM donors dn LEFT JOIN donations d ON d.donor_id=dn.id
         WHERE $whereSql
         GROUP BY dn.id ORDER BY dn.id DESC"
    );
    $exp->execute($params);
    $rows = $exp->fetchAll();

    if ($_GET['export'] === 'csv') {
        audit_log('donors_exported', 'donor');
        admin_export_csv('donors_' . date('Ymd') . '.csv', ['ID', 'Type', 'Full Name', 'Organization', 'Email', 'Phone', 'City', 'Txns', 'Total Paid INR'], array_map('array_values', $rows));
    } else {
        ob_start();
        echo '<html><head><meta charset="UTF-8"><style>body{font-family:DejaVu Sans,sans-serif;font-size:11px;}table{width:100%;border-collapse:collapse;}th,td{border:1px solid #cbd5e1;padding:6px;text-align:left;}th{background:#14532D;color:#fff;}</style></head><body>';
        echo '<h2>Bhavika Welfare Foundation — Donors Directory (' . date('d M Y') . ')</h2>';
        echo '<table><thead><tr><th>Name</th><th>Organization</th><th>Email</th><th>Phone</th><th>Type</th><th>Txns</th><th>Total Paid (INR)</th></tr></thead><tbody>';
        foreach ($rows as $r) {
            echo '<tr><td>' . e($r['full_name']) . '</td><td>' . e($r['organization_name'] ?: '-') . '</td><td>' . e($r['email']) . '</td><td>' . e($r['phone']) . '</td><td>' . e(ucfirst($r['donor_type'])) . '</td><td>' . (int)$r['total_txns'] . '</td><td><strong>' . number_format((float)$r['total_paid'], 2) . '</strong></td></tr>';
        }
        echo '</tbody></table></body></html>';
        $html = ob_get_clean();
        audit_log('donors_exported_pdf', 'donor');
        stream_pdf_from_html($html, 'donors_' . date('Ymd') . '.pdf', 'A4', 'landscape');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $action = $_POST['action'] ?? '';
    $donorType = ($_POST['donor_type'] ?? 'individual') === 'corporate' ? 'corporate' : 'individual';
    $name = clean_str($_POST['full_name'] ?? '', 120);
    $org = clean_str($_POST['organization_name'] ?? '', 160);
    $email = strtolower(clean_str($_POST['email'] ?? '', 150));
    $phone = clean_str($_POST['phone'] ?? '', 30);
    $city = clean_str($_POST['city'] ?? '', 100);
    $rawPan = strtoupper(preg_replace('/[^A-Z0-9]/i', '', (string)($_POST['pan_input'] ?? '')));
    $panMasked = strlen($rawPan) >= 6 ? (substr($rawPan, 0, 2) . 'XXXX' . substr($rawPan, -4)) : ($rawPan !== '' ? 'XXXX' . substr($rawPan, -4) : null);

    if ($action === 'create') {
        if ($name === '' || !valid_email($email) || !valid_phone($phone)) {
            flash_set('danger', 'Provide valid donor name, email, and 10+ digit mobile number.');
        } else {
            $pdo->prepare('INSERT INTO donors (donor_type, full_name, organization_name, email, phone, pan_masked, city) VALUES (?, ?, ?, ?, ?, ?, ?)')
                ->execute([$donorType, $name, $org ?: null, $email, $phone, $panMasked, $city ?: null]);
            audit_log('donor_created', 'donor', $pdo->lastInsertId(), ['name' => $name]);
            flash_set('success', 'Donor registered.');
        }
    } elseif ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0 && $name !== '' && valid_email($email) && valid_phone($phone)) {
            if ($panMasked !== null) {
                $pdo->prepare('UPDATE donors SET donor_type=?, full_name=?, organization_name=?, email=?, phone=?, pan_masked=?, city=? WHERE id=?')
                    ->execute([$donorType, $name, $org ?: null, $email, $phone, $panMasked, $city ?: null, $id]);
            } else {
                $pdo->prepare('UPDATE donors SET donor_type=?, full_name=?, organization_name=?, email=?, phone=?, city=? WHERE id=?')
                    ->execute([$donorType, $name, $org ?: null, $email, $phone, $city ?: null, $id]);
            }
            audit_log('donor_updated', 'donor', $id, ['name' => $name]);
            flash_set('success', 'Donor details updated.');
        } else {
            flash_set('danger', 'Invalid donor details.');
        }
    }
    header('Location: donors.php');
    exit;
}

$page = isset($_GET['page']) && ctype_digit((string)$_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 12;

$cnt = $pdo->prepare("SELECT COUNT(*) FROM donors dn WHERE $whereSql");
$cnt->execute($params);
$total = (int)$cnt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    "SELECT dn.*,
            COALESCE(SUM(CASE WHEN d.status='paid' THEN d.amount_paise ELSE 0 END), 0) AS paid_paise,
            COUNT(d.id) AS txn_count
     FROM donors dn
     LEFT JOIN donations d ON d.donor_id = dn.id
     WHERE $whereSql
     GROUP BY dn.id
     ORDER BY dn.id DESC
     LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$donors = $stmt->fetchAll();

// KPI Stats
$kpiTotal = (int)$pdo->query('SELECT COUNT(*) FROM donors')->fetchColumn();
$kpiInd = (int)$pdo->query("SELECT COUNT(*) FROM donors WHERE donor_type='individual'")->fetchColumn();
$kpiCorp = (int)$pdo->query("SELECT COUNT(*) FROM donors WHERE donor_type='corporate'")->fetchColumn();
$kpiContributed = ((float)$pdo->query("SELECT COALESCE(SUM(amount_paise), 0) FROM donations WHERE status='paid'")->fetchColumn()) / 100;

$filterQuery = array_filter(['q' => $search ?: null, 'type' => $typeF ?: null]);

$adminActive = 'donors';
$adminHeading = 'Donors Directory';
require_once __DIR__ . '/includes/layout_top.php';
?>

<!-- KPI Row -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0d6efd;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Total Donors</div><div class="fs-3 fw-bold text-dark lh-1"><?php echo $kpiTotal; ?></div></div>
                <span class="erp-kpi-icon bg-primary-subtle text-primary"><i class="fa-solid fa-user-check"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0dcaf0;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Individual Donors</div><div class="fs-3 fw-bold text-dark lh-1"><?php echo $kpiInd; ?></div></div>
                <span class="erp-kpi-icon bg-info-subtle text-info"><i class="fa-solid fa-user"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#f59e0b;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Corporate Donors</div><div class="fs-3 fw-bold text-dark lh-1"><?php echo $kpiCorp; ?></div></div>
                <span class="erp-kpi-icon bg-warning-subtle text-warning"><i class="fa-solid fa-building"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#198754;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Total Contributions</div><div class="fs-4 fw-bold text-success lh-1">INR <?php echo number_format($kpiContributed, 0); ?></div></div>
                <span class="erp-kpi-icon bg-success-subtle text-success"><i class="fa-solid fa-indian-rupee-sign"></i></span>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 p-3 p-md-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold mb-0">Registered Donors (<?php echo $total; ?>)</h2>
            <small class="text-muted">Manage individual &amp; corporate donor profiles and contribution totals</small>
        </div>
        <div class="d-flex flex-wrap gap-2 no-print">
            <a href="donors.php?<?php echo e(http_build_query(array_merge($filterQuery, ['export' => 'csv']))); ?>" class="btn btn-sm btn-outline-success rounded-pill px-3"><i class="fa-solid fa-file-excel me-1"></i> CSV</a>
            <a href="donors.php?<?php echo e(http_build_query(array_merge($filterQuery, ['export' => 'pdf']))); ?>" class="btn btn-sm btn-outline-dark rounded-pill px-3"><i class="fa-solid fa-file-pdf me-1"></i> PDF</a>
            <button type="button" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#addDonorModal">
                <i class="fa-solid fa-user-plus me-1"></i> Add Donor
            </button>
        </div>
    </div>

    <form method="GET" class="row g-2 mb-3 no-print bg-light p-2 rounded-3">
        <div class="col-md-6"><input type="text" name="q" class="form-control form-control-sm" placeholder="Search donor name, organization, email, phone, city..." value="<?php echo e($search); ?>"></div>
        <div class="col-md-3">
            <select name="type" class="form-select form-select-sm">
                <option value="">All Types</option>
                <option value="individual" <?php echo $typeF==='individual'?'selected':''; ?>>Individual</option>
                <option value="corporate" <?php echo $typeF==='corporate'?'selected':''; ?>>Corporate</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-1">
            <button class="btn btn-sm btn-success w-100 fw-semibold" type="submit">Filter</button>
            <?php if ($search !== '' || $typeF !== ''): ?>
                <a href="donors.php" class="btn btn-sm btn-outline-secondary">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if (empty($donors)): ?>
        <div class="text-center py-5">
            <div class="text-muted mb-2"><i class="fa-solid fa-users fa-2x"></i></div>
            <h3 class="h6 fw-bold mb-1">No Donors Found</h3>
            <p class="small text-muted mb-0">Register a donor above or record a donation to populate the donors directory.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-uppercase text-muted">
                    <tr><th>Donor</th><th>Contact &amp; City</th><th>Type</th><th>Txns</th><th>Total Contributed</th><th class="no-print text-end">Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($donors as $dn): ?>
                        <tr>
                            <td class="small">
                                <div class="fw-bold text-dark"><?php echo e($dn['full_name']); ?></div>
                                <?php if ($dn['organization_name']): ?><div class="text-muted"><?php echo e($dn['organization_name']); ?></div><?php endif; ?>
                                <?php if ($dn['pan_masked']): ?><span class="badge bg-light text-muted border" style="font-size:0.7rem;">PAN: <?php echo e($dn['pan_masked']); ?></span><?php endif; ?>
                            </td>
                            <td class="small">
                                <div><?php echo e($dn['email']); ?></div>
                                <div class="text-muted"><?php echo e($dn['phone']); ?><?php echo $dn['city'] ? ' &middot; ' . e($dn['city']) : ''; ?></div>
                            </td>
                            <td><span class="badge bg-<?php echo $dn['donor_type']==='corporate'?'primary':'light text-dark border'; ?>"><?php echo e(ucfirst($dn['donor_type'])); ?></span></td>
                            <td class="small fw-semibold"><?php echo (int)$dn['txn_count']; ?></td>
                            <td class="small fw-bold text-success">INR <?php echo number_format(((int)$dn['paid_paise']) / 100, 2); ?></td>
                            <td class="no-print text-end text-nowrap">
                                <div class="d-inline-flex gap-1">
                                    <a href="donations.php?q=<?php echo urlencode($dn['email']); ?>" class="btn btn-sm btn-outline-primary py-0 px-2" title="View Donations">Donations</a>
                                    <button type="button"
                                            class="btn btn-sm btn-outline-secondary py-0 px-2 btn-edit-donor"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editDonorModal"
                                            data-id="<?php echo (int)$dn['id']; ?>"
                                            data-type="<?php echo e($dn['donor_type']); ?>"
                                            data-name="<?php echo e($dn['full_name']); ?>"
                                            data-org="<?php echo e((string)$dn['organization_name']); ?>"
                                            data-email="<?php echo e($dn['email']); ?>"
                                            data-phone="<?php echo e($dn['phone']); ?>"
                                            data-city="<?php echo e((string)$dn['city']); ?>"
                                            title="Edit Donor">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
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
                        <a class="page-link" href="donors.php?<?php echo e(http_build_query(array_merge($filterQuery, ['page' => $p]))); ?>"><?php echo $p; ?></a>
                    </li>
                <?php endfor; ?>
            </ul></nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Add Donor Modal -->
<div class="modal fade" id="addDonorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold">Add New Donor</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="create">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Donor Type</label>
                            <select name="donor_type" class="form-select form-select-sm"><option value="individual">Individual</option><option value="corporate">Corporate</option></select>
                        </div>
                        <div class="col-md-6"><label class="form-label small fw-bold">City</label><input type="text" name="city" class="form-control form-control-sm" placeholder="e.g. Haldwani"></div>
                        <div class="col-12"><label class="form-label small fw-bold">Full Name *</label><input type="text" name="full_name" class="form-control form-control-sm" required></div>
                        <div class="col-12"><label class="form-label small fw-bold">Organization (if Corporate)</label><input type="text" name="organization_name" class="form-control form-control-sm"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">Email *</label><input type="email" name="email" class="form-control form-control-sm" required></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">Phone (10+ digits) *</label><input type="tel" name="phone" class="form-control form-control-sm" required></div>
                        <div class="col-12"><label class="form-label small fw-bold">PAN (Optional, stored masked)</label><input type="text" name="pan_input" class="form-control form-control-sm" maxlength="10" placeholder="ABCDE1234F"></div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-success fw-bold rounded-pill px-4">Add Donor</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Donor Modal -->
<div class="modal fade" id="editDonorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold">Edit Donor Profile</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" id="edId" value="">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Donor Type</label>
                            <select name="donor_type" id="edType" class="form-select form-select-sm"><option value="individual">Individual</option><option value="corporate">Corporate</option></select>
                        </div>
                        <div class="col-md-6"><label class="form-label small fw-bold">City</label><input type="text" name="city" id="edCity" class="form-control form-control-sm"></div>
                        <div class="col-12"><label class="form-label small fw-bold">Full Name *</label><input type="text" name="full_name" id="edName" class="form-control form-control-sm" required></div>
                        <div class="col-12"><label class="form-label small fw-bold">Organization</label><input type="text" name="organization_name" id="edOrg" class="form-control form-control-sm"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">Email *</label><input type="email" name="email" id="edEmail" class="form-control form-control-sm" required></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">Phone *</label><input type="tel" name="phone" id="edPhone" class="form-control form-control-sm" required></div>
                        <div class="col-12"><label class="form-label small fw-bold">Update PAN (Optional, stored masked)</label><input type="text" name="pan_input" class="form-control form-control-sm" maxlength="10" placeholder="Leave blank to keep existing"></div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-success fw-bold rounded-pill px-4">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.btn-edit-donor').forEach(function (btn) {
    btn.addEventListener('click', function () {
        document.getElementById('edId').value = btn.getAttribute('data-id');
        document.getElementById('edType').value = btn.getAttribute('data-type');
        document.getElementById('edName').value = btn.getAttribute('data-name');
        document.getElementById('edOrg').value = btn.getAttribute('data-org');
        document.getElementById('edEmail').value = btn.getAttribute('data-email');
        document.getElementById('edPhone').value = btn.getAttribute('data-phone');
        document.getElementById('edCity').value = btn.getAttribute('data-city');
    });
});
</script>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
