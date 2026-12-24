<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
$adminUser = require_permission('verification');

$pdo = db();

$tableMap = [
    'id_card' => ['table' => 'id_cards', 'ref_col' => 'card_number', 'active_val' => 'active'],
    'offer_letter' => ['table' => 'offer_letters', 'ref_col' => 'letter_no', 'active_val' => 'issued'],
    'appointment_letter' => ['table' => 'appointment_letters', 'ref_col' => 'letter_no', 'active_val' => 'issued'],
    'experience_certificate' => ['table' => 'experience_certificates', 'ref_col' => 'certificate_no', 'active_val' => 'issued'],
    'relieving_letter' => ['table' => 'relieving_letters', 'ref_col' => 'letter_no', 'active_val' => 'issued'],
    'authorized_certificate' => ['table' => 'authorized_certificates', 'ref_col' => 'certificate_no', 'active_val' => 'active'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'issue_certificate') {
        $type = clean_str($_POST['certificate_type'] ?? 'Authorization Certificate', 100);
        $recipient = clean_str($_POST['recipient_name'] ?? '', 150);
        $role = clean_str($_POST['designation_or_role'] ?? '', 120);
        $issueDate = clean_str($_POST['issue_date'] ?? date('Y-m-d'), 20) ?: date('Y-m-d');
        $expiryDate = clean_str($_POST['expiry_date'] ?? '', 20) ?: null;
        $signatory = clean_str($_POST['authorized_signatory'] ?? 'Babita Singh (Director)', 120);
        $remarks = clean_str($_POST['remarks'] ?? '', 1000);
        if ($recipient !== '') {
            $certNo = 'BWF/CERT/' . date('Y') . '/' . strtoupper(bin2hex(random_bytes(2))) . random_int(10, 99);
            $qr = generate_qr_token(16);
            $pdo->prepare(
                'INSERT INTO authorized_certificates (certificate_no, certificate_type, recipient_name, designation_or_role, issue_date, expiry_date, authorized_signatory, remarks, qr_token, status, issued_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "active", ?)'
            )->execute([$certNo, $type, $recipient, $role ?: null, $issueDate, $expiryDate, $signatory, $remarks ?: null, $qr, (int)$adminUser['id']]);
            $pdo->prepare('INSERT INTO verification_history (entity_type, entity_ref, action, new_status, notes, performed_by) VALUES ("authorized_certificate", ?, "issued", "active", ?, ?)')
                ->execute([$certNo, $type . ' for ' . $recipient, (int)$adminUser['id']]);
            audit_log('authorized_cert_issued', 'authorized_certificate', $certNo, ['recipient' => $recipient]);
            flash_set('success', 'Authorized Certificate issued: ' . $certNo);
        }
    } elseif (in_array($action, ['activate', 'deactivate', 'revoke', 'regen_qr'], true)) {
        $etype = (string)($_POST['entity_type'] ?? '');
        $eid = (int)($_POST['entity_id'] ?? 0);
        if (isset($tableMap[$etype]) && $eid > 0) {
            $cfg = $tableMap[$etype];
            $curStmt = $pdo->prepare("SELECT id, {$cfg['ref_col']} AS ref_no, status FROM {$cfg['table']} WHERE id = ? LIMIT 1");
            $curStmt->execute([$eid]);
            if ($row = $curStmt->fetch()) {
                $prevStatus = (string)$row['status'];
                if ($action === 'activate') {
                    $newSt = $cfg['active_val'];
                    $pdo->prepare("UPDATE {$cfg['table']} SET status = ? WHERE id = ?")->execute([$newSt, $eid]);
                    $pdo->prepare('INSERT INTO verification_history (entity_type, entity_ref, action, previous_status, new_status, notes, performed_by) VALUES (?, ?, "activated", ?, ?, "Activated by admin", ?)')
                        ->execute([$etype, $row['ref_no'], $prevStatus, $newSt, (int)$adminUser['id']]);
                    flash_set('success', $row['ref_no'] . ' activated.');
                } elseif ($action === 'deactivate') {
                    $pdo->prepare("UPDATE {$cfg['table']} SET status = 'inactive' WHERE id = ?")->execute([$eid]);
                    $pdo->prepare('INSERT INTO verification_history (entity_type, entity_ref, action, previous_status, new_status, notes, performed_by) VALUES (?, ?, "deactivated", ?, "inactive", "Deactivated by admin", ?)')
                        ->execute([$etype, $row['ref_no'], $prevStatus, (int)$adminUser['id']]);
                    flash_set('success', $row['ref_no'] . ' deactivated.');
                } elseif ($action === 'revoke') {
                    $reason = clean_str($_POST['reason'] ?? 'Revoked by verification admin', 255) ?: 'Revoked by verification admin';
                    $pdo->prepare("UPDATE {$cfg['table']} SET status = 'revoked' WHERE id = ?")->execute([$eid]);
                    $pdo->prepare('INSERT INTO verification_history (entity_type, entity_ref, action, previous_status, new_status, notes, performed_by) VALUES (?, ?, "revoked", ?, "revoked", ?, ?)')
                        ->execute([$etype, $row['ref_no'], $prevStatus, $reason, (int)$adminUser['id']]);
                    flash_set('success', $row['ref_no'] . ' revoked.');
                } elseif ($action === 'regen_qr') {
                    $newQr = generate_qr_token(16);
                    $pdo->prepare("UPDATE {$cfg['table']} SET qr_token = ? WHERE id = ?")->execute([$newQr, $eid]);
                    $pdo->prepare('INSERT INTO verification_history (entity_type, entity_ref, action, previous_status, new_status, notes, performed_by) VALUES (?, ?, "qr_regenerated", ?, ?, "QR token regenerated", ?)')
                        ->execute([$etype, $row['ref_no'], $prevStatus, $prevStatus, (int)$adminUser['id']]);
                    flash_set('success', 'New QR verification token generated for ' . $row['ref_no'] . '.');
                }
                audit_log('verification_' . $action, $etype, $row['ref_no']);
            }
        }
    }
    header('Location: verification.php');
    exit;
}

