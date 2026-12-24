<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
$adminUser = require_permission('salary_management');

$pdo = db();

// Individual Monthly Payslip Print / PDF
if (isset($_GET['payslip']) && ctype_digit((string)$_GET['payslip'])) {
    $psId = (int)$_GET['payslip'];
    $psStmt = $pdo->prepare(
        'SELECT s.*, e.emp_code, e.full_name, e.designation, e.joining_date, e.work_location, d.name AS dept_name
         FROM salary_records s
         INNER JOIN employees e ON e.id = s.employee_id
         LEFT JOIN departments d ON d.id = e.department_id
         WHERE s.id = ? LIMIT 1'
    );
    $psStmt->execute([$psId]);
    $ps = $psStmt->fetch();
    if (!$ps) {
        exit('Salary record not found.');
    }
    $logoUri = local_image_data_uri('images/logo.jpg');
    $gross = (float)$ps['basic_salary'] + (float)$ps['hra'] + (float)$ps['allowances'];
    ob_start();
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Payslip - <?php echo e($ps['emp_code'] . ' - ' . $ps['pay_month']); ?></title>
        <style>
            * { box-sizing: border-box; }
            body { font-family: DejaVu Sans, Arial, sans-serif; color: #1e293b; margin: 0; padding: 24px; background: #eef3ef; }
            .no-print { text-align: center; margin-bottom: 16px; }
            .btn-act { display: inline-block; padding: 8px 18px; border-radius: 999px; text-decoration: none; font-size: 13px; font-weight: bold; border: none; cursor: pointer; margin: 0 4px; }
            .sheet { max-width: 760px; margin: 0 auto; background: #fff; padding: 32px 36px; border-top: 8px solid #14532D; border-bottom: 4px solid #22C55E; }
            .tbl { width: 100%; border-collapse: collapse; margin: 14px 0; font-size: 12.5px; }
            .tbl th, .tbl td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: left; }
            .tbl th { background: #f1f5f9; }
            @media print { body { background: #fff; padding: 0; } .no-print { display: none; } }
        </style>
    </head>
    <body>
    <?php if (!isset($_GET['pdf'])): ?>
        <div class="no-print">
            <button onclick="window.print()" class="btn-act" style="background:#14532D;color:#fff;">Print Payslip</button>
            <a href="salary.php?payslip=<?php echo $psId; ?>&pdf=1" class="btn-act" style="background:#16a34a;color:#fff;">Download PDF</a>
        </div>
    <?php endif; ?>
    <div class="sheet">
        <table style="width:100%;border-bottom:2px solid #e2e8f0;margin-bottom:16px;">
            <tr>
                <td style="width:64px;padding-bottom:10px;"><?php if ($logoUri): ?><img src="<?php echo $logoUri; ?>" style="height:54px;border-radius:6px;" alt="Logo"><?php endif; ?></td>
                <td style="padding-left:10px;padding-bottom:10px;">
                    <div style="font-size:17px;font-weight:bold;color:#14532D;">BHAVIKA WELFARE FOUNDATION</div>
                    <div style="font-size:10.5px;color:#64748b;">Section 8 Company &bull; CIN: <?php echo e(get_setting('cin_number', 'U88900UT2026NPL021986')); ?></div>
                    <div style="font-size:10px;color:#64748b;"><?php echo e(get_setting('org_address', ORG_ADDRESS)); ?></div>
                </td>
                <td style="text-align:right;padding-bottom:10px;font-size:11px;">
                    <div style="font-weight:bold;color:#14532D;font-size:14px;">SALARY SLIP</div>
                    <div><strong>Pay Month:</strong> <?php echo e($ps['pay_month']); ?></div>
                    <div><strong>Status:</strong> <?php echo strtoupper(e($ps['payment_status'])); ?></div>
                </td>
            </tr>
        </table>
        <table class="tbl">
            <tr><th>Employee Name</th><td><?php echo e($ps['full_name']); ?></td><th>Employee ID</th><td><?php echo e($ps['emp_code']); ?></td></tr>
            <tr><th>Designation</th><td><?php echo e($ps['designation']); ?></td><th>Department</th><td><?php echo e($ps['dept_name'] ?: 'Operations'); ?></td></tr>
            <tr><th>Joining Date</th><td><?php echo e(date('d M Y', strtotime($ps['joining_date']))); ?></td><th>Payment Date</th><td><?php echo $ps['payment_date'] ? e(date('d M Y', strtotime($ps['payment_date']))) : 'Pending'; ?></td></tr>
        </table>
        <table class="tbl">
            <thead><tr><th>Earnings</th><th style="text-align:right;">Amount (INR)</th><th>Deductions</th><th style="text-align:right;">Amount (INR)</th></tr></thead>
            <tbody>
                <tr><td>Basic Salary</td><td style="text-align:right;"><?php echo number_format((float)$ps['basic_salary'], 2); ?></td><td>Total Deductions</td><td style="text-align:right;"><?php echo number_format((float)$ps['deductions'], 2); ?></td></tr>
                <tr><td>HRA</td><td style="text-align:right;"><?php echo number_format((float)$ps['hra'], 2); ?></td><td></td><td></td></tr>
                <tr><td>Other Allowances</td><td style="text-align:right;"><?php echo number_format((float)$ps['allowances'], 2); ?></td><td></td><td></td></tr>
                <tr><th>Gross Earnings</th><th style="text-align:right;">INR <?php echo number_format($gross, 2); ?></th><th>Net Payable</th><th style="text-align:right;color:#15803D;">INR <?php echo number_format((float)$ps['net_salary'], 2); ?></th></tr>
            </tbody>
        </table>
        <?php if (!empty($ps['notes'])): ?>
            <p style="font-size:11.5px;color:#475569;"><strong>Notes:</strong> <?php echo e($ps['notes']); ?></p>
        <?php endif; ?>
        <div style="margin-top:28px;font-size:10.5px;color:#64748b;border-top:1px solid #e2e8f0;padding-top:10px;">
            This is a system-generated salary slip from Bhavika Welfare Foundation HR &amp; Payroll Portal.
        </div>
    </div>
    </body>
    </html>
    <?php
    $html = ob_get_clean();
    if (isset($_GET['pdf'])) {
        $fname = 'Payslip_' . preg_replace('/[^A-Za-z0-9_-]+/', '_', $ps['emp_code'] . '_' . $ps['pay_month']) . '.pdf';
        stream_pdf_from_html($html, $fname);
    }
    echo $html;
    exit;
}

$empFilter = isset($_GET['emp']) && ctype_digit((string)$_GET['emp']) ? (int)$_GET['emp'] : 0;
$monthFilter = clean_str($_GET['month'] ?? '', 7);
if ($monthFilter !== '' && !preg_match('/^\d{4}-\d{2}$/', $monthFilter)) {
    $monthFilter = '';
}
$statusFilter = in_array($_GET['status'] ?? '', ['paid', 'pending'], true) ? $_GET['status'] : '';

$whereParts = ['1=1'];
$params = [];
if ($empFilter > 0) {
    $whereParts[] = 's.employee_id = ?';
    $params[] = $empFilter;
}
if ($monthFilter !== '') {
    $whereParts[] = 's.pay_month = ?';
    $params[] = $monthFilter;
}
if ($statusFilter !== '') {
    $whereParts[] = 's.payment_status = ?';
    $params[] = $statusFilter;
}
$whereSql = implode(' AND ', $whereParts);

if (isset($_GET['export']) && ($_GET['export'] === 'csv' || $_GET['export'] === 'pdf')) {
    $expStmt = $pdo->prepare(
        "SELECT e.emp_code, e.full_name, e.designation, s.pay_month, s.basic_salary, s.hra, s.allowances, s.deductions, s.net_salary, s.payment_status, s.payment_date
         FROM salary_records s INNER JOIN employees e ON e.id=s.employee_id
         WHERE $whereSql ORDER BY s.pay_month DESC, s.id DESC"
    );
    $expStmt->execute($params);
    $rows = $expStmt->fetchAll();

    if ($_GET['export'] === 'csv') {
        audit_log('salary_exported_csv', 'salary');
        admin_export_csv('salary_report_' . date('Ymd') . '.csv', ['Emp Code', 'Name', 'Designation', 'Month', 'Basic', 'HRA', 'Allowances', 'Deductions', 'Net Salary', 'Status', 'Pay Date'], array_map('array_values', $rows));
    } else {
        ob_start();
        echo '<html><head><meta charset="UTF-8"><style>body{font-family:DejaVu Sans,sans-serif;font-size:11px;}table{width:100%;border-collapse:collapse;}th,td{border:1px solid #cbd5e1;padding:6px;text-align:left;}th{background:#14532D;color:#fff;}</style></head><body>';
        echo '<h2>Bhavika Welfare Foundation — Salary Report (' . date('d M Y') . ')</h2>';
        echo '<table><thead><tr><th>Code</th><th>Employee</th><th>Month</th><th>Basic</th><th>HRA</th><th>Allow.</th><th>Deduct.</th><th>Net (INR)</th><th>Status</th></tr></thead><tbody>';
        foreach ($rows as $r) {
            echo '<tr><td>' . e($r['emp_code']) . '</td><td>' . e($r['full_name']) . '</td><td>' . e($r['pay_month']) . '</td><td>' . number_format((float)$r['basic_salary'], 2) . '</td><td>' . number_format((float)$r['hra'], 2) . '</td><td>' . number_format((float)$r['allowances'], 2) . '</td><td>' . number_format((float)$r['deductions'], 2) . '</td><td><strong>' . number_format((float)$r['net_salary'], 2) . '</strong></td><td>' . e(ucfirst($r['payment_status'])) . '</td></tr>';
        }
        echo '</tbody></table></body></html>';
        $html = ob_get_clean();
        audit_log('salary_exported_pdf', 'salary');
        stream_pdf_from_html($html, 'salary_report_' . date('Ymd') . '.pdf', 'A4', 'landscape');
    }
}

$adminActive = 'salary_management';
$adminHeading = 'Salary & Revision Management';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'add_salary') {
        $empId = (int)($_POST['employee_id'] ?? 0);
        $month = clean_str($_POST['pay_month'] ?? date('Y-m'), 7);
        $basic = max(0.0, (float)($_POST['basic_salary'] ?? 0));
        $hra = max(0.0, (float)($_POST['hra'] ?? 0));
        $allow = max(0.0, (float)($_POST['allowances'] ?? 0));
        $deduct = max(0.0, (float)($_POST['deductions'] ?? 0));
        $net = max(0.0, $basic + $hra + $allow - $deduct);
        $status = ($_POST['payment_status'] ?? 'pending') === 'paid' ? 'paid' : 'pending';
        $payDate = $status === 'paid' ? (clean_str($_POST['payment_date'] ?? date('Y-m-d'), 20) ?: date('Y-m-d')) : null;
        $notes = clean_str($_POST['notes'] ?? '', 255);

        if ($empId > 0 && preg_match('/^\d{4}-\d{2}$/', $month)) {
            $pdo->prepare(
                'INSERT INTO salary_records (employee_id, pay_month, basic_salary, hra, allowances, deductions, net_salary, payment_status, payment_date, notes, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE basic_salary=VALUES(basic_salary), hra=VALUES(hra), allowances=VALUES(allowances), deductions=VALUES(deductions), net_salary=VALUES(net_salary), payment_status=VALUES(payment_status), payment_date=VALUES(payment_date), notes=VALUES(notes)'
            )->execute([$empId, $month, $basic, $hra, $allow, $deduct, $net, $status, $payDate, $notes ?: null, (int)$adminUser['id']]);
            audit_log('salary_recorded', 'salary_record', $empId . ':' . $month, ['net' => $net, 'status' => $status]);
            flash_set('success', 'Salary record saved for ' . $month . '.');
        } else {
            flash_set('danger', 'Please select a valid employee and pay month.');
        }
    } elseif ($action === 'mark_paid') {
        $salId = (int)($_POST['id'] ?? 0);
        if ($salId > 0) {
            $pdo->prepare('UPDATE salary_records SET payment_status="paid", payment_date=COALESCE(payment_date, CURDATE()) WHERE id=?')->execute([$salId]);
            audit_log('salary_marked_paid', 'salary_record', $salId);
            flash_set('success', 'Salary marked as Paid.');
        }
    } elseif ($action === 'revise_ctc') {
        $empId = (int)($_POST['employee_id'] ?? 0);
        $newCtc = max(0.0, (float)($_POST['new_ctc'] ?? 0));
        $effDate = clean_str($_POST['effective_date'] ?? date('Y-m-d'), 20) ?: date('Y-m-d');
        $reason = clean_str($_POST['reason'] ?? 'Annual / Merit Revision', 255);
        $curStmt = $pdo->prepare('SELECT salary_ctc FROM employees WHERE id = ? LIMIT 1');
        $curStmt->execute([$empId]);
        $prevCtc = (float)$curStmt->fetchColumn();

        if ($empId > 0) {
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO salary_revisions (employee_id, previous_ctc, new_ctc, effective_date, reason, approved_by) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$empId, $prevCtc, $newCtc, $effDate, $reason, (int)$adminUser['id']]);
            $pdo->prepare('UPDATE employees SET salary_ctc = ?, updated_by = ? WHERE id = ?')
                ->execute([$newCtc, (int)$adminUser['id'], $empId]);
            $pdo->commit();
            record_employee_history($empId, 'salary_revised', "Salary CTC revised from INR $prevCtc to INR $newCtc", ['effective_date' => $effDate]);
            audit_log('salary_revised', 'employee', $empId, ['from' => $prevCtc, 'to' => $newCtc]);
            flash_set('success', 'Salary revision recorded and employee CTC updated.');
        }
    }
    header('Location: salary.php');
    exit;
}

