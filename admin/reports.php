<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
$adminUser = require_permission('reports');

$pdo = db();
$type = clean_str($_GET['report'] ?? '', 40);
$previewKey = clean_str($_GET['preview'] ?? '', 40);
$format = clean_str($_GET['format'] ?? '', 10);
$fromDate = clean_str($_GET['from'] ?? '', 20);
$toDate = clean_str($_GET['to'] ?? '', 20);
if ($fromDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
    $fromDate = '';
}
if ($toDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
    $toDate = '';
}

$buildReport = static function (PDO $pdo, string $repKey, string $fromDate, string $toDate): ?array {
    $title = '';
    $headers = [];
    $rows = [];

    if ($repKey === 'donations') {
        $title = 'Donation Report';
        $headers = ['Receipt No', 'Donor', 'Purpose', 'Gateway', 'Amount INR', 'Status', 'Date'];
        $w = ['1=1'];
        $p = [];
        if ($fromDate !== '') {
            $w[] = 'DATE(COALESCE(d.paid_at, d.created_at)) >= ?';
            $p[] = $fromDate;
        }
        if ($toDate !== '') {
            $w[] = 'DATE(COALESCE(d.paid_at, d.created_at)) <= ?';
            $p[] = $toDate;
        }
        $st = $pdo->prepare('SELECT d.receipt_no, dn.full_name, COALESCE(d.purpose,"General"), d.payment_gateway, (d.amount_paise/100), d.status, COALESCE(d.paid_at, d.created_at) FROM donations d INNER JOIN donors dn ON dn.id=d.donor_id WHERE ' . implode(' AND ', $w) . ' ORDER BY d.id DESC');
        $st->execute($p);
        $rows = $st->fetchAll(PDO::FETCH_NUM);
    } elseif ($repKey === 'donors') {
        $title = 'Donor Report';
        $headers = ['Type', 'Full Name', 'Organization', 'Email', 'Phone', 'Transactions', 'Total Paid INR'];
        $rows = $pdo->query('SELECT dn.donor_type, dn.full_name, COALESCE(dn.organization_name,"-"), dn.email, dn.phone, COUNT(d.id), COALESCE(SUM(CASE WHEN d.status="paid" THEN d.amount_paise ELSE 0 END),0)/100 FROM donors dn LEFT JOIN donations d ON d.donor_id=dn.id GROUP BY dn.id ORDER BY dn.id DESC')->fetchAll(PDO::FETCH_NUM);
    } elseif ($repKey === 'project_funding') {
        $title = 'Project-Wise Funding Report';
        $headers = ['Code', 'Project', 'Category', 'Budget INR', 'Requirement INR', 'Received INR', 'Status'];
        $rows = $pdo->query('SELECT project_code, title, focus_area, budget_amount, funding_requirement, funding_received, status FROM csr_projects ORDER BY id DESC')->fetchAll(PDO::FETCH_NUM);
    } elseif ($repKey === 'transactions') {
        $title = 'Payment Transactions Report';
        $headers = ['Transaction ID', 'Order ID', 'Payment Ref', 'Gateway', 'Amount INR', 'Status', 'Timestamp'];
        $w = ['1=1'];
        $p = [];
        if ($fromDate !== '') {
            $w[] = 'DATE(created_at) >= ?';
            $p[] = $fromDate;
        }
        if ($toDate !== '') {
            $w[] = 'DATE(created_at) <= ?';
            $p[] = $toDate;
        }
        $st = $pdo->prepare('SELECT COALESCE(transaction_id,"-"), COALESCE(razorpay_order_id,"-"), COALESCE(razorpay_payment_id,"-"), payment_gateway, (amount_paise/100), status, created_at FROM donations WHERE ' . implode(' AND ', $w) . ' ORDER BY id DESC');
        $st->execute($p);
        $rows = $st->fetchAll(PDO::FETCH_NUM);
    } elseif ($repKey === 'utilization') {
        $title = 'Fund Utilization Report';
        $headers = ['Code', 'Project', 'Budget INR', 'Received INR', 'Utilized INR', 'Balance INR', 'Status'];
        $rows = $pdo->query('SELECT project_code, title, budget_amount, funding_received, utilized_amount, (funding_received - utilized_amount), status FROM csr_projects ORDER BY id DESC')->fetchAll(PDO::FETCH_NUM);
    } elseif ($repKey === 'csr_partnerships') {
        $title = 'CSR Partnership Report';
        $headers = ['Company', 'Contact Person', 'Designation', 'Email', 'CSR Interest', 'Proposed Funding', 'Follow-Up', 'Status'];
        $w = ['1=1'];
        $p = [];
        if ($fromDate !== '') {
            $w[] = 'DATE(created_at) >= ?';
            $p[] = $fromDate;
        }
        if ($toDate !== '') {
            $w[] = 'DATE(created_at) <= ?';
            $p[] = $toDate;
        }
        $st = $pdo->prepare('SELECT company_name, contact_person, COALESCE(designation,"-"), email, focus_area, COALESCE(estimated_budget,"-"), COALESCE(follow_up_date,"-"), status FROM csr_inquiries WHERE ' . implode(' AND ', $w) . ' ORDER BY id DESC');
        $st->execute($p);
        $rows = $st->fetchAll(PDO::FETCH_NUM);
    } elseif ($repKey === 'employees') {
        $title = 'Employee Directory Report';
        $headers = ['Emp Code', 'Full Name', 'Designation', 'Department', 'Type', 'Joining Date', 'CTC INR', 'Status'];
        $rows = $pdo->query('SELECT e.emp_code, e.full_name, e.designation, COALESCE(d.name,"-"), e.employment_type, e.joining_date, e.salary_ctc, e.status FROM employees e LEFT JOIN departments d ON d.id=e.department_id ORDER BY e.id DESC')->fetchAll(PDO::FETCH_NUM);
    } elseif ($repKey === 'salary') {
        $title = 'Salary & Payroll Report';
        $headers = ['Emp Code', 'Employee', 'Pay Month', 'Basic', 'HRA', 'Allowances', 'Deductions', 'Net INR', 'Status'];
        $rows = $pdo->query('SELECT e.emp_code, e.full_name, s.pay_month, s.basic_salary, s.hra, s.allowances, s.deductions, s.net_salary, s.payment_status FROM salary_records s INNER JOIN employees e ON e.id=s.employee_id ORDER BY s.pay_month DESC, s.id DESC')->fetchAll(PDO::FETCH_NUM);
    } elseif ($repKey === 'documents') {
        $title = 'Company Documents Compliance Report';
        $headers = ['Doc UID', 'Title', 'Category', 'Ref No', 'Issue Date', 'Expiry Date', 'Visibility', 'Status'];
        $rows = $pdo->query('SELECT d.doc_uid, d.title, COALESCE(c.name, d.category), COALESCE(d.doc_number,"-"), COALESCE(d.issue_date,"-"), COALESCE(d.expiry_date,"-"), d.visibility, d.status FROM company_documents d LEFT JOIN document_categories c ON c.id=d.category_id ORDER BY d.id DESC')->fetchAll(PDO::FETCH_NUM);
    }

    if ($title === '') {
        return null;
    }
    return ['title' => $title, 'headers' => $headers, 'rows' => $rows];
};