$search = clean_str($_GET['q'] ?? '', 100);
$typeF = clean_str($_GET['type'] ?? '', 40);
$statusF = in_array($_GET['status'] ?? '', ['valid', 'inactive', 'revoked', 'expired'], true) ? $_GET['status'] : '';

$allRecords = [];
$queries = [
    ['entity_type' => 'id_card', 'label' => 'ID Card', 'sql' => "SELECT c.id, c.card_number AS ref_no, COALESCE(e.full_name, d.full_name) AS person_name, c.holder_type AS sub_type, c.issue_date, c.expiry_date, c.status, c.qr_token FROM id_cards c LEFT JOIN employees e ON c.holder_type='employee' AND e.id=c.holder_id LEFT JOIN directors d ON c.holder_type='director' AND d.id=c.holder_id"],
    ['entity_type' => 'offer_letter', 'label' => 'Offer Letter', 'sql' => "SELECT ol.id, ol.letter_no AS ref_no, e.full_name AS person_name, ol.designation AS sub_type, ol.issued_at AS issue_date, NULL AS expiry_date, ol.status, ol.qr_token FROM offer_letters ol INNER JOIN employees e ON e.id=ol.employee_id"],
    ['entity_type' => 'appointment_letter', 'label' => 'Appointment Letter', 'sql' => "SELECT al.id, al.letter_no AS ref_no, e.full_name AS person_name, al.designation AS sub_type, al.issued_at AS issue_date, NULL AS expiry_date, al.status, al.qr_token FROM appointment_letters al INNER JOIN employees e ON e.id=al.employee_id"],
    ['entity_type' => 'experience_certificate', 'label' => 'Experience Certificate', 'sql' => "SELECT ec.id, ec.certificate_no AS ref_no, e.full_name AS person_name, ec.designation AS sub_type, ec.issued_at AS issue_date, NULL AS expiry_date, ec.status, ec.qr_token FROM experience_certificates ec INNER JOIN employees e ON e.id=ec.employee_id"],
    ['entity_type' => 'relieving_letter', 'label' => 'Relieving Letter', 'sql' => "SELECT rl.id, rl.letter_no AS ref_no, e.full_name AS person_name, rl.designation AS sub_type, rl.issued_at AS issue_date, NULL AS expiry_date, rl.status, rl.qr_token FROM relieving_letters rl INNER JOIN employees e ON e.id=rl.employee_id"],
    ['entity_type' => 'authorized_certificate', 'label' => 'Authorized Certificate', 'sql' => "SELECT ac.id, ac.certificate_no AS ref_no, ac.recipient_name AS person_name, ac.certificate_type AS sub_type, ac.issue_date, ac.expiry_date, ac.status, ac.qr_token FROM authorized_certificates ac"],
];