$page = isset($_GET['page']) && ctype_digit((string)$_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 10;

$cntStmt = $pdo->prepare("SELECT COUNT(*) FROM salary_records s WHERE $whereSql");
$cntStmt->execute($params);
$totalRows = (int)$cntStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$salStmt = $pdo->prepare("SELECT s.*, e.emp_code, e.full_name, e.designation FROM salary_records s INNER JOIN employees e ON e.id=s.employee_id WHERE $whereSql ORDER BY s.pay_month DESC, s.id DESC LIMIT $perPage OFFSET $offset");
$salStmt->execute($params);
$salaries = $salStmt->fetchAll();

$revWhere = $empFilter > 0 ? 'WHERE r.employee_id = ?' : '';
$revParams = $empFilter > 0 ? [$empFilter] : [];
$revStmt = $pdo->prepare("SELECT r.*, e.emp_code, e.full_name FROM salary_revisions r INNER JOIN employees e ON e.id=r.employee_id $revWhere ORDER BY r.id DESC LIMIT 30");
$revStmt->execute($revParams);
$revisions = $revStmt->fetchAll();

$employees = $pdo->query("SELECT id, emp_code, full_name, salary_ctc FROM employees ORDER BY full_name ASC")->fetchAll();

// KPI Stats
$kpiPaidTotal = (float)$pdo->query("SELECT COALESCE(SUM(net_salary), 0) FROM salary_records WHERE payment_status='paid'")->fetchColumn();
$kpiPendingTotal = (float)$pdo->query("SELECT COALESCE(SUM(net_salary), 0) FROM salary_records WHERE payment_status='pending'")->fetchColumn();
$kpiPendingCount = (int)$pdo->query("SELECT COUNT(*) FROM salary_records WHERE payment_status='pending'")->fetchColumn();
$kpiRevisions = (int)$pdo->query("SELECT COUNT(*) FROM salary_revisions")->fetchColumn();

$filterQuery = array_filter(['emp' => $empFilter ?: null, 'month' => $monthFilter ?: null, 'status' => $statusFilter ?: null]);

require_once __DIR__ . '/includes/layout_top.php';
?>

<!-- KPI Row -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#198754;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Total Paid Payroll</div><div class="fs-4 fw-bold text-success lh-1">INR <?php echo number_format($kpiPaidTotal, 0); ?></div></div>
                <span class="erp-kpi-icon bg-success-subtle text-success"><i class="fa-solid fa-indian-rupee-sign"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#f59e0b;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Pending Payouts</div><div class="fs-4 fw-bold text-warning lh-1">INR <?php echo number_format($kpiPendingTotal, 0); ?></div></div>
                <span class="erp-kpi-icon bg-warning-subtle text-warning"><i class="fa-solid fa-clock"></i></span>
            </div>
            <div class="small text-muted mt-2"><?php echo $kpiPendingCount; ?> pending record(s)</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0d6efd;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Total Records</div><div class="fs-3 fw-bold text-dark lh-1"><?php echo $totalRows; ?></div></div>
                <span class="erp-kpi-icon bg-primary-subtle text-primary"><i class="fa-solid fa-file-invoice-dollar"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0dcaf0;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">CTC Revisions</div><div class="fs-3 fw-bold text-dark lh-1"><?php echo $kpiRevisions; ?></div></div>
                <span class="erp-kpi-icon bg-info-subtle text-info"><i class="fa-solid fa-chart-line"></i></span>
            </div>
        </div>
    </div>
</div>

<!-- Full-Width Salary Records -->
<div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold mb-0">Salary Records (<?php echo $totalRows; ?>)</h2>
            <small class="text-muted">Monthly payroll ledger with one-click payslips &amp; exports</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="salary.php?<?php echo e(http_build_query(array_merge($filterQuery, ['export' => 'csv']))); ?>" class="btn btn-sm btn-outline-success rounded-pill px-3"><i class="fa-solid fa-file-excel me-1"></i> CSV</a>
            <a href="salary.php?<?php echo e(http_build_query(array_merge($filterQuery, ['export' => 'pdf']))); ?>" class="btn btn-sm btn-outline-dark rounded-pill px-3"><i class="fa-solid fa-file-pdf me-1"></i> PDF</a>
            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#reviseCtcModal">
                <i class="fa-solid fa-arrow-trend-up me-1"></i> Revise CTC
            </button>
            <button type="button" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#addSalaryModal">
                <i class="fa-solid fa-plus me-1"></i> Record Salary
            </button>
        </div>
    </div>

    <form method="GET" class="row g-2 mb-3 bg-light p-2 rounded-3">
        <div class="col-md-4">
            <select name="emp" class="form-select form-select-sm">
                <option value="0">All Employees</option>
                <?php foreach ($employees as $emp): ?>
                    <option value="<?php echo (int)$emp['id']; ?>" <?php echo $empFilter===(int)$emp['id']?'selected':''; ?>><?php echo e($emp['emp_code'] . ' — ' . $emp['full_name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <input type="month" name="month" class="form-control form-control-sm" value="<?php echo e($monthFilter); ?>">
        </div>
        <div class="col-md-2">
            <select name="status" class="form-select form-select-sm">
                <option value="">All Status</option>
                <option value="paid" <?php echo $statusFilter==='paid'?'selected':''; ?>>Paid</option>
                <option value="pending" <?php echo $statusFilter==='pending'?'selected':''; ?>>Pending</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-1">
            <button class="btn btn-sm btn-success w-100 fw-semibold" type="submit">Filter</button>
            <?php if ($empFilter > 0 || $monthFilter !== '' || $statusFilter !== ''): ?>
                <a href="salary.php" class="btn btn-sm btn-outline-secondary">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if (empty($salaries)): ?>
        <div class="text-center py-5">
            <div class="text-muted mb-2"><i class="fa-solid fa-file-invoice-dollar fa-2x"></i></div>
            <h3 class="h6 fw-bold mb-1">No Salary Records Found</h3>
            <p class="small text-muted mb-3">Record a monthly payroll entry or reset your filters.</p>
            <button type="button" class="btn btn-sm btn-success rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#addSalaryModal">
                <i class="fa-solid fa-plus me-1"></i> Record Salary
            </button>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-uppercase text-muted">
                    <tr><th>Month</th><th>Employee</th><th>Gross / Deduct</th><th>Net Salary</th><th>Status</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($salaries as $s): ?>
                        <tr>
                            <td class="small fw-semibold"><?php echo e($s['pay_month']); ?></td>
                            <td class="small">
                                <a href="employee-profile.php?id=<?php echo (int)$s['employee_id']; ?>" class="fw-semibold text-dark text-decoration-none"><?php echo e($s['full_name']); ?></a>
                                <div class="text-muted"><?php echo e($s['emp_code']); ?></div>
                            </td>
                            <td class="small">
                                <div>INR <?php echo number_format((float)$s['basic_salary']+(float)$s['hra']+(float)$s['allowances'], 2); ?></div>
                                <span class="text-muted">- INR <?php echo number_format((float)$s['deductions'], 2); ?></span>
                            </td>
                            <td class="small fw-bold text-success">INR <?php echo number_format((float)$s['net_salary'], 2); ?></td>
                            <td><span class="badge bg-<?php echo $s['payment_status']==='paid'?'success':'warning text-dark'; ?>"><?php echo e(ucfirst($s['payment_status'])); ?></span></td>
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex gap-1">
                                    <a href="salary.php?payslip=<?php echo (int)$s['id']; ?>" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2">Slip</a>
                                    <a href="salary.php?payslip=<?php echo (int)$s['id']; ?>&pdf=1" class="btn btn-sm btn-outline-success py-0 px-2">PDF</a>
                                    <?php if ($s['payment_status'] === 'pending'): ?>
                                        <form method="POST" class="d-inline">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="mark_paid">
                                            <input type="hidden" name="id" value="<?php echo (int)$s['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-success py-0 px-2">Mark Paid</button>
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
                        <a class="page-link" href="salary.php?<?php echo e(http_build_query(array_merge($filterQuery, ['page' => $p]))); ?>"><?php echo $p; ?></a>
                    </li>
                <?php endfor; ?>
            </ul></nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Full-Width Salary Revision History -->
<div class="card border-0 shadow-sm rounded-4 p-3 p-md-4">
    <h2 class="h6 fw-bold mb-3"><i class="fa-solid fa-clock-rotate-left text-success me-2"></i>Salary Revision History</h2>
    <?php if (empty($revisions)): ?>
        <p class="small text-muted mb-0">No salary revisions recorded yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle mb-0">
                <thead class="table-light small text-uppercase text-muted"><tr><th>Effective</th><th>Employee</th><th>Previous CTC</th><th>New CTC</th><th>Reason</th></tr></thead>
                <tbody>
                    <?php foreach ($revisions as $rv): ?>
                        <?php
                        $prev = (float)$rv['previous_ctc'];
                        $new = (float)$rv['new_ctc'];
                        $pct = $prev > 0 ? round((($new - $prev) / $prev) * 100, 1) : 0;
                        ?>
                        <tr>
                            <td class="small text-nowrap"><?php echo e(date('d M Y', strtotime($rv['effective_date']))); ?></td>
                            <td class="small fw-semibold"><?php echo e($rv['full_name']); ?></td>
                            <td class="small text-muted">INR <?php echo number_format($prev, 2); ?></td>
                            <td class="small fw-bold text-success">
                                INR <?php echo number_format($new, 2); ?>
                                <?php if ($pct != 0): ?>
                                    <span class="badge bg-<?php echo $pct > 0 ? 'success-subtle text-success' : 'danger-subtle text-danger'; ?> ms-1"><?php echo ($pct > 0 ? '+' : '') . $pct; ?>%</span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-muted"><?php echo e($rv['reason']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Record Monthly Salary Modal -->
<div class="modal fade" id="addSalaryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold"><i class="fa-solid fa-wallet text-success me-2"></i>Record Monthly Salary</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <?php if (empty($employees)): ?>
                <div class="modal-body">
                    <div class="alert alert-warning small mb-0">Add an employee in <a href="employees.php" class="fw-bold">Employees</a> first.</div>
                </div>
            <?php else: ?>
                <form method="POST">
                    <div class="modal-body">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="add_salary">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label small fw-bold mb-0">Employee *</label>
                                    <button type="button" class="btn btn-xs btn-outline-success rounded-pill px-2 py-0" style="font-size:0.75rem;" onclick="autoFillFromCtc()">Auto-fill CTC</button>
                                </div>
                                <select name="employee_id" id="salEmp" class="form-select form-select-sm" required>
                                    <?php foreach ($employees as $emp): ?>
                                        <option value="<?php echo (int)$emp['id']; ?>" data-ctc="<?php echo e((string)$emp['salary_ctc']); ?>"><?php echo e($emp['emp_code'] . ' — ' . $emp['full_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3"><label class="form-label small fw-bold">Pay Month</label><input type="month" name="pay_month" class="form-control form-control-sm" value="<?php echo date('Y-m'); ?>" required></div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Status</label>
                                <select name="payment_status" class="form-select form-select-sm"><option value="pending">Pending</option><option value="paid">Paid</option></select>
                            </div>
                            <div class="col-md-3"><label class="form-label small fw-bold">Basic (INR)</label><input type="number" step="0.01" min="0" name="basic_salary" id="salBasic" class="form-control form-control-sm sal-calc" required></div>
                            <div class="col-md-3"><label class="form-label small fw-bold">HRA (INR)</label><input type="number" step="0.01" min="0" name="hra" id="salHra" class="form-control form-control-sm sal-calc" value="0"></div>
                            <div class="col-md-3"><label class="form-label small fw-bold">Allowances (INR)</label><input type="number" step="0.01" min="0" name="allowances" id="salAllow" class="form-control form-control-sm sal-calc" value="0"></div>
                            <div class="col-md-3"><label class="form-label small fw-bold">Deductions (INR)</label><input type="number" step="0.01" min="0" name="deductions" id="salDeduct" class="form-control form-control-sm sal-calc" value="0"></div>
                            <div class="col-12">
                                <div class="bg-success-subtle text-success rounded-3 px-3 py-2 d-flex justify-content-between align-items-center small fw-bold">
                                    <span>Net Payable:</span>
                                    <span id="salNetPreview">INR 0.00</span>
                                </div>
                            </div>
                            <div class="col-md-4"><label class="form-label small fw-bold">Payment Date (if Paid)</label><input type="date" name="payment_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>"></div>
                            <div class="col-md-8"><label class="form-label small fw-bold">Notes</label><input type="text" name="notes" class="form-control form-control-sm" placeholder="Optional payroll note"></div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                        <button class="btn btn-sm btn-success fw-bold rounded-pill px-4" type="submit">Save Salary Record</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Salary CTC Revision Modal -->
<div class="modal fade" id="reviseCtcModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold"><i class="fa-solid fa-arrow-trend-up text-success me-2"></i>Salary CTC Revision</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <?php if (empty($employees)): ?>
                <div class="modal-body">
                    <div class="alert alert-warning small mb-0">No employees available.</div>
                </div>
            <?php else: ?>
                <form method="POST">
                    <div class="modal-body">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="revise_ctc">
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Employee *</label>
                            <select name="employee_id" class="form-select form-select-sm" required>
                                <?php foreach ($employees as $emp): ?>
                                    <option value="<?php echo (int)$emp['id']; ?>"><?php echo e($emp['emp_code'] . ' — ' . $emp['full_name'] . ' (INR ' . number_format((float)$emp['salary_ctc'], 0) . ')'); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-12 col-sm-6"><label class="form-label small fw-bold">New Annual CTC *</label><input type="number" step="0.01" min="0" name="new_ctc" class="form-control form-control-sm" required></div>
                            <div class="col-12 col-sm-6"><label class="form-label small fw-bold">Effective Date</label><input type="date" name="effective_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>" required></div>
                        </div>
                        <div class="mb-1"><label class="form-label small fw-bold">Reason</label><input type="text" name="reason" class="form-control form-control-sm" value="Annual / Merit Revision"></div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                        <button class="btn btn-sm btn-dark fw-bold rounded-pill px-4" type="submit">Approve Revision</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function updateNetPreview() {
    var b = parseFloat(document.getElementById('salBasic')?.value || 0);
    var h = parseFloat(document.getElementById('salHra')?.value || 0);
    var a = parseFloat(document.getElementById('salAllow')?.value || 0);
    var d = parseFloat(document.getElementById('salDeduct')?.value || 0);
    var net = Math.max(0, b + h + a - d);
    var el = document.getElementById('salNetPreview');
    if (el) el.textContent = 'INR ' + net.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}
function autoFillFromCtc() {
    var sel = document.getElementById('salEmp');
    if (!sel || !sel.selectedOptions.length) return;
    var annual = parseFloat(sel.selectedOptions[0].dataset.ctc || 0);
    var monthly = annual / 12;
    document.getElementById('salBasic').value = (monthly * 0.50).toFixed(2);
    document.getElementById('salHra').value = (monthly * 0.20).toFixed(2);
    document.getElementById('salAllow').value = (monthly * 0.30).toFixed(2);
    document.getElementById('salDeduct').value = '0';
    updateNetPreview();
}
document.querySelectorAll('.sal-calc').forEach(function (inp) {
    inp.addEventListener('input', updateNetPreview);
});
</script>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