if ($type !== '' && in_array($format, ['csv', 'pdf'], true)) {
    $rep = $buildReport($pdo, $type, $fromDate, $toDate);
    if ($rep) {
        audit_log('report_exported', 'report', $type . ':' . $format);
        if ($format === 'csv') {
            admin_export_csv('bwf_' . $type . '_' . date('Ymd') . '.csv', $rep['headers'], $rep['rows']);
        } else {
            ob_start();
            echo '<html><head><meta charset="UTF-8"><style>body{font-family:DejaVu Sans,sans-serif;font-size:10px;color:#1e293b;}table{width:100%;border-collapse:collapse;margin-top:12px;}th,td{border:1px solid #cbd5e1;padding:5px 6px;text-align:left;}th{background:#14532D;color:#fff;}</style></head><body>';
            echo '<div style="border-bottom:3px solid #14532D;padding-bottom:8px;margin-bottom:10px;">';
            echo '<h2 style="color:#14532D;margin:0 0 2px 0;">Bhavika Welfare Foundation — ' . e($rep['title']) . '</h2>';
            echo '<small>Section 8 Company | CIN: ' . e(get_setting('cin_number', 'U88900UT2026NPL021986')) . ' | Generated: ' . date('d M Y, h:i A') . '</small>';
            if ($fromDate !== '' || $toDate !== '') {
                echo '<br><small>Date Filter: ' . e($fromDate ?: 'Start') . ' to ' . e($toDate ?: 'Today') . '</small>';
            }
            echo '</div><table><thead><tr>';
            foreach ($rep['headers'] as $h) echo '<th>' . e($h) . '</th>';
            echo '</tr></thead><tbody>';
            foreach ($rep['rows'] as $r) {
                echo '<tr>';
                foreach ($r as $cell) echo '<td>' . e((string)$cell) . '</td>';
                echo '</tr>';
            }
            echo '</tbody></table></body></html>';
            stream_pdf_from_html(ob_get_clean(), 'bwf_' . $type . '_' . date('Ymd') . '.pdf', 'A4', 'landscape');
        }
    }
}