$kpiTotal = 0;
$kpiValid = 0;
$kpiRevokedOrInactive = 0;

foreach ($queries as $qDef) {
    foreach ($pdo->query($qDef['sql'])->fetchAll() as $row) {
        $kpiTotal++;
        $isValidRow = in_array($row['status'], ['active', 'issued'], true);
        if ($isValidRow) {
            $kpiValid++;
        } else {
            $kpiRevokedOrInactive++;
        }

        if ($typeF !== '' && $typeF !== $qDef['entity_type']) {
            continue;
        }
        if ($statusF === 'valid' && !$isValidRow) {
            continue;
        }
        if ($statusF !== '' && $statusF !== 'valid' && $row['status'] !== $statusF) {
            continue;
        }
        if ($search !== '' && stripos($row['ref_no'] . ' ' . $row['person_name'] . ' ' . $row['sub_type'], $search) === false) {
            continue;
        }
        $row['entity_type'] = $qDef['entity_type'];
        $row['type_label'] = $qDef['label'];
        $allRecords[] = $row;
    }
}

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    audit_log('verification_registry_exported', 'verification');
    $csvRows = [];
    foreach ($allRecords as $r) {
        $csvRows[] = [$r['ref_no'], $r['type_label'], $r['person_name'], $r['sub_type'], $r['issue_date'], $r['expiry_date'] ?: '-', $r['status']];
    }
    admin_export_csv('verification_registry_' . date('Ymd') . '.csv', ['Ref No', 'Type', 'Person', 'Role / Subtitle', 'Issue Date', 'Expiry Date', 'Status'], $csvRows);
}

$totalRecords = count($allRecords);
$perPage = 12;
$totalPages = max(1, (int)ceil($totalRecords / $perPage));
$page = isset($_GET['page']) && ctype_digit((string)$_GET['page']) ? max(1, min($totalPages, (int)$_GET['page'])) : 1;
$records = array_slice($allRecords, ($page - 1) * $perPage, $perPage);

$totalScans = (int)$pdo->query('SELECT COUNT(*) FROM qr_verification_logs')->fetchColumn();
$logs = $pdo->query('SELECT * FROM qr_verification_logs ORDER BY id DESC LIMIT 25')->fetchAll();
$hist = $pdo->query('SELECT h.*, u.full_name AS actor_name FROM verification_history h LEFT JOIN admin_users u ON u.id=h.performed_by ORDER BY h.id DESC LIMIT 25')->fetchAll();

$filterQuery = array_filter(['q' => $search ?: null, 'type' => $typeF ?: null, 'status' => $statusF ?: null]);

$adminActive = 'verification';
$adminHeading = 'Document Verification Registry & Controls';
require_once __DIR__ . '/includes/layout_top.php';
?>

