<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
$adminUser = require_permission('audit_logs');

$pdo = db();

$search = clean_str($_GET['q'] ?? '', 100);
$entityF = clean_str($_GET['entity'] ?? '', 60);
$fromDate = clean_str($_GET['from'] ?? '', 20);
$toDate = clean_str($_GET['to'] ?? '', 20);
if ($fromDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
    $fromDate = '';
}
if ($toDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
    $toDate = '';
}

$where = ['1=1'];
$params = [];
if ($search !== '') {
    $where[] = '(a.action LIKE ? OR a.entity_type LIKE ? OR a.entity_id LIKE ? OR a.ip_address LIKE ? OR u.full_name LIKE ?)';
    $like = "%$search%";
    array_push($params, $like, $like, $like, $like, $like);
}
if ($entityF !== '') {
    $where[] = 'a.entity_type = ?';
    $params[] = $entityF;
}
if ($fromDate !== '') {
    $where[] = 'DATE(a.created_at) >= ?';
    $params[] = $fromDate;
}
if ($toDate !== '') {
    $where[] = 'DATE(a.created_at) <= ?';
    $params[] = $toDate;
}
$whereSql = implode(' AND ', $where);

if (isset($_GET['export']) && ($_GET['export'] === 'csv' || $_GET['export'] === 'pdf')) {
    $exp = $pdo->prepare("SELECT a.id, a.created_at, COALESCE(u.full_name, 'System'), a.action, a.entity_type, COALESCE(a.entity_id, '-'), COALESCE(a.ip_address, '-') FROM audit_logs a LEFT JOIN admin_users u ON u.id=a.user_id WHERE $whereSql ORDER BY a.id DESC LIMIT 2000");
    $exp->execute($params);
    $rows = $exp->fetchAll(PDO::FETCH_NUM);

    if ($_GET['export'] === 'csv') {
        audit_log('audit_logs_exported_csv', 'audit_log');
        admin_export_csv('audit_logs_' . date('Ymd') . '.csv', ['ID', 'Timestamp', 'User', 'Action', 'Entity Type', 'Entity ID', 'IP Address'], $rows);
    } else {
        ob_start();
        echo '<html><head><meta charset="UTF-8"><style>body{font-family:DejaVu Sans,sans-serif;font-size:10px;}table{width:100%;border-collapse:collapse;}th,td{border:1px solid #cbd5e1;padding:5px;text-align:left;}th{background:#14532D;color:#fff;}</style></head><body>';
        echo '<h2 style="color:#14532D;margin:0 0 4px 0;">Bhavika Welfare Foundation — Security Audit Logs</h2>';
        echo '<small>Generated: ' . date('d M Y, h:i A') . '</small>';
        echo '<table style="margin-top:10px;"><thead><tr><th>ID</th><th>Timestamp</th><th>User</th><th>Action</th><th>Entity</th><th>IP</th></tr></thead><tbody>';
        foreach ($rows as $r) {
            echo '<tr><td>' . e((string)$r[0]) . '</td><td>' . e((string)$r[1]) . '</td><td>' . e((string)$r[2]) . '</td><td>' . e((string)$r[3]) . '</td><td>' . e((string)$r[4] . ($r[5] !== '-' ? ':' . $r[5] : '')) . '</td><td>' . e((string)$r[6]) . '</td></tr>';
        }
        echo '</tbody></table></body></html>';
        audit_log('audit_logs_exported_pdf', 'audit_log');
        stream_pdf_from_html(ob_get_clean(), 'audit_logs_' . date('Ymd') . '.pdf', 'A4', 'landscape');
    }
}