$previewData = $previewKey !== '' ? $buildReport($pdo, $previewKey, $fromDate, $toDate) : null;

if (isset($_GET['ajax_preview'])) {
    $ajaxKey = clean_str($_GET['ajax_preview'] ?? '', 40);
    $ajaxRep = $ajaxKey !== '' ? $buildReport($pdo, $ajaxKey, $fromDate, $toDate) : null;
    header('Content-Type: application/json; charset=UTF-8');
    if (!$ajaxRep) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Report not found']);
        exit;
    }
    $dp = array_filter(['from' => $fromDate ?: null, 'to' => $toDate ?: null]);
    echo json_encode([
        'ok' => true,
        'key' => $ajaxKey,
        'title' => $ajaxRep['title'],
        'headers' => $ajaxRep['headers'],
        'rows' => array_slice($ajaxRep['rows'], 0, 100),
        'total_rows' => count($ajaxRep['rows']),
        'csv_url' => 'reports.php?' . http_build_query(array_merge($dp, ['report' => $ajaxKey, 'format' => 'csv'])),
        'pdf_url' => 'reports.php?' . http_build_query(array_merge($dp, ['report' => $ajaxKey, 'format' => 'pdf'])),
    ]);
    exit;
}

$summary = [
    'donations_total' => ((int)$pdo->query("SELECT COALESCE(SUM(amount_paise),0) FROM donations WHERE status='paid'")->fetchColumn()) / 100,
    'donations_count' => (int)$pdo->query("SELECT COUNT(*) FROM donations WHERE status='paid'")->fetchColumn(),
    'donors_count' => (int)$pdo->query("SELECT COUNT(*) FROM donors")->fetchColumn(),
    'projects_budget' => (float)$pdo->query("SELECT COALESCE(SUM(budget_amount),0) FROM csr_projects")->fetchColumn(),
    'projects_received' => (float)$pdo->query("SELECT COALESCE(SUM(funding_received),0) FROM csr_projects")->fetchColumn(),
    'projects_utilized' => (float)$pdo->query("SELECT COALESCE(SUM(utilized_amount),0) FROM csr_projects")->fetchColumn(),
    'csr_enquiries' => (int)$pdo->query("SELECT COUNT(*) FROM csr_inquiries")->fetchColumn(),
    'txns_total' => (int)$pdo->query("SELECT COUNT(*) FROM donations")->fetchColumn(),
    'employees_active' => (int)$pdo->query("SELECT COUNT(*) FROM employees WHERE status='active'")->fetchColumn(),
    'salary_paid' => (float)$pdo->query("SELECT COALESCE(SUM(net_salary),0) FROM salary_records WHERE payment_status='paid'")->fetchColumn(),
    'docs_total' => (int)$pdo->query("SELECT COUNT(*) FROM company_documents")->fetchColumn(),
];

