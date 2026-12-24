<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
$adminUser = require_permission('directors');

$id = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
$pdo = db();
$stmt = $pdo->prepare('SELECT * FROM directors WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$dir = $stmt->fetch();
if (!$dir) {
    flash_set('danger', 'Director not found.');
    header('Location: directors.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'add_appointment') {
        $desig = clean_str($_POST['designation'] ?? $dir['designation'], 120);
        $apptDate = clean_str($_POST['appointment_date'] ?? date('Y-m-d'), 20);
        $endDate = clean_str($_POST['tenure_end_date'] ?? '', 20) ?: null;
        $notes = clean_str($_POST['notes'] ?? '', 1000);
        $apptNo = 'BWF/DIR/APPT/' . date('Y') . '/' . random_int(100, 999);
        $pdo->prepare(
            'INSERT INTO director_appointments (director_id, appointment_no, designation, appointment_date, tenure_end_date, status, notes, created_by)
             VALUES (?, ?, ?, ?, ?, "active", ?, ?)'
        )->execute([$id, $apptNo, $desig, $apptDate, $endDate, $notes ?: null, (int)$adminUser['id']]);
        audit_log('director_appointment_added', 'director_appointment', $apptNo, ['director_id' => $id]);
        flash_set('success', 'Appointment record added: ' . $apptNo);
    } elseif ($action === 'add_resolution') {
        $title = clean_str($_POST['title'] ?? '', 200);
        $resDate = clean_str($_POST['resolution_date'] ?? date('Y-m-d'), 20);
        $summary = clean_str($_POST['summary'] ?? '', 2000);
        if ($title !== '' && $summary !== '') {
            $resNo = 'BWF/BR/' . date('Y') . '/' . random_int(100, 999);
            $qr = generate_qr_token(16);
            $pdo->prepare(
                'INSERT INTO board_resolutions (resolution_no, director_id, title, resolution_date, summary, status, qr_token, created_by)
                 VALUES (?, ?, ?, ?, ?, "active", ?, ?)'
            )->execute([$resNo, $id, $title, $resDate, $summary, $qr, (int)$adminUser['id']]);
            $pdo->prepare('INSERT INTO verification_history (entity_type, entity_ref, action, new_status, notes, performed_by) VALUES ("board_resolution", ?, "issued", "active", ?, ?)')
                ->execute([$resNo, $title, (int)$adminUser['id']]);
            audit_log('board_resolution_created', 'board_resolution', $resNo, ['director_id' => $id]);
            flash_set('success', 'Board Resolution recorded: ' . $resNo);
        }
    } elseif ($action === 'issue_id') {
        $cardNo = 'BWF-DIR-' . date('Y') . '-' . random_int(1000, 9999);
        $qr = generate_qr_token(16);
        $pdo->prepare(
            'INSERT INTO id_cards (holder_type, holder_id, card_number, qr_token, issue_date, status, issued_by)
             VALUES ("director", ?, ?, ?, CURDATE(), "active", ?)'
        )->execute([$id, $cardNo, $qr, (int)$adminUser['id']]);
        $pdo->prepare('INSERT INTO verification_history (entity_type, entity_ref, action, new_status, notes, performed_by) VALUES ("director_id", ?, "issued", "active", "Director ID card issued", ?)')
            ->execute([$cardNo, (int)$adminUser['id']]);
        audit_log('director_id_issued', 'id_card', $cardNo);
        flash_set('success', 'Director ID Card issued: ' . $cardNo);
    }
    header('Location: director-profile.php?id=' . $id);
    exit;
}

$appts = $pdo->prepare('SELECT * FROM director_appointments WHERE director_id = ? ORDER BY appointment_date DESC, id DESC');
$appts->execute([$id]);
$appointments = $appts->fetchAll();

$resStmt = $pdo->prepare('SELECT * FROM board_resolutions WHERE director_id = ? OR director_id IS NULL ORDER BY resolution_date DESC, id DESC');
$resStmt->execute([$id]);
$resolutions = $resStmt->fetchAll();

$cardsStmt = $pdo->prepare('SELECT * FROM id_cards WHERE holder_type = "director" AND holder_id = ? ORDER BY id DESC');
$cardsStmt->execute([$id]);
$cards = $cardsStmt->fetchAll();

$photoSrc = 'staff-photo.php?director_id=' . $id;

$adminActive = 'directors';
$adminHeading = 'Director Profile: ' . $dir['full_name'];
require_once __DIR__ . '/includes/layout_top.php';
?>

<div class="mb-3 no-print">
    <a href="directors.php" class="btn btn-sm btn-outline-secondary">&larr; Back to Directors</a>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-3 p-4 text-center mb-3">
            <img src="<?php echo e($photoSrc); ?>" alt="<?php echo e($dir['full_name']); ?>" class="rounded-circle mx-auto mb-3 border border-3 border-success" style="width:110px;height:110px;object-fit:cover;object-position:top center;">
            <h2 class="h5 fw-bold mb-1"><?php echo e($dir['full_name']); ?></h2>
            <div class="small text-success fw-semibold mb-2"><?php echo e($dir['designation']); ?></div>
            <div class="mb-3">
                <span class="badge bg-success"><?php echo e($dir['director_code']); ?></span>
                <span class="badge bg-<?php echo $dir['status']==='active'?'primary':'secondary'; ?>"><?php echo e(ucfirst($dir['status'])); ?></span>
            </div>
            <div class="text-start small border-top pt-3">
                <div class="mb-1"><strong>Appointment Date:</strong> <?php echo e($dir['appointment_date'] ? date('d M Y', strtotime($dir['appointment_date'])) : '30 Jul 2026'); ?></div>
                <?php if (!empty($dir['din_number'])): ?><div class="mb-1"><strong>DIN:</strong> <?php echo e($dir['din_number']); ?></div><?php endif; ?>
                <div class="text-muted mt-2"><?php echo e($dir['bio']); ?></div>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4 p-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h3 class="h6 fw-bold mb-0">Director ID Cards</h3>
                <form method="POST" class="d-inline" onsubmit="return confirm('Issue a new QR-verified Director ID Card?');">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="issue_id">
                    <button type="submit" class="btn btn-xs btn-success rounded-pill px-2 py-0" style="font-size:0.75rem;">
                        <i class="fa-solid fa-plus me-1"></i>Issue ID
                    </button>
                </form>
            </div>
            <?php if (empty($cards)): ?>
                <p class="small text-muted mb-0">No ID card issued yet. Click "Issue ID" above to generate one.</p>
            <?php else: ?>
                <ul class="list-group list-group-flush small">
                    <?php foreach ($cards as $c): ?>
                        <li class="list-group-item px-0 py-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <strong><?php echo e($c['card_number']); ?></strong>
                                <span class="badge bg-<?php echo $c['status']==='active'?'success':'danger'; ?>"><?php echo e(ucfirst($c['status'])); ?></span>
                            </div>
                            <div class="d-flex gap-1 mt-1">
                                <a href="../verify/?t=<?php echo urlencode($c['qr_token']); ?>" target="_blank" class="btn btn-sm btn-outline-secondary py-0">Verify</a>
                                <a href="print-id-card.php?id=<?php echo (int)$c['id']; ?>" target="_blank" class="btn btn-sm btn-outline-primary py-0">Print</a>
                                <a href="print-id-card.php?id=<?php echo (int)$c['id']; ?>&pdf=1" class="btn btn-sm btn-outline-success py-0">PDF</a>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-3 p-3 mb-4">
            <h3 class="h6 fw-bold mb-3">Appointment Records</h3>
            <form method="POST" class="row g-2 mb-3 bg-light p-2 rounded">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="add_appointment">
                <div class="col-md-3"><input type="text" name="designation" class="form-control form-control-sm" value="<?php echo e($dir['designation']); ?>" required></div>
                <div class="col-md-3"><input type="date" name="appointment_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>" required></div>
                <div class="col-md-4"><input type="text" name="notes" class="form-control form-control-sm" placeholder="Appointment notes..."></div>
                <div class="col-md-2"><button class="btn btn-sm btn-success w-100" type="submit">Add</button></div>
            </form>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Ref No</th><th>Designation</th><th>Date</th><th>Status</th><th>Notes</th></tr></thead>
                    <tbody>
                        <?php if (empty($appointments)): ?>
                            <tr><td colspan="5" class="text-center small text-muted py-3">No appointment records found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($appointments as $ap): ?>
                                <tr>
                                    <td class="small fw-semibold"><?php echo e($ap['appointment_no']); ?></td>
                                    <td class="small"><?php echo e($ap['designation']); ?></td>
                                    <td class="small"><?php echo e(date('d M Y', strtotime($ap['appointment_date']))); ?></td>
                                    <td><span class="badge bg-success"><?php echo e(ucfirst($ap['status'])); ?></span></td>
                                    <td class="small text-muted"><?php echo e((string)$ap['notes']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-3 p-3">
            <h3 class="h6 fw-bold mb-3">Board Resolution Records</h3>
            <form method="POST" class="row g-2 mb-3 bg-light p-2 rounded">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="add_resolution">
                <div class="col-md-5"><input type="text" name="title" class="form-control form-control-sm" placeholder="Resolution Title *" required></div>
                <div class="col-md-3"><input type="date" name="resolution_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>" required></div>
                <div class="col-md-4"><button class="btn btn-sm btn-dark w-100" type="submit">Record Resolution</button></div>
                <div class="col-12"><textarea name="summary" rows="2" class="form-control form-control-sm" placeholder="Resolution summary / authorization details *" required></textarea></div>
            </form>
            <?php if (empty($resolutions)): ?>
                <p class="small text-muted mb-0">No board resolutions recorded yet.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Resolution No</th><th>Title</th><th>Date</th><th>Status</th><th>QR</th></tr></thead>
                        <tbody>
                            <?php foreach ($resolutions as $r): ?>
                                <tr>
                                    <td class="small fw-semibold"><?php echo e($r['resolution_no']); ?></td>
                                    <td class="small"><strong><?php echo e($r['title']); ?></strong><br><span class="text-muted"><?php echo e($r['summary']); ?></span></td>
                                    <td class="small text-nowrap"><?php echo e(date('d M Y', strtotime($r['resolution_date']))); ?></td>
                                    <td><span class="badge bg-<?php echo $r['status']==='active'?'success':'danger'; ?>"><?php echo e($r['status']); ?></span></td>
                                    <td><a href="../verify/?t=<?php echo urlencode($r['qr_token']); ?>" target="_blank" class="btn btn-sm btn-outline-success py-0">Verify</a></td>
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