<!-- KPI Row -->
<style>
.ver-kpi { border: 1px solid #e6ece8; border-top: 3px solid #14532D; transition: transform .18s ease, box-shadow .18s ease; }
.ver-kpi:hover { transform: translateY(-2px); box-shadow: 0 10px 22px rgba(20,83,45,.08) !important; }
.ver-kpi-icon { width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; }
</style>
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card ver-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0d6efd;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Registered Records</div><div class="fs-3 fw-bold text-dark lh-1"><?php echo $kpiTotal; ?></div></div>
                <span class="ver-kpi-icon bg-primary-subtle text-primary"><i class="fa-solid fa-qrcode"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card ver-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#198754;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Valid / Active</div><div class="fs-3 fw-bold text-success lh-1"><?php echo $kpiValid; ?></div></div>
                <span class="ver-kpi-icon bg-success-subtle text-success"><i class="fa-solid fa-shield-check"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card ver-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#dc3545;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Revoked / Inactive</div><div class="fs-3 fw-bold text-danger lh-1"><?php echo $kpiRevokedOrInactive; ?></div></div>
                <span class="ver-kpi-icon bg-danger-subtle text-danger"><i class="fa-solid fa-ban"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card ver-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0dcaf0;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Public QR Scans</div><div class="fs-3 fw-bold text-dark lh-1"><?php echo $totalScans; ?></div></div>
                <span class="ver-kpi-icon bg-info-subtle text-info"><i class="fa-solid fa-magnifying-glass"></i></span>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 class="h6 fw-bold mb-0">Issued Verification Records (<?php echo $totalRecords; ?>)</h2>
                    <small class="text-muted">Activate, deactivate, revoke, or regenerate QR tokens</small>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="../verify/" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-3"><i class="fa-solid fa-globe me-1"></i> Public /verify/</a>
                    <a href="verification.php?<?php echo e(http_build_query(array_merge($filterQuery, ['export' => 'csv']))); ?>" class="btn btn-sm btn-outline-success rounded-pill px-3"><i class="fa-solid fa-file-excel me-1"></i> CSV</a>
                    <button type="button" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#issueCertModal">
                        <i class="fa-solid fa-plus me-1"></i> Issue Certificate
                    </button>
                </div>
            </div>

            <form method="GET" class="row g-2 mb-3 bg-light p-2 rounded-3">
                <div class="col-md-4"><input type="text" name="q" class="form-control form-control-sm" placeholder="Search doc no, name, type..." value="<?php echo e($search); ?>"></div>
                <div class="col-md-3">
                    <select name="type" class="form-select form-select-sm">
                        <option value="">All Document Types</option>
                        <option value="id_card" <?php echo $typeF==='id_card'?'selected':''; ?>>Director / Employee IDs</option>
                        <option value="offer_letter" <?php echo $typeF==='offer_letter'?'selected':''; ?>>Offer Letters</option>
                        <option value="appointment_letter" <?php echo $typeF==='appointment_letter'?'selected':''; ?>>Appointment Letters</option>
                        <option value="experience_certificate" <?php echo $typeF==='experience_certificate'?'selected':''; ?>>Experience Certificates</option>
                        <option value="relieving_letter" <?php echo $typeF==='relieving_letter'?'selected':''; ?>>Relieving Letters</option>
                        <option value="authorized_certificate" <?php echo $typeF==='authorized_certificate'?'selected':''; ?>>Authorized Certificates</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Status</option>
                        <option value="valid" <?php echo $statusF==='valid'?'selected':''; ?>>Valid</option>
                        <option value="inactive" <?php echo $statusF==='inactive'?'selected':''; ?>>Inactive</option>
                        <option value="revoked" <?php echo $statusF==='revoked'?'selected':''; ?>>Revoked</option>
                        <option value="expired" <?php echo $statusF==='expired'?'selected':''; ?>>Expired</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-1">
                    <button class="btn btn-sm btn-success w-100 fw-semibold" type="submit">Filter</button>
                    <?php if ($search !== '' || $typeF !== '' || $statusF !== ''): ?>
                        <a href="verification.php" class="btn btn-sm btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </div>
            </form>

            <?php if (empty($records)): ?>
                <div class="text-center py-4 text-muted small">
                    <i class="fa-solid fa-qrcode fa-2x mb-2 d-block"></i>
                    No verification records found.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-uppercase text-muted">
                            <tr><th>Ref &amp; Type</th><th>Person</th><th>Status</th><th class="text-end">Controls</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $rec): ?>
                                <?php
                                $typeIcon = match ($rec['entity_type']) {
                                    'id_card' => 'fa-id-card text-primary',
                                    'offer_letter' => 'fa-file-signature text-success',
                                    'appointment_letter' => 'fa-file-contract text-info',
                                    'experience_certificate' => 'fa-award text-warning',
                                    'relieving_letter' => 'fa-file-export text-secondary',
                                    default => 'fa-certificate text-success',
                                };
                                ?>
                                <tr>
                                    <td class="small">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="rounded-2 p-2 bg-light border flex-shrink-0"><i class="fa-solid <?php echo $typeIcon; ?>"></i></span>
                                            <div>
                                                <strong class="text-dark font-monospace"><?php echo e($rec['ref_no']); ?></strong><br>
                                                <span class="text-muted"><?php echo e($rec['type_label']); ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="small"><?php echo e($rec['person_name']); ?><br><span class="text-muted"><?php echo e($rec['sub_type']); ?></span></td>
                                    <td><span class="badge bg-<?php echo in_array($rec['status'], ['active', 'issued'], true) ? 'success' : ($rec['status'] === 'revoked' ? 'danger' : 'secondary'); ?>"><?php echo e(ucfirst($rec['status'])); ?></span></td>
                                    <td class="text-end text-nowrap">
                                        <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                            <a href="../verify/?t=<?php echo urlencode($rec['qr_token']); ?>" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2">Verify</a>
                                            <?php if ($rec['entity_type'] === 'authorized_certificate'): ?>
                                                <a href="print-certificate.php?id=<?php echo (int)$rec['id']; ?>&pdf=1" class="btn btn-sm btn-outline-success py-0 px-2">PDF</a>
                                            <?php endif; ?>
                                            <form method="POST" class="d-inline">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="entity_type" value="<?php echo e($rec['entity_type']); ?>">
                                                <input type="hidden" name="entity_id" value="<?php echo (int)$rec['id']; ?>">
                                                <input type="hidden" name="action" value="<?php echo in_array($rec['status'], ['active', 'issued'], true) ? 'deactivate' : 'activate'; ?>">
                                                <button class="btn btn-sm btn-outline-secondary py-0 px-2" type="submit"><?php echo in_array($rec['status'], ['active', 'issued'], true) ? 'Deactivate' : 'Activate'; ?></button>
                                            </form>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('Regenerate QR token? Old QR code will stop working.');">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="entity_type" value="<?php echo e($rec['entity_type']); ?>">
                                                <input type="hidden" name="entity_id" value="<?php echo (int)$rec['id']; ?>">
                                                <input type="hidden" name="action" value="regen_qr">
                                                <button class="btn btn-sm btn-outline-dark py-0 px-2" type="submit">Regen QR</button>
                                            </form>
                                            <?php if ($rec['status'] !== 'revoked'): ?>
                                                <button type="button"
                                                        class="btn btn-sm btn-outline-danger py-0 px-2 btn-revoke-ver"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#revokeVerModal"
                                                        data-etype="<?php echo e($rec['entity_type']); ?>"
                                                        data-eid="<?php echo (int)$rec['id']; ?>"
                                                        data-ref="<?php echo e($rec['ref_no']); ?>">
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
                                <a class="page-link" href="verification.php?<?php echo e(http_build_query(array_merge($filterQuery, ['page' => $p]))); ?>"><?php echo $p; ?></a>
                            </li>
                        <?php endfor; ?>
                    </ul></nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 h-100">
            <h2 class="h6 fw-bold mb-3"><i class="fa-solid fa-magnifying-glass-chart text-success me-2"></i>Recent Public Scan / Verification Logs</h2>
            <?php if (empty($logs)): ?>
                <div class="text-center py-4 bg-light rounded-3 small text-muted">No public verification scans logged yet.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light small text-uppercase text-muted"><tr><th>Time</th><th>Type</th><th>Result</th><th>IP</th></tr></thead>
                        <tbody>
                            <?php foreach ($logs as $l): ?>
                                <tr>
                                    <td class="small text-nowrap"><?php echo e(date('d M H:i', strtotime($l['verified_at']))); ?></td>
                                    <td class="small"><?php echo e($l['entity_type']); ?></td>
                                    <td><span class="badge bg-<?php echo $l['result']==='valid'?'success':'danger'; ?>"><?php echo e(ucfirst($l['result'])); ?></span></td>
                                    <td class="small text-muted font-monospace"><?php echo e($l['verifier_ip']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 h-100">
            <h2 class="h6 fw-bold mb-3"><i class="fa-solid fa-clock-rotate-left text-success me-2"></i>Issuance &amp; Status Change History</h2>
            <?php if (empty($hist)): ?>
                <div class="text-center py-4 bg-light rounded-3 small text-muted">No status changes recorded yet.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light small text-uppercase text-muted"><tr><th>Time</th><th>Ref</th><th>Action</th><th>By</th></tr></thead>
                        <tbody>
                            <?php foreach ($hist as $h): ?>
                                <tr>
                                    <td class="small text-nowrap"><?php echo e(date('d M H:i', strtotime($h['created_at']))); ?></td>
                                    <td class="small fw-semibold font-monospace"><?php echo e($h['entity_ref']); ?></td>
                                    <td class="small"><?php echo e($h['action']); ?> (<?php echo e($h['new_status']); ?>)</td>
                                    <td class="small text-muted"><?php echo e($h['actor_name'] ?: 'System'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Issue Authorized Certificate Modal -->
<div class="modal fade" id="issueCertModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold"><i class="fa-solid fa-certificate text-success me-2"></i>Issue Authorized Certificate</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="issue_certificate">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Certificate Type *</label>
                            <select name="certificate_type" class="form-select form-select-sm">
                                <option value="Volunteer Certificate">Volunteer Certificate</option>
                                <option value="Training Completion Certificate">Training Completion Certificate</option>
                                <option value="Appreciation Certificate">Appreciation Certificate</option>
                                <option value="Authorization Letter">Authorization Letter</option>
                            </select>
                        </div>
                        <div class="col-md-6"><label class="form-label small fw-bold">Recipient Name *</label><input type="text" name="recipient_name" class="form-control form-control-sm" required></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">Role / Program</label><input type="text" name="designation_or_role" class="form-control form-control-sm"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">Signatory</label><input type="text" name="authorized_signatory" class="form-control form-control-sm" value="Babita Singh (Director)"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">Issue Date</label><input type="date" name="issue_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>" required></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">Expiry (Optional)</label><input type="date" name="expiry_date" class="form-control form-control-sm"></div>
                        <div class="col-12"><label class="form-label small fw-bold">Remarks</label><textarea name="remarks" rows="2" class="form-control form-control-sm"></textarea></div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-sm btn-success fw-bold rounded-pill px-4" type="submit">Issue Certificate &amp; QR</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Revoke Verification Modal -->
<div class="modal fade" id="revokeVerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold text-danger">Revoke Document / Credential</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="revoke">
                    <input type="hidden" name="entity_type" id="rvType" value="">
                    <input type="hidden" name="entity_id" id="rvId" value="">
                    <p class="small text-muted mb-2">Revoking <strong id="rvRef" class="text-dark"></strong> will immediately mark it <strong>REVOKED</strong> on the public verification portal.</p>
                    <label class="form-label small fw-bold">Reason for Revocation *</label>
                    <input type="text" name="reason" class="form-control form-control-sm" required placeholder="e.g. Lost card / superseded / invalid">
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-danger fw-bold rounded-pill px-4">Revoke Now</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.btn-revoke-ver').forEach(function (btn) {
    btn.addEventListener('click', function () {
        document.getElementById('rvType').value = btn.getAttribute('data-etype');
        document.getElementById('rvId').value = btn.getAttribute('data-eid');
        document.getElementById('rvRef').textContent = btn.getAttribute('data-ref');
    });
});
</script>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