$reportCards = [
    ['key' => 'donations', 'icon' => 'fa-hand-holding-heart', 'color' => 'success', 'title' => 'Donation Reports', 'desc' => 'INR ' . number_format($summary['donations_total'], 2) . ' across ' . $summary['donations_count'] . ' paid receipt(s).'],
    ['key' => 'donors', 'icon' => 'fa-user-check', 'color' => 'primary', 'title' => 'Donor Reports', 'desc' => $summary['donors_count'] . ' registered individual & corporate donor(s).'],
    ['key' => 'project_funding', 'icon' => 'fa-diagram-project', 'color' => 'info', 'title' => 'Project-Wise Funding', 'desc' => 'Budget vs funding requirement & received per CSR project.'],
    ['key' => 'transactions', 'icon' => 'fa-receipt', 'color' => 'dark', 'title' => 'Payment Transactions', 'desc' => $summary['txns_total'] . ' total gateway & manual transaction log(s).'],
    ['key' => 'utilization', 'icon' => 'fa-chart-pie', 'color' => 'warning', 'title' => 'Fund Utilization', 'desc' => 'Utilized INR ' . number_format($summary['projects_utilized'], 2) . ' against INR ' . number_format($summary['projects_received'], 2) . ' received.'],
    ['key' => 'csr_partnerships', 'icon' => 'fa-handshake', 'color' => 'success', 'title' => 'CSR Partnership Reports', 'desc' => $summary['csr_enquiries'] . ' corporate CSR enquiry & follow-up record(s).'],
    ['key' => 'employees', 'icon' => 'fa-users', 'color' => 'primary', 'title' => 'Employee Directory', 'desc' => $summary['employees_active'] . ' active staff member(s) & department details.'],
    ['key' => 'salary', 'icon' => 'fa-indian-rupee-sign', 'color' => 'dark', 'title' => 'Salary & Payroll', 'desc' => 'INR ' . number_format($summary['salary_paid'], 2) . ' total disbursed payroll.'],
    ['key' => 'documents', 'icon' => 'fa-folder-open', 'color' => 'info', 'title' => 'Compliance Documents', 'desc' => $summary['docs_total'] . ' statutory & internal filing record(s).'],
];

$dateParams = array_filter(['from' => $fromDate ?: null, 'to' => $toDate ?: null]);

$adminActive = 'reports';
$adminHeading = 'Reports & Analytics Center';
require_once __DIR__ . '/includes/layout_top.php';
?>

<!-- KPI Row -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#198754;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Verified Donations</div><div class="fs-4 fw-bold text-success lh-1">INR <?php echo number_format($summary['donations_total'], 0); ?></div></div>
                <span class="erp-kpi-icon bg-success-subtle text-success"><i class="fa-solid fa-hand-holding-heart"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0d6efd;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">CSR Funds Utilized</div><div class="fs-4 fw-bold text-primary lh-1">INR <?php echo number_format($summary['projects_utilized'], 0); ?></div></div>
                <span class="erp-kpi-icon bg-primary-subtle text-primary"><i class="fa-solid fa-chart-column"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0dcaf0;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Active Employees</div><div class="fs-3 fw-bold text-dark lh-1"><?php echo $summary['employees_active']; ?></div></div>
                <span class="erp-kpi-icon bg-info-subtle text-info"><i class="fa-solid fa-users"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#f59e0b;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Compliance Docs</div><div class="fs-3 fw-bold text-dark lh-1"><?php echo $summary['docs_total']; ?></div></div>
                <span class="erp-kpi-icon bg-warning-subtle text-warning"><i class="fa-solid fa-folder-open"></i></span>
            </div>
        </div>
    </div>
</div>

<!-- Date Filter Bar -->
<div class="card border-0 shadow-sm rounded-4 p-3 mb-4">
    <form method="GET" class="row g-2 align-items-end">
        <?php if ($previewKey !== ''): ?><input type="hidden" name="preview" value="<?php echo e($previewKey); ?>"><?php endif; ?>
        <div class="col-md-3">
            <label class="form-label small fw-bold mb-1">From Date (Optional)</label>
            <input type="date" name="from" class="form-control form-control-sm" value="<?php echo e($fromDate); ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-bold mb-1">To Date (Optional)</label>
            <input type="date" name="to" class="form-control form-control-sm" value="<?php echo e($toDate); ?>">
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-sm btn-success fw-semibold px-3">Apply Date Filter</button>
            <?php if ($fromDate !== '' || $toDate !== ''): ?>
                <a href="reports.php<?php echo $previewKey !== '' ? '?preview=' . urlencode($previewKey) : ''; ?>" class="btn btn-sm btn-outline-secondary">Clear</a>
            <?php endif; ?>
        </div>
        <div class="col-md-3 text-md-end small text-muted">
            Applies to Donation, Transaction &amp; CSR reports
        </div>
    </form>
</div>