$page = isset($_GET['page']) && ctype_digit((string)$_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 20;

$cnt = $pdo->prepare("SELECT COUNT(*) FROM audit_logs a LEFT JOIN admin_users u ON u.id=a.user_id WHERE $whereSql");
$cnt->execute($params);
$total = (int)$cnt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare("SELECT a.*, u.full_name FROM audit_logs a LEFT JOIN admin_users u ON u.id=a.user_id WHERE $whereSql ORDER BY a.id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$auditLogs = $stmt->fetchAll();

$entityTypes = $pdo->query('SELECT DISTINCT entity_type FROM audit_logs ORDER BY entity_type ASC')->fetchAll(PDO::FETCH_COLUMN);

// KPI Stats
$kpiTotal = (int)$pdo->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();
$kpiToday = (int)$pdo->query('SELECT COUNT(*) FROM audit_logs WHERE DATE(created_at) = CURDATE()')->fetchColumn();
$kpiAuth = (int)$pdo->query("SELECT COUNT(*) FROM audit_logs WHERE action LIKE '%login%' OR action LIKE '%password%' OR action LIKE '%2fa%'")->fetchColumn();
$kpiAlerts = (int)$pdo->query("SELECT COUNT(*) FROM audit_logs WHERE action IN ('unauthorized_access_attempt','login_failed','login_locked')")->fetchColumn();

$filterQuery = array_filter(['q' => $search ?: null, 'entity' => $entityF ?: null, 'from' => $fromDate ?: null, 'to' => $toDate ?: null]);

$adminActive = 'audit';
$adminHeading = 'Security Audit Logs';
require_once __DIR__ . '/includes/layout_top.php';
?>

<!-- KPI Row -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0d6efd;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Total Audit Events</div><div class="fs-3 fw-bold text-dark lh-1"><?php echo $kpiTotal; ?></div></div>
                <span class="erp-kpi-icon bg-primary-subtle text-primary"><i class="fa-solid fa-shield-halved"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#198754;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Events Today</div><div class="fs-3 fw-bold text-success lh-1"><?php echo $kpiToday; ?></div></div>
                <span class="erp-kpi-icon bg-success-subtle text-success"><i class="fa-regular fa-clock"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0dcaf0;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Auth &amp; Security</div><div class="fs-3 fw-bold text-dark lh-1"><?php echo $kpiAuth; ?></div></div>
                <span class="erp-kpi-icon bg-info-subtle text-info"><i class="fa-solid fa-key"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#dc3545;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Security Alerts</div><div class="fs-3 fw-bold text-danger lh-1"><?php echo $kpiAlerts; ?></div></div>
                <span class="erp-kpi-icon bg-danger-subtle text-danger"><i class="fa-solid fa-triangle-exclamation"></i></span>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 p-3 p-md-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold mb-0">Immutable Security Audit Trail (<?php echo $total; ?>)</h2>
            <small class="text-muted">Track every admin action, login attempt, export &amp; configuration change</small>
        </div>
        <div class="d-flex gap-2">
            <a href="audit-logs.php?<?php echo e(http_build_query(array_merge($filterQuery, ['export' => 'csv']))); ?>" class="btn btn-sm btn-outline-success rounded-pill px-3"><i class="fa-solid fa-file-excel me-1"></i> CSV</a>
            <a href="audit-logs.php?<?php echo e(http_build_query(array_merge($filterQuery, ['export' => 'pdf']))); ?>" class="btn btn-sm btn-outline-dark rounded-pill px-3"><i class="fa-solid fa-file-pdf me-1"></i> PDF</a>
        </div>
    </div>

    <form method="GET" class="row g-2 mb-3 bg-light p-2 rounded-3">
        <div class="col-md-3"><input type="text" name="q" class="form-control form-control-sm" placeholder="Search action, entity, user, IP..." value="<?php echo e($search); ?>"></div>
        <div class="col-md-3">
            <select name="entity" class="form-select form-select-sm">
                <option value="">All Entity Types</option>
                <?php foreach ($entityTypes as $et): ?>
                    <option value="<?php echo e($et); ?>" <?php echo $entityF===$et?'selected':''; ?>><?php echo e($et); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2"><input type="date" name="from" class="form-control form-control-sm" value="<?php echo e($fromDate); ?>" title="From Date"></div>
        <div class="col-md-2"><input type="date" name="to" class="form-control form-control-sm" value="<?php echo e($toDate); ?>" title="To Date"></div>
        <div class="col-md-2 d-flex gap-1">
            <button class="btn btn-sm btn-success w-100 fw-semibold" type="submit">Filter</button>
            <?php if ($search !== '' || $entityF !== '' || $fromDate !== '' || $toDate !== ''): ?>
                <a href="audit-logs.php" class="btn btn-sm btn-outline-secondary">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if (empty($auditLogs)): ?>
        <div class="text-center py-4 text-muted small">No audit log events match your current filters.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle mb-0">
                <thead class="table-light small text-uppercase text-muted">
                    <tr><th>Time</th><th>User</th><th>Action</th><th>Entity</th><th>IP</th><th class="text-end">Details</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($auditLogs as $log): ?>
                        <?php
                        $isAlert = in_array($log['action'], ['unauthorized_access_attempt', 'login_failed', 'login_locked'], true);
                        ?>
                        <tr>
                            <td class="small text-nowrap"><?php echo e(date('d M Y H:i:s', strtotime($log['created_at']))); ?></td>
                            <td class="small"><?php echo e($log['full_name'] ?: 'System'); ?></td>
                            <td class="small fw-semibold <?php echo $isAlert ? 'text-danger' : 'text-dark'; ?>"><?php echo e($log['action']); ?></td>
                            <td class="small text-muted"><?php echo e($log['entity_type'] . ($log['entity_id'] ? ':' . $log['entity_id'] : '')); ?></td>
                            <td class="small text-muted font-monospace"><?php echo e($log['ip_address'] ?: '-'); ?></td>
                            <td class="text-end">
                                <button type="button"
                                        class="btn btn-sm btn-outline-secondary py-0 px-2 btn-audit-detail"
                                        data-bs-toggle="modal"
                                        data-bs-target="#auditDetailModal"
                                        data-action="<?php echo e($log['action']); ?>"
                                        data-user="<?php echo e($log['full_name'] ?: 'System'); ?>"
                                        data-time="<?php echo e($log['created_at']); ?>"
                                        data-ua="<?php echo e((string)$log['user_agent']); ?>"
                                        data-json="<?php echo e((string)($log['details_json'] ?: '{}')); ?>">
                                    Inspect
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($totalPages > 1): ?>
            <nav class="mt-3"><ul class="pagination pagination-sm justify-content-center mb-0">
                <?php for ($p = 1; $p <= min($totalPages, 25); $p++): ?>
                    <li class="page-item <?php echo $p === $page ? 'active' : ''; ?>"><a class="page-link" href="audit-logs.php?<?php echo e(http_build_query(array_merge($filterQuery, ['page' => $p]))); ?>"><?php echo $p; ?></a></li>
                <?php endfor; ?>
            </ul></nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Audit Detail Modal -->
<div class="modal fade" id="auditDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold">Audit Event Details</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body small">
                <div class="mb-2"><strong>Action:</strong> <span id="adAction"></span></div>
                <div class="mb-2"><strong>Actor:</strong> <span id="adUser"></span> (<span id="adTime" class="text-muted"></span>)</div>
                <div class="mb-2"><strong>User Agent:</strong> <div id="adUa" class="text-muted" style="word-break:break-all;"></div></div>
                <div><strong>Payload JSON:</strong><pre id="adJson" class="bg-light p-2 rounded mt-1 mb-0" style="max-height:220px;overflow:auto;"></pre></div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.btn-audit-detail').forEach(function (btn) {
    btn.addEventListener('click', function () {
        document.getElementById('adAction').textContent = btn.getAttribute('data-action');
        document.getElementById('adUser').textContent = btn.getAttribute('data-user');
        document.getElementById('adTime').textContent = btn.getAttribute('data-time');
        document.getElementById('adUa').textContent = btn.getAttribute('data-ua') || '-';
        var raw = btn.getAttribute('data-json') || '{}';
        try {
            document.getElementById('adJson').textContent = JSON.stringify(JSON.parse(raw), null, 2);
        } catch (e) {
            document.getElementById('adJson').textContent = raw;
        }
    });
});
</script>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
