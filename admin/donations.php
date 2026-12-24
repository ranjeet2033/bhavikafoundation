<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
$adminUser = require_permission('donations');

$pdo = db();

$search = clean_str($_GET['q'] ?? '', 100);
$statusF = in_array($_GET['status'] ?? '', ['created', 'paid', 'failed', 'refunded'], true) ? $_GET['status'] : '';
$gwF = in_array($_GET['gw'] ?? '', ['razorpay', 'upi', 'bank_transfer'], true) ? $_GET['gw'] : '';

$where = ['1=1'];
$params = [];
if ($search !== '') {
    $where[] = '(d.receipt_no LIKE ? OR d.transaction_id LIKE ? OR d.razorpay_payment_id LIKE ? OR dn.full_name LIKE ? OR dn.email LIKE ?)';
    $like = "%$search%";
    array_push($params, $like, $like, $like, $like, $like);
}
if ($statusF !== '') {
    $where[] = 'd.status = ?';
    $params[] = $statusF;
}
if ($gwF !== '') {
    $where[] = 'd.payment_gateway = ?';
    $params[] = $gwF;
}
$whereSql = implode(' AND ', $where);

if (isset($_GET['export']) && ($_GET['export'] === 'csv' || $_GET['export'] === 'pdf')) {
    $exp = $pdo->prepare(
        "SELECT d.receipt_no, d.transaction_id, dn.full_name, dn.email, dn.phone, d.purpose, d.payment_gateway, d.razorpay_payment_id, (d.amount_paise/100) AS amt, d.status, COALESCE(d.paid_at, d.created_at) AS dt
         FROM donations d INNER JOIN donors dn ON dn.id = d.donor_id
         WHERE $whereSql ORDER BY d.id DESC"
    );
    $exp->execute($params);
    $rows = $exp->fetchAll();

    if ($_GET['export'] === 'csv') {
        audit_log('donations_exported_csv', 'donation');
        admin_export_csv('bhavika_donations_' . date('Ymd') . '.csv', ['Receipt No', 'Transaction ID', 'Donor Name', 'Email', 'Phone', 'Purpose', 'Gateway', 'Payment Ref', 'Amount INR', 'Status', 'Date'], array_map('array_values', $rows));
    } else {
        ob_start();
        echo '<html><head><meta charset="UTF-8"><style>body{font-family:DejaVu Sans,sans-serif;font-size:11px;}table{width:100%;border-collapse:collapse;}th,td{border:1px solid #cbd5e1;padding:6px;text-align:left;}th{background:#14532D;color:#fff;}</style></head><body>';
        echo '<h2>Bhavika Welfare Foundation — Donations Report (' . date('d M Y') . ')</h2>';
        echo '<table><thead><tr><th>Receipt No</th><th>Donor</th><th>Purpose</th><th>Gateway</th><th>Amount (INR)</th><th>Status</th><th>Date</th></tr></thead><tbody>';
        foreach ($rows as $r) {
            echo '<tr><td>' . e($r['receipt_no']) . '</td><td>' . e($r['full_name']) . '</td><td>' . e($r['purpose']) . '</td><td>' . e(strtoupper($r['payment_gateway'])) . '</td><td><strong>' . number_format((float)$r['amt'], 2) . '</strong></td><td>' . e(ucfirst($r['status'])) . '</td><td>' . e(date('d M Y', strtotime($r['dt']))) . '</td></tr>';
        }
        echo '</tbody></table></body></html>';
        $html = ob_get_clean();
        audit_log('donations_exported_pdf', 'donation');
        stream_pdf_from_html($html, 'bhavika_donations_' . date('Ymd') . '.pdf', 'A4', 'landscape');
    }
}