<?php if ($previewData): ?>
<div id="reportPreviewCard" class="card border-0 border-start border-4 border-success shadow-sm rounded-4 p-3 p-md-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold mb-0"><i class="fa-regular fa-eye text-success me-2"></i><?php echo e($previewData['title']); ?> Preview (<?php echo count($previewData['rows']); ?> rows)</h2>
            <small class="text-muted">Live snapshot from MySQL database</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="reports.php?<?php echo e(http_build_query(array_merge($dateParams, ['report' => $previewKey, 'format' => 'csv']))); ?>" class="btn btn-sm btn-outline-success rounded-pill px-3"><i class="fa-solid fa-file-excel me-1"></i> Excel</a>
            <a href="reports.php?<?php echo e(http_build_query(array_merge($dateParams, ['report' => $previewKey, 'format' => 'pdf']))); ?>" class="btn btn-sm btn-outline-dark rounded-pill px-3"><i class="fa-solid fa-file-pdf me-1"></i> PDF</a>
            <a href="reports.php<?php echo !empty($dateParams) ? '?' . e(http_build_query($dateParams)) : ''; ?>" class="btn btn-sm btn-light rounded-pill px-3">Close</a>
        </div>
    </div>
    <?php if (empty($previewData['rows'])): ?>
        <div class="text-center py-4 bg-light rounded-3">
            <p class="small text-muted mb-0">No rows found for this report.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light small text-uppercase text-muted">
                    <tr><?php foreach ($previewData['headers'] as $h): ?><th><?php echo e($h); ?></th><?php endforeach; ?></tr>
                </thead>
                <tbody>
                    <?php foreach (array_slice($previewData['rows'], 0, 50) as $r): ?>
                        <tr><?php foreach ($r as $cell): ?><td class="small"><?php echo e((string)$cell); ?></td><?php endforeach; ?></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <?php
    $accentMap = [
        'success' => '#198754',
        'primary' => '#0d6efd',
        'info' => '#0dcaf0',
        'warning' => '#f59e0b',
        'dark' => '#334155',
    ];
    foreach ($reportCards as $rc):
        $topCol = $accentMap[$rc['color']] ?? '#14532D';
        $csvUrl = 'reports.php?' . http_build_query(array_merge($dateParams, ['report' => $rc['key'], 'format' => 'csv']));
        $pdfUrl = 'reports.php?' . http_build_query(array_merge($dateParams, ['report' => $rc['key'], 'format' => 'pdf']));
        $prevUrl = 'reports.php?' . http_build_query(array_merge($dateParams, ['preview' => $rc['key']]));
    ?>
        <div class="col-md-6 col-lg-4">
            <div class="card erp-kpi <?php echo $previewKey === $rc['key'] ? 'border border-2 border-success' : ''; ?> shadow-sm rounded-4 p-4 h-100 d-flex flex-column justify-content-between bg-white" style="border-top-color: <?php echo e($topCol); ?>;">
                <div>
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="erp-kpi-icon bg-<?php echo e($rc['color']); ?>-subtle text-<?php echo e($rc['color']); ?>">
                            <i class="fa-solid <?php echo e($rc['icon']); ?>"></i>
                        </span>
                        <a href="<?php echo e($prevUrl); ?>"
                           class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1 fw-semibold js-report-preview"
                           data-key="<?php echo e($rc['key']); ?>"
                           style="font-size:0.78rem;">
                            <i class="fa-regular fa-eye me-1"></i>Preview
                        </a>
                    </div>
                    <h2 class="h6 fw-bold text-dark mb-1"><?php echo e($rc['title']); ?></h2>
                    <p class="small text-muted mb-3"><?php echo e($rc['desc']); ?></p>
                </div>
                <div class="d-flex gap-2 pt-2 border-top border-light">
                    <a href="<?php echo e($csvUrl); ?>" download class="btn btn-sm btn-outline-success w-50 rounded-pill fw-semibold"><i class="fa-solid fa-file-excel me-1"></i> Excel</a>
                    <a href="<?php echo e($pdfUrl); ?>" target="_blank" class="btn btn-sm btn-outline-dark w-50 rounded-pill fw-semibold"><i class="fa-solid fa-file-pdf me-1"></i> PDF</a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Instant Report Preview Modal -->
