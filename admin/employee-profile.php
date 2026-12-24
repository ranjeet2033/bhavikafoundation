<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
$adminUser = require_permission('employees');

$id = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
$pdo = db();
$stmt = $pdo->prepare('SELECT e.*, d.name AS dept_name FROM employees e LEFT JOIN departments d ON d.id=e.department_id WHERE e.id = ? LIMIT 1');
$stmt->execute([$id]);
$emp = $stmt->fetch();
if (!$emp) {
    flash_set('danger', 'Employee not found.');
    header('Location: employees.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'upload_attachment') {
        $title = clean_str($_POST['title'] ?? '', 160);
        $docType = clean_str($_POST['doc_type'] ?? 'General', 80);
        if ($title !== '' && !empty($_FILES['attachment']['name'])) {
            $up = upload_file_secure($_FILES['attachment'], 'employee_attachments', [
                'application/pdf' => 'pdf',
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
            ], 5 * 1024 * 1024);
            if ($up['ok']) {
                $orig = clean_str(basename((string)$_FILES['attachment']['name']), 255);
                $pdo->prepare(
                    'INSERT INTO employee_attachments (employee_id, title, doc_type, file_path, original_filename, file_mime, file_size, uploaded_by)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([$id, $title, $docType, $up['relative_path'], $orig, $up['mime'], $up['size'], (int)$adminUser['id']]);
                record_employee_history($id, 'attachment_added', 'Authorized attachment uploaded: ' . $title);
                audit_log('employee_attachment_added', 'employee', $id, ['title' => $title]);
                flash_set('success', 'Attachment uploaded.');
            } else {
                flash_set('danger', $up['error']);
            }
        }
    } elseif ($action === 'delete_attachment') {
        $attId = (int)($_POST['attachment_id'] ?? 0);
        $attStmt = $pdo->prepare('SELECT * FROM employee_attachments WHERE id = ? AND employee_id = ? LIMIT 1');
        $attStmt->execute([$attId, $id]);
        $att = $attStmt->fetch();
        if ($att) {
            $full = BWF_ROOT . '/' . ltrim((string)$att['file_path'], '/\\');
            if (is_file($full)) {
                @unlink($full);
            }
            $pdo->prepare('DELETE FROM employee_attachments WHERE id = ?')->execute([$attId]);
            record_employee_history($id, 'attachment_removed', 'Attachment deleted: ' . $att['title']);
            audit_log('employee_attachment_deleted', 'employee', $id, ['title' => $att['title']]);
            flash_set('success', 'Attachment removed.');
        }
    } elseif ($action === 'set_status') {
        $newStatus = in_array($_POST['new_status'] ?? '', ['active', 'on_leave', 'inactive', 'terminated'], true) ? $_POST['new_status'] : $emp['status'];
        $reason = clean_str($_POST['reason'] ?? 'Updated from profile', 255);
        if (in_array($newStatus, ['inactive', 'terminated'], true)) {
            $pdo->prepare('UPDATE employees SET status=?, deactivated_at=NOW(), deactivated_reason=?, updated_by=? WHERE id=?')
                ->execute([$newStatus, $reason, (int)$adminUser['id'], $id]);
        } else {
            $pdo->prepare('UPDATE employees SET status=?, deactivated_at=NULL, deactivated_reason=NULL, updated_by=? WHERE id=?')
                ->execute([$newStatus, (int)$adminUser['id'], $id]);
        }
        record_employee_history($id, 'status_' . $newStatus, 'Status updated to ' . $newStatus);
        audit_log('employee_status_changed', 'employee', $id, ['status' => $newStatus]);
        flash_set('success', 'Employee status updated.');
    } elseif ($action === 'issue_id') {
        $cardNo = 'BWF-EMP-' . date('Y') . '-' . random_int(1000, 9999);
        $qr = generate_qr_token(16);
        $pdo->prepare(
            'INSERT INTO id_cards (holder_type, holder_id, card_number, qr_token, issue_date, status, issued_by)
             VALUES ("employee", ?, ?, ?, CURDATE(), "active", ?)'
        )->execute([$id, $cardNo, $qr, (int)$adminUser['id']]);
        $pdo->prepare('INSERT INTO verification_history (entity_type, entity_ref, action, new_status, notes, performed_by) VALUES ("employee_id", ?, "issued", "active", "Employee ID card issued", ?)')
            ->execute([$cardNo, (int)$adminUser['id']]);
        record_employee_history($id, 'id_card_issued', 'Employee ID Card issued: ' . $cardNo);
        audit_log('employee_id_issued', 'id_card', $cardNo, ['employee_id' => $id]);
        flash_set('success', 'Employee ID Card issued: ' . $cardNo);
    }
    header('Location: employee-profile.php?id=' . $id);
    exit;
}

$attachments = $pdo->prepare('SELECT * FROM employee_attachments WHERE employee_id = ? ORDER BY id DESC');
$attachments->execute([$id]);
$attRows = $attachments->fetchAll();

$history = $pdo->prepare('SELECT h.*, u.full_name AS actor_name FROM employee_history h LEFT JOIN admin_users u ON u.id=h.performed_by WHERE h.employee_id = ? ORDER BY h.id DESC');
$history->execute([$id]);
$histRows = $history->fetchAll();

$cardsStmt = $pdo->prepare('SELECT * FROM id_cards WHERE holder_type = "employee" AND holder_id = ? ORDER BY id DESC');
$cardsStmt->execute([$id]);
$empCards = $cardsStmt->fetchAll();

$offerStmt = $pdo->prepare('SELECT id, letter_no, designation, issued_at, status, qr_token FROM offer_letters WHERE employee_id = ? ORDER BY id DESC');
$offerStmt->execute([$id]);
$offerRows = $offerStmt->fetchAll();

$apptStmt = $pdo->prepare('SELECT id, letter_no, designation, issued_at, status, qr_token FROM appointment_letters WHERE employee_id = ? ORDER BY id DESC');
$apptStmt->execute([$id]);
$apptRows = $apptStmt->fetchAll();

$expStmt = $pdo->prepare('SELECT id, certificate_no, designation, issued_at, status, qr_token FROM experience_certificates WHERE employee_id = ? ORDER BY id DESC');
$expStmt->execute([$id]);
$expRows = $expStmt->fetchAll();

$relStmt = $pdo->prepare('SELECT id, letter_no, designation, issued_at, status, qr_token FROM relieving_letters WHERE employee_id = ? ORDER BY id DESC');
$relStmt->execute([$id]);
$relRows = $relStmt->fetchAll();

$salStmt = $pdo->prepare('SELECT pay_month, net_salary, payment_status, payment_date FROM salary_records WHERE employee_id = ? ORDER BY pay_month DESC LIMIT 3');
$salStmt->execute([$id]);
$salRows = $salStmt->fetchAll();

$statusBadge = match ($emp['status']) {
    'active' => 'bg-success',
    'on_leave' => 'bg-warning text-dark',
    'terminated' => 'bg-danger',
    default => 'bg-secondary',
};

$adminActive = 'employees';
$adminHeading = 'Employee Profile: ' . $emp['full_name'];
require_once __DIR__ . '/includes/layout_top.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
    <div class="d-flex flex-wrap gap-2">
        <a href="employees.php" class="btn btn-sm btn-outline-secondary rounded-pill px-3">&larr; Back to Employees</a>
        <a href="employees.php?edit=<?php echo $id; ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3"><i class="fa-solid fa-pen me-1"></i> Edit Details</a>
        <button onclick="window.print()" class="btn btn-sm btn-outline-dark rounded-pill px-3"><i class="fa-solid fa-print me-1"></i> Print Profile</button>
    </div>
    <form method="POST" class="d-flex align-items-center gap-2">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="set_status">
        <label class="small text-muted fw-semibold mb-0">Status:</label>
        <select name="new_status" class="form-select form-select-sm" style="width:140px;">
            <?php foreach (['active'=>'Active','on_leave'=>'On Leave','inactive'=>'Inactive','terminated'=>'Terminated'] as $sk=>$sl): ?>
                <option value="<?php echo $sk; ?>" <?php echo $emp['status']===$sk?'selected':''; ?>><?php echo $sl; ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-sm btn-success rounded-pill px-3">Update</button>
    </form>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <!-- Core Profile Card -->
        <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
            <div class="d-flex align-items-center gap-3 mb-3 pb-3 border-bottom">
                <img src="photo-proxy.php?emp=<?php echo $id; ?>" alt="<?php echo e($emp['full_name']); ?>" class="rounded-circle border border-3 border-success" style="width:82px;height:82px;object-fit:cover;object-position:top center;">
                <div>
                    <h2 class="h5 fw-bold mb-0"><?php echo e($emp['full_name']); ?></h2>
                    <div class="small text-success fw-semibold mb-1"><?php echo e($emp['designation']); ?></div>
                    <span class="badge bg-light text-dark border"><?php echo e($emp['emp_code']); ?></span>
                    <span class="badge <?php echo $statusBadge; ?>"><?php echo e(ucwords(str_replace('_', ' ', $emp['status']))); ?></span>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-borderless small mb-0">
                    <tr><th class="text-muted" style="width:42%;">Department</th><td><?php echo e($emp['dept_name'] ?: '-'); ?></td></tr>
                    <tr><th class="text-muted">Email</th><td class="text-break"><?php echo e($emp['email']); ?></td></tr>
                    <tr><th class="text-muted">Mobile</th><td><?php echo e($emp['phone']); ?></td></tr>
                    <tr><th class="text-muted">Joining Date</th><td><?php echo e(date('d M Y', strtotime($emp['joining_date']))); ?></td></tr>
                    <tr><th class="text-muted">Employment Type</th><td><?php echo e(ucwords(str_replace('_', ' ', $emp['employment_type']))); ?></td></tr>
                    <tr><th class="text-muted">Annual CTC</th><td class="fw-bold text-success">INR <?php echo number_format((float)$emp['salary_ctc'], 2); ?></td></tr>
                    <tr><th class="text-muted">Work Location</th><td><?php echo e($emp['work_location']); ?></td></tr>
                    <tr><th class="text-muted">Blood Group</th><td><?php echo e($emp['blood_group'] ?: '-'); ?></td></tr>
                    <tr><th class="text-muted">Address</th><td><?php echo e($emp['address'] ?: '-'); ?></td></tr>
                    <tr><th class="text-muted">Emergency Contact</th><td><?php echo e(($emp['emergency_contact_name'] ?: '-') . ($emp['emergency_contact_phone'] ? ' (' . $emp['emergency_contact_phone'] . ')' : '')); ?></td></tr>
                    <?php if (!empty($emp['deactivated_reason'])): ?>
                        <tr><th class="text-danger">Status Note</th><td class="text-danger"><?php echo e($emp['deactivated_reason']); ?></td></tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>

        <!-- Employee ID Cards -->
        <div class="card border-0 shadow-sm rounded-4 p-3 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h3 class="h6 fw-bold mb-0"><i class="fa-solid fa-id-card text-success me-1"></i> Employee ID Cards</h3>
                <form method="POST" class="d-inline no-print" onsubmit="return confirm('Issue a new QR-verified Employee ID Card?');">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="issue_id">
                    <button type="submit" class="btn btn-sm btn-success rounded-pill px-3 py-0">Issue ID</button>
                </form>
            </div>
            <?php if (empty($empCards)): ?>
                <p class="small text-muted mb-0">No ID card issued yet.</p>
            <?php else: ?>
                <ul class="list-group list-group-flush small">
                    <?php foreach ($empCards as $c): ?>
                        <li class="list-group-item px-0 py-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <strong><?php echo e($c['card_number']); ?></strong>
                                <span class="badge bg-<?php echo $c['status']==='active'?'success':'danger'; ?>"><?php echo e(ucfirst($c['status'])); ?></span>
                            </div>
                            <div class="d-flex gap-1 mt-1 no-print">
                                <a href="../verify/?t=<?php echo urlencode($c['qr_token']); ?>" target="_blank" class="btn btn-sm btn-outline-secondary py-0">Verify</a>
                                <a href="print-id-card.php?id=<?php echo (int)$c['id']; ?>" target="_blank" class="btn btn-sm btn-outline-primary py-0">Print</a>
                                <a href="print-id-card.php?id=<?php echo (int)$c['id']; ?>&pdf=1" class="btn btn-sm btn-outline-success py-0">PDF</a>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <!-- Authorized Attachments -->
        <div class="card border-0 shadow-sm rounded-4 p-3 no-print">
            <h3 class="h6 fw-bold mb-3"><i class="fa-solid fa-paperclip text-success me-1"></i> Authorized Attachments</h3>
            <form method="POST" enctype="multipart/form-data" class="mb-3 bg-light p-2 rounded-3">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="upload_attachment">
                <div class="row g-2 mb-2">
                    <div class="col-7"><input type="text" name="title" class="form-control form-control-sm" placeholder="Document Title *" required></div>
                    <div class="col-5">
                        <select name="doc_type" class="form-select form-select-sm">
                            <option value="Joining Form">Joining Form</option>
                            <option value="KYC / ID">KYC / ID</option>
                            <option value="Qualification">Qualification</option>
                            <option value="Authorization">Authorization</option>
                        </select>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <input type="file" name="attachment" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png" required>
                    <button class="btn btn-sm btn-success text-nowrap fw-semibold" type="submit">Upload</button>
                </div>
            </form>
            <?php if (empty($attRows)): ?>
                <p class="small text-muted mb-0">No attachments uploaded.</p>
            <?php else: ?>
                <ul class="list-group list-group-flush small">
                    <?php foreach ($attRows as $at): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <div>
                                <strong><?php echo e($at['title']); ?></strong><br>
                                <span class="text-muted"><?php echo e($at['doc_type']); ?> &middot; <?php echo number_format(((int)$at['file_size']) / 1024, 1); ?> KB</span>
                            </div>
                            <div class="d-flex gap-1">
                                <a href="download-attachment.php?id=<?php echo (int)$at['id']; ?>" class="btn btn-sm btn-outline-primary py-0">Download</a>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Delete this attachment?');">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="delete_attachment">
                                    <input type="hidden" name="attachment_id" value="<?php echo (int)$at['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger py-0"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-7">
        <!-- Issued HR Letters & Salary Summary -->
        <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h3 class="h6 fw-bold mb-0"><i class="fa-solid fa-file-contract text-success me-1"></i> Issued HR Letters &amp; Payroll</h3>
                <div class="d-flex flex-wrap gap-1 no-print">
                    <a href="offer-letters.php" class="btn btn-sm btn-outline-success py-0">Offer Letters</a>
                    <a href="appointment-letters.php" class="btn btn-sm btn-outline-success py-0">Appointments</a>
                    <a href="salary.php" class="btn btn-sm btn-outline-dark py-0">Salary</a>
                </div>
            </div>

            <?php
            $allDocs = [];
            foreach ($offerRows as $r) {
                $allDocs[] = ['id' => (int)$r['id'], 'print' => 'print-offer.php', 'type' => 'Offer Letter', 'no' => $r['letter_no'], 'date' => $r['issued_at'], 'status' => $r['status'], 'qr' => $r['qr_token']];
            }
            foreach ($apptRows as $r) {
                $allDocs[] = ['id' => (int)$r['id'], 'print' => 'print-appointment.php', 'type' => 'Appointment Letter', 'no' => $r['letter_no'], 'date' => $r['issued_at'], 'status' => $r['status'], 'qr' => $r['qr_token']];
            }
            foreach ($expRows as $r) {
                $allDocs[] = ['id' => (int)$r['id'], 'print' => 'print-experience.php', 'type' => 'Experience Certificate', 'no' => $r['certificate_no'], 'date' => $r['issued_at'], 'status' => $r['status'], 'qr' => $r['qr_token']];
            }
            foreach ($relRows as $r) {
                $allDocs[] = ['id' => (int)$r['id'], 'print' => 'print-relieving.php', 'type' => 'Relieving Letter', 'no' => $r['letter_no'], 'date' => $r['issued_at'], 'status' => $r['status'], 'qr' => $r['qr_token']];
            }
            ?>
            <?php if (empty($allDocs) && empty($salRows)): ?>
                <p class="small text-muted mb-0">No HR letters or salary slips recorded for this employee yet.</p>
            <?php else: ?>
                <?php if (!empty($allDocs)): ?>
                    <div class="table-responsive mb-3">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light small"><tr><th>Document</th><th>Ref No</th><th>Issued</th><th>Status</th><th class="no-print text-end">Actions</th></tr></thead>
                            <tbody>
                                <?php foreach ($allDocs as $doc): ?>
                                    <tr>
                                        <td class="small fw-semibold"><?php echo e($doc['type']); ?></td>
                                        <td class="small"><?php echo e($doc['no']); ?></td>
                                        <td class="small text-nowrap"><?php echo e(date('d M Y', strtotime($doc['date']))); ?></td>
                                        <td><span class="badge bg-<?php echo $doc['status']==='issued'?'success':'secondary'; ?>"><?php echo e(ucfirst($doc['status'])); ?></span></td>
                                        <td class="no-print text-end text-nowrap">
                                            <a href="../verify/?t=<?php echo urlencode($doc['qr']); ?>" target="_blank" class="btn btn-sm btn-outline-secondary py-0">Verify</a>
                                            <a href="<?php echo e($doc['print']); ?>?id=<?php echo $doc['id']; ?>" target="_blank" class="btn btn-sm btn-outline-primary py-0">Print</a>
                                            <a href="<?php echo e($doc['print']); ?>?id=<?php echo $doc['id']; ?>&pdf=1" class="btn btn-sm btn-outline-success py-0">PDF</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <?php if (!empty($salRows)): ?>
                    <h4 class="small fw-bold text-uppercase text-muted mb-2">Recent Salary Records</h4>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light small"><tr><th>Month</th><th>Net Salary</th><th>Status</th><th>Paid On</th></tr></thead>
                            <tbody>
                                <?php foreach ($salRows as $sr): ?>
                                    <tr>
                                        <td class="small fw-semibold"><?php echo e($sr['pay_month']); ?></td>
                                        <td class="small fw-bold text-success">INR <?php echo number_format((float)$sr['net_salary'], 2); ?></td>
                                        <td><span class="badge bg-<?php echo $sr['payment_status']==='paid'?'success':'warning text-dark'; ?>"><?php echo e(ucfirst($sr['payment_status'])); ?></span></td>
                                        <td class="small text-muted"><?php echo $sr['payment_date'] ? e(date('d M Y', strtotime($sr['payment_date']))) : '-'; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <!-- Employee Lifecycle History -->
        <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4">
            <h3 class="h6 fw-bold mb-3"><i class="fa-solid fa-clock-rotate-left text-success me-1"></i> Employee Lifecycle History</h3>
            <?php if (empty($histRows)): ?>
                <p class="small text-muted mb-0">No lifecycle events recorded yet.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light small"><tr><th>Date</th><th>Event</th><th>Summary</th><th>By</th></tr></thead>
                        <tbody>
                            <?php foreach ($histRows as $hr): ?>
                                <tr>
                                    <td class="small text-nowrap"><?php echo e(date('d M Y H:i', strtotime($hr['created_at']))); ?></td>
                                    <td><span class="badge bg-light text-dark border"><?php echo e($hr['event_type']); ?></span></td>
                                    <td class="small"><?php echo e($hr['summary']); ?></td>
                                    <td class="small text-muted"><?php echo e($hr['actor_name'] ?: 'System'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