$adminActive = 'donations';
$adminHeading = 'Donations, Campaigns & Transactions';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $action = $_POST['action'] ?? 'manual_donation';
    if ($action === 'create_campaign') {
        $title = clean_str($_POST['title'] ?? '', 180);
        $projId = (int)($_POST['project_id'] ?? 0) ?: null;
        $goal = max(0, (float)($_POST['goal_amount'] ?? 0));
        $start = clean_str($_POST['start_date'] ?? date('Y-m-d'), 20) ?: date('Y-m-d');
        $end = clean_str($_POST['end_date'] ?? '', 20) ?: null;
        $desc = clean_str($_POST['description'] ?? '', 1000);
        if ($title !== '') {
            $code = 'BWF-CMP-' . strtoupper(bin2hex(random_bytes(2)));
            $pdo->prepare('INSERT INTO fundraising_campaigns (campaign_code, project_id, title, goal_amount, start_date, end_date, status, description) VALUES (?, ?, ?, ?, ?, ?, "active", ?)')
                ->execute([$code, $projId, $title, $goal, $start, $end, $desc ?: null]);
            audit_log('campaign_created', 'fundraising_campaign', $code, ['title' => $title]);
            flash_set('success', 'Fundraising campaign created: ' . $code);
        }
    } elseif ($action === 'toggle_campaign') {
        $cid = (int)($_POST['id'] ?? 0);
        $newSt = in_array($_POST['status'] ?? '', ['active', 'paused', 'completed'], true) ? $_POST['status'] : 'active';
        if ($cid > 0) {
            $pdo->prepare('UPDATE fundraising_campaigns SET status = ? WHERE id = ?')->execute([$newSt, $cid]);
            audit_log('campaign_status_updated', 'fundraising_campaign', $cid, ['status' => $newSt]);
            flash_set('success', 'Campaign status updated to ' . ucfirst($newSt) . '.');
        }
    } else {
        $name = clean_str($_POST['full_name'] ?? '', 120);
        $email = strtolower(clean_str($_POST['email'] ?? '', 150));
        $phone = clean_str($_POST['phone'] ?? '', 30);
        $amount = (float)($_POST['amount'] ?? 0);
        $purpose = clean_str($_POST['purpose'] ?? 'General Welfare Fund', 160);
        $gateway = in_array($_POST['payment_gateway'] ?? '', ['bank_transfer', 'upi'], true) ? $_POST['payment_gateway'] : 'upi';
        $ref = clean_str($_POST['ref_id'] ?? '', 100);
        $projectId = (int)($_POST['project_id'] ?? 0) ?: null;

        if ($name !== '' && valid_email($email) && valid_phone($phone) && $amount >= 10) {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT id FROM donors WHERE email = ? AND phone = ? LIMIT 1');
            $stmt->execute([$email, $phone]);
            $donorId = $stmt->fetchColumn();
            if (!$donorId) {
                $pdo->prepare('INSERT INTO donors (donor_type, full_name, email, phone) VALUES ("individual", ?, ?, ?)')
                    ->execute([$name, $email, $phone]);
                $donorId = (int)$pdo->lastInsertId();
            }
            $rcpt = 'BWF/RCPT/' . date('Y') . '/' . strtoupper(bin2hex(random_bytes(3)));
            $txnId = 'BWF-TXN-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $qr = generate_qr_token(16);
            $is80g = (IS_80G_REGISTERED && REG_80G_NUMBER !== '') ? 1 : 0;

            $pdo->prepare(
                'INSERT INTO donations (donor_id, project_id, receipt_no, transaction_id, payment_gateway, razorpay_payment_id, amount_paise, purpose, is_80g_eligible, currency, status, qr_token, paid_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "INR", "paid", ?, NOW())'
            )->execute([$donorId, $projectId, $rcpt, $txnId, $gateway, $ref ?: null, (int)round($amount * 100), $purpose, $is80g, $qr]);
            if ($projectId) {
                $pdo->prepare('UPDATE csr_projects SET funding_received = funding_received + ? WHERE id = ?')->execute([$amount, $projectId]);
            }
            $pdo->commit();
            audit_log('manual_donation_recorded', 'donation', $rcpt, ['amount' => $amount]);
            flash_set('success', 'Donation recorded: ' . $rcpt);
        } else {
            flash_set('danger', 'Invalid donor details or amount (minimum INR 10).');
        }
    }
    header('Location: donations.php');
    exit;
}