<div class="modal fade" id="reportPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h6 fw-bold"><i class="fa-regular fa-eye text-success me-2"></i><span id="rpmTitle">Report Preview</span> <span class="badge bg-success-subtle text-success ms-2" id="rpmCount">0 rows</span></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div class="input-group input-group-sm" style="max-width: 320px;">
                        <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                        <input type="text" id="rpmSearch" class="form-control" placeholder="Filter preview rows...">
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="#" id="rpmCsvBtn" download class="btn btn-sm btn-outline-success rounded-pill px-3 fw-semibold"><i class="fa-solid fa-file-excel me-1"></i> Download Excel</a>
                        <a href="#" id="rpmPdfBtn" target="_blank" class="btn btn-sm btn-outline-dark rounded-pill px-3 fw-semibold"><i class="fa-solid fa-file-pdf me-1"></i> Open PDF</a>
                    </div>
                </div>
                <div id="rpmLoading" class="text-center py-5 text-muted small d-none">
                    <div class="spinner-border spinner-border-sm text-success me-2" role="status"></div>Loading report data...
                </div>
                <div id="rpmEmpty" class="text-center py-4 bg-light rounded-3 text-muted small d-none">
                    No records found for this report.
                </div>
                <div class="table-responsive" id="rpmTableWrap">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light small text-uppercase text-muted" id="rpmThead"></thead>
                        <tbody id="rpmTbody"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var modalEl = document.getElementById('reportPreviewModal');
    if (!modalEl) return;
    var fromVal = <?php echo json_encode($fromDate); ?>;
    var toVal = <?php echo json_encode($toDate); ?>;
    var allRows = [];

    function escHtml(str) {
        return String(str).replace(/[&<>"']/g, function (c) {
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
        });
    }

    function renderRows(rows) {
        var tbody = document.getElementById('rpmTbody');
        var empty = document.getElementById('rpmEmpty');
        var wrap = document.getElementById('rpmTableWrap');
        if (!rows.length) {
            tbody.innerHTML = '';
            empty.classList.remove('d-none');
            wrap.classList.add('d-none');
            return;
        }
        empty.classList.add('d-none');
        wrap.classList.remove('d-none');
        tbody.innerHTML = rows.map(function (r) {
            return '<tr>' + r.map(function (cell) { return '<td class="small">' + escHtml(cell ?? '') + '</td>'; }).join('') + '</tr>';
        }).join('');
    }

    document.getElementById('rpmSearch')?.addEventListener('input', function () {
        var q = this.value.trim().toLowerCase();
        if (!q) { renderRows(allRows); return; }
        renderRows(allRows.filter(function (r) {
            return r.some(function (cell) { return String(cell ?? '').toLowerCase().indexOf(q) !== -1; });
        }));
    });

    document.querySelectorAll('.js-report-preview').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            var key = btn.getAttribute('data-key');
            var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            document.getElementById('rpmTitle').textContent = 'Loading...';
            document.getElementById('rpmCount').textContent = '...';
            document.getElementById('rpmSearch').value = '';
            document.getElementById('rpmThead').innerHTML = '';
            document.getElementById('rpmTbody').innerHTML = '';
            document.getElementById('rpmEmpty').classList.add('d-none');
            document.getElementById('rpmTableWrap').classList.add('d-none');
            document.getElementById('rpmLoading').classList.remove('d-none');
            modal.show();

            var params = new URLSearchParams({ajax_preview: key});
            if (fromVal) params.set('from', fromVal);
            if (toVal) params.set('to', toVal);

            fetch('reports.php?' + params.toString(), {credentials: 'same-origin'})
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    document.getElementById('rpmLoading').classList.add('d-none');
                    if (!data.ok) {
                        document.getElementById('rpmTitle').textContent = 'Preview Unavailable';
                        document.getElementById('rpmEmpty').classList.remove('d-none');
                        return;
                    }
                    document.getElementById('rpmTitle').textContent = data.title;
                    document.getElementById('rpmCount').textContent = data.total_rows + ' row(s)';
                    document.getElementById('rpmCsvBtn').href = data.csv_url;
                    document.getElementById('rpmPdfBtn').href = data.pdf_url;
                    document.getElementById('rpmThead').innerHTML = '<tr>' + data.headers.map(function (h) {
                        return '<th>' + escHtml(h) + '</th>';
                    }).join('') + '</tr>';
                    allRows = data.rows || [];
                    renderRows(allRows);
                })
                .catch(function () {
                    document.getElementById('rpmLoading').classList.add('d-none');
                    document.getElementById('rpmTitle').textContent = 'Preview Error';
                    document.getElementById('rpmEmpty').classList.remove('d-none');
                });
        });
    });
})();
</script>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