$page = isset($_GET['page']) && ctype_digit((string)$_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 10;

$cntStmt = $pdo->prepare("SELECT COUNT(*) FROM donations d INNER JOIN donors dn ON dn.id = d.donor_id WHERE $whereSql");
$cntStmt->execute($params);
$totalRows = (int)$cntStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$dStmt = $pdo->prepare(
    "SELECT d.*, dn.full_name, dn.email, dn.phone, p.title AS project_title
     FROM donations d
     INNER JOIN donors dn ON dn.id = d.donor_id
     LEFT JOIN csr_projects p ON p.id = d.project_id
     WHERE $whereSql ORDER BY d.id DESC LIMIT $perPage OFFSET $offset"
);
$dStmt->execute($params);
$donations = $dStmt->fetchAll();

$projects = $pdo->query('SELECT id, title FROM csr_projects ORDER BY id ASC')->fetchAll();
$campaigns = $pdo->query('SELECT * FROM fundraising_campaigns ORDER BY id DESC')->fetchAll();

// KPI Stats
$kpiTotalInr = ((float)$pdo->query("SELECT COALESCE(SUM(amount_paise), 0) FROM donations WHERE status='paid'")->fetchColumn()) / 100;
$kpiPaidCount = (int)$pdo->query("SELECT COUNT(*) FROM donations WHERE status='paid'")->fetchColumn();
$kpiDonorsCount = (int)$pdo->query("SELECT COUNT(*) FROM donors")->fetchColumn();
$kpiActiveCamps = (int)$pdo->query("SELECT COUNT(*) FROM fundraising_campaigns WHERE status='active'")->fetchColumn();

$filterQuery = array_filter(['q' => $search ?: null, 'status' => $statusF ?: null, 'gw' => $gwF ?: null]);

require_once __DIR__ . '/includes/layout_top.php';
?>

<!-- KPI Row -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#198754;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Total Verified Donations</div><div class="fs-4 fw-bold text-success lh-1">INR <?php echo number_format($kpiTotalInr, 0); ?></div></div>
                <span class="erp-kpi-icon bg-success-subtle text-success"><i class="fa-solid fa-hand-holding-heart"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0d6efd;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Paid Transactions</div><div class="fs-3 fw-bold text-dark lh-1"><?php echo $kpiPaidCount; ?></div></div>
                <span class="erp-kpi-icon bg-primary-subtle text-primary"><i class="fa-solid fa-receipt"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0dcaf0;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Registered Donors</div><div class="fs-3 fw-bold text-dark lh-1"><?php echo $kpiDonorsCount; ?></div></div>
                <span class="erp-kpi-icon bg-info-subtle text-info"><i class="fa-solid fa-user-check"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#f59e0b;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Active Campaigns</div><div class="fs-3 fw-bold text-warning lh-1"><?php echo $kpiActiveCamps; ?></div></div>
                <span class="erp-kpi-icon bg-warning-subtle text-warning"><i class="fa-solid fa-bullhorn"></i></span>
            </div>
        </div>
    </div>
</div>

<!-- Full-Width Donations & Transactions -->
<div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold mb-0">Donations &amp; Transactions (<?php echo $totalRows; ?>)</h2>
            <small class="text-muted">Verified online &amp; manual receipts with QR authentication</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="donations.php?<?php echo e(http_build_query(array_merge($filterQuery, ['export' => 'csv']))); ?>" class="btn btn-sm btn-outline-success rounded-pill px-3"><i class="fa-solid fa-file-excel me-1"></i> CSV</a>
            <a href="donations.php?<?php echo e(http_build_query(array_merge($filterQuery, ['export' => 'pdf']))); ?>" class="btn btn-sm btn-outline-dark rounded-pill px-3"><i class="fa-solid fa-file-pdf me-1"></i> PDF</a>
            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#addCampaignModal">
                <i class="fa-solid fa-bullhorn me-1"></i> New Campaign
            </button>
            <button type="button" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#addDonationModal">
                <i class="fa-solid fa-plus me-1"></i> Record Donation
            </button>
        </div>
    </div>

            <form method="GET" class="row g-2 mb-3 bg-light p-2 rounded-3">
                <div class="col-md-5"><input type="text" name="q" class="form-control form-control-sm" placeholder="Search receipt, txn ID, donor..." value="<?php echo e($search); ?>"></div>
                <div class="col-md-2">
                    <select name="gw" class="form-select form-select-sm">
                        <option value="">Gateway</option>
                        <option value="razorpay" <?php echo $gwF==='razorpay'?'selected':''; ?>>Razorpay</option>
                        <option value="upi" <?php echo $gwF==='upi'?'selected':''; ?>>UPI</option>
                        <option value="bank_transfer" <?php echo $gwF==='bank_transfer'?'selected':''; ?>>Bank</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">Status</option>
                        <?php foreach (['paid' => 'Paid', 'created' => 'Created', 'failed' => 'Failed', 'refunded' => 'Refunded'] as $st => $sl): ?>
                            <option value="<?php echo $st; ?>" <?php echo $statusF===$st?'selected':''; ?>><?php echo $sl; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-1">
                    <button class="btn btn-sm btn-success w-100 fw-semibold" type="submit">Filter</button>
                    <?php if ($search !== '' || $statusF !== '' || $gwF !== ''): ?>
                        <a href="donations.php" class="btn btn-sm btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </div>
            </form>

            <?php if (empty($donations)): ?>
                <div class="text-center py-4 text-muted small">
                    <i class="fa-solid fa-hand-holding-heart fa-2x mb-2 d-block"></i>
                    No donations recorded yet.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-uppercase text-muted">
                            <tr><th>Receipt &amp; Txn ID</th><th>Donor &amp; Purpose</th><th>Amount</th><th>Status</th><th class="text-end">Actions</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($donations as $d): ?>
                                <tr>
                                    <td class="small">
                                        <div class="fw-bold text-dark"><?php echo e($d['receipt_no']); ?></div>
                                        <span class="text-muted"><?php echo e($d['transaction_id'] ?: $d['razorpay_payment_id']); ?></span>
                                    </td>
                                    <td class="small">
                                        <div class="fw-semibold"><?php echo e($d['full_name']); ?></div>
                                        <span class="text-muted"><?php echo e($d['purpose'] ?: 'General Welfare'); ?></span>
                                    </td>
                                    <td class="small">
                                        <div class="fw-bold text-success">INR <?php echo number_format(((int)$d['amount_paise']) / 100, 2); ?></div>
                                        <span class="text-muted"><?php echo e(strtoupper($d['payment_gateway'])); ?></span>
                                    </td>
                                    <td><span class="badge bg-<?php echo $d['status']==='paid'?'success':($d['status']==='failed'?'danger':'secondary'); ?>"><?php echo e(ucfirst($d['status'])); ?></span></td>
                                    <td class="text-end text-nowrap">
                                        <div class="d-inline-flex gap-1">
                                            <?php if (!empty($d['qr_token'])): ?>
                                                <a href="../verify/?t=<?php echo urlencode($d['qr_token']); ?>" target="_blank" class="btn btn-sm btn-outline-secondary py-0 px-2" title="Verify QR"><i class="fa-solid fa-qrcode"></i></a>
                                            <?php endif; ?>
                                            <a href="print-receipt.php?id=<?php echo (int)$d['id']; ?>" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2">View</a>
                                            <a href="print-receipt.php?id=<?php echo (int)$d['id']; ?>&pdf=1" class="btn btn-sm btn-outline-success py-0 px-2">PDF</a>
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
                                <a class="page-link" href="donations.php?<?php echo e(http_build_query(array_merge($filterQuery, ['page' => $p]))); ?>"><?php echo $p; ?></a>
                            </li>
                        <?php endfor; ?>
                    </ul></nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>

<!-- Fundraising Campaigns -->
<div class="card border-0 shadow-sm rounded-4 p-3 p-md-4">
    <h2 class="h6 fw-bold mb-3"><i class="fa-solid fa-bullhorn text-success me-2"></i>Fundraising Campaigns (<?php echo count($campaigns); ?>)</h2>
    <?php if (empty($campaigns)): ?>
        <p class="small text-muted mb-0">No fundraising campaigns launched yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light small"><tr><th>Code</th><th>Campaign</th><th>Progress</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                <tbody>
                    <?php foreach ($campaigns as $c): ?>
                        <?php
                        $goal = max(1.0, (float)$c['goal_amount']);
                        $pct = min(100, (int)round(((float)$c['raised_amount'] / $goal) * 100));
                        ?>
                        <tr>
                            <td class="small fw-semibold"><?php echo e($c['campaign_code']); ?></td>
                            <td class="small"><?php echo e($c['title']); ?></td>
                            <td class="small" style="min-width:140px;">
                                <div>INR <?php echo number_format((float)$c['raised_amount'], 0); ?> / <?php echo number_format((float)$c['goal_amount'], 0); ?></div>
                                <div class="progress mt-1" style="height:5px;"><div class="progress-bar bg-success" style="width:<?php echo $pct; ?>%"></div></div>
                            </td>
                            <td><span class="badge bg-<?php echo $c['status']==='active'?'success':($c['status']==='completed'?'primary':'secondary'); ?>"><?php echo e(ucfirst($c['status'])); ?></span></td>
                            <td class="text-end">
                                <form method="POST" class="d-inline-flex gap-1">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="toggle_campaign">
                                    <input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>">
                                    <select name="status" class="form-select form-select-sm py-0" style="width:105px;font-size:0.75rem;">
                                        <?php foreach (['active', 'paused', 'completed'] as $cst): ?>
                                            <option value="<?php echo $cst; ?>" <?php echo $c['status']===$cst?'selected':''; ?>><?php echo ucfirst($cst); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size:0.75rem;">Save</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Record Donation Modal -->
<div class="modal fade" id="addDonationModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold"><i class="fa-solid fa-indian-rupee-sign text-success me-2"></i>Record Bank / UPI Donation</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="manual_donation">
                    <div class="row g-3">
                        <div class="col-md-4"><label class="form-label small fw-bold">Donor Name *</label><input type="text" name="full_name" class="form-control form-control-sm" required></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Email *</label><input type="email" name="email" class="form-control form-control-sm" required></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Mobile *</label><input type="tel" name="phone" class="form-control form-control-sm" required></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Amount (INR) *</label><input type="number" step="0.01" min="10" name="amount" class="form-control form-control-sm" required></div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Method</label>
                            <select name="payment_gateway" class="form-select form-select-sm"><option value="upi">UPI QR</option><option value="bank_transfer">Bank Transfer</option></select>
                        </div>
                        <div class="col-md-4"><label class="form-label small fw-bold">UTR / Reference</label><input type="text" name="ref_id" class="form-control form-control-sm" placeholder="Optional UTR / Ref ID"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">Purpose</label><input type="text" name="purpose" class="form-control form-control-sm" value="General Welfare Fund"></div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Project (Optional)</label>
                            <select name="project_id" class="form-select form-select-sm">
                                <option value="">General Welfare Fund</option>
                                <?php foreach ($projects as $p): ?>
                                    <option value="<?php echo (int)$p['id']; ?>"><?php echo e($p['title']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-success btn-sm fw-bold rounded-pill px-4" type="submit">Save Donation &amp; Receipt</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Create Fundraising Campaign Modal -->
<div class="modal fade" id="addCampaignModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold"><i class="fa-solid fa-bullhorn text-success me-2"></i>Create Fundraising Campaign</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="create_campaign">
                    <div class="mb-3"><label class="form-label small fw-bold">Campaign Title *</label><input type="text" name="title" class="form-control form-control-sm" required></div>
                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-6"><label class="form-label small fw-bold">Goal (INR)</label><input type="number" step="0.01" min="0" name="goal_amount" class="form-control form-control-sm" value="50000"></div>
                        <div class="col-12 col-sm-6"><label class="form-label small fw-bold">Start Date</label><input type="date" name="start_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Linked Project</label>
                        <select name="project_id" class="form-select form-select-sm">
                            <option value="">General</option>
                            <?php foreach ($projects as $p): ?>
                                <option value="<?php echo (int)$p['id']; ?>"><?php echo e($p['title']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-1"><label class="form-label small fw-bold">Description</label><textarea name="description" rows="2" class="form-control form-control-sm"></textarea></div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-dark btn-sm fw-bold rounded-pill px-4" type="submit">Launch Campaign</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
