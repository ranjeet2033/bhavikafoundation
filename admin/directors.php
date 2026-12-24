<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
$adminUser = require_permission('directors');

$adminActive = 'directors';
$adminHeading = 'Directors Management';

$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $name = clean_str($_POST['full_name'] ?? '', 120);
        $desig = clean_str($_POST['designation'] ?? 'Director', 120);
        $din = clean_str($_POST['din_number'] ?? '', 30);
        $appt = clean_str($_POST['appointment_date'] ?? '', 20);
        $bio = clean_str($_POST['bio'] ?? '', 1000);
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if (!empty($_FILES['photo']['name'])) {
            $up = upload_file_secure($_FILES['photo'], 'staff_photos', ['image/jpeg' => 'jpg', 'image/png' => 'png'], 3 * 1024 * 1024);
            if ($up['ok']) {
                $pdo->prepare('UPDATE directors SET photo_path=? WHERE id=?')->execute([$up['relative_path'], $id]);
            } else {
                flash_set('warning', $up['error'] ?? 'Photo upload failed.');
            }
        }

        $pdo->prepare('UPDATE directors SET full_name=?, designation=?, din_number=?, appointment_date=?, bio=?, status=? WHERE id=?')
            ->execute([$name, $desig, $din ?: null, $appt ?: null, $bio, $status, $id]);
        audit_log('director_updated', 'director', $id, ['full_name' => $name]);
        flash_set('success', 'Director profile updated.');
    } elseif ($action === 'create') {
        $name = clean_str($_POST['full_name'] ?? '', 120);
        $desig = clean_str($_POST['designation'] ?? 'Director', 120);
        $din = clean_str($_POST['din_number'] ?? '', 30);
        $appt = clean_str($_POST['appointment_date'] ?? date('Y-m-d'), 20);
        $bio = clean_str($_POST['bio'] ?? '', 1000);
        if ($name !== '') {
            $code = 'DIR-BWF-' . random_int(100, 999);
            $photoPath = null;
            if (!empty($_FILES['photo']['name'])) {
                $up = upload_file_secure($_FILES['photo'], 'staff_photos', ['image/jpeg' => 'jpg', 'image/png' => 'png'], 3 * 1024 * 1024);
                if ($up['ok']) {
                    $photoPath = $up['relative_path'];
                }
            }
            $pdo->prepare(
                'INSERT INTO directors (director_code, din_number, full_name, designation, photo_path, bio, appointment_date, status, display_order)
                 VALUES (?, ?, ?, ?, ?, ?, ?, "active", 9)'
            )->execute([$code, $din ?: null, $name, $desig, $photoPath, $bio, $appt]);
            $newDirId = (int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO director_appointments (director_id, appointment_no, designation, appointment_date, status, created_by) VALUES (?, ?, ?, ?, "active", ?)')
                ->execute([$newDirId, 'BWF/DIR/APPT/' . date('Y') . '/' . random_int(100, 999), $desig, $appt, (int)$adminUser['id']]);
            audit_log('director_created', 'director', $code, ['full_name' => $name]);
            flash_set('success', 'Director added: ' . $code);
        }
    } elseif ($action === 'issue_id') {
        $id = (int)($_POST['director_id'] ?? 0);
        if ($id > 0) {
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
    }
    header('Location: directors.php');
    exit;
}

$search = clean_str($_GET['q'] ?? '', 100);
$statusF = in_array($_GET['status'] ?? '', ['active', 'inactive'], true) ? $_GET['status'] : '';
$where = ['1=1'];
$params = [];
if ($search !== '') {
    $where[] = '(full_name LIKE ? OR director_code LIKE ? OR designation LIKE ? OR din_number LIKE ?)';
    $like = "%$search%";
    array_push($params, $like, $like, $like, $like);
}
if ($statusF !== '') {
    $where[] = 'status = ?';
    $params[] = $statusF;
}
$stmt = $pdo->prepare('SELECT * FROM directors WHERE ' . implode(' AND ', $where) . ' ORDER BY display_order ASC, id ASC');
$stmt->execute($params);
$directors = $stmt->fetchAll();

$allDirectors = $pdo->query('SELECT id, full_name, status FROM directors ORDER BY display_order ASC, id ASC')->fetchAll();
$totalDirectors = count($allDirectors);
$activeDirectors = count(array_filter($allDirectors, static fn(array $r): bool => $r['status'] === 'active'));
$totalDirCards = (int)$pdo->query('SELECT COUNT(*) FROM id_cards WHERE holder_type = "director"')->fetchColumn();
$totalResolutions = (int)$pdo->query('SELECT COUNT(*) FROM board_resolutions')->fetchColumn();

$dirCards = $pdo->query(
    'SELECT c.*, d.full_name, d.director_code
     FROM id_cards c
     INNER JOIN directors d ON d.id = c.holder_id
     WHERE c.holder_type = "director"
     ORDER BY c.id DESC LIMIT 10'
)->fetchAll();

require_once __DIR__ . '/includes/layout_top.php';
?>

<style>
.director-card {
    border: 1px solid #e5ece7;
    border-left: 4px solid #14532D;
    transition: box-shadow 0.2s ease, transform 0.2s ease;
}
.director-card:hover {
    box-shadow: 0 10px 24px rgba(20, 83, 45, 0.08) !important;
}
.director-avatar {
    width: 76px;
    height: 76px;
    object-fit: cover;
    object-position: top center;
    border: 3px solid #dcfce7;
}
</style>

<!-- KPI Summary Row -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#14532D;">
            <div class="d-flex align-items-start justify-content-between">
                <div>
                    <div class="small text-muted fw-semibold mb-1">Total Directors</div>
                    <div class="fs-3 fw-bold text-dark lh-1"><?php echo $totalDirectors; ?></div>
                </div>
                <span class="erp-kpi-icon bg-success-subtle text-success"><i class="fa-solid fa-user-tie"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#198754;">
            <div class="d-flex align-items-start justify-content-between">
                <div>
                    <div class="small text-muted fw-semibold mb-1">Active on Board</div>
                    <div class="fs-3 fw-bold text-success lh-1"><?php echo $activeDirectors; ?></div>
                </div>
                <span class="erp-kpi-icon bg-success-subtle text-success"><i class="fa-solid fa-circle-check"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0d6efd;">
            <div class="d-flex align-items-start justify-content-between">
                <div>
                    <div class="small text-muted fw-semibold mb-1">Director ID Cards</div>
                    <div class="fs-3 fw-bold text-primary lh-1"><?php echo $totalDirCards; ?></div>
                </div>
                <span class="erp-kpi-icon bg-primary-subtle text-primary"><i class="fa-solid fa-id-card"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#f59e0b;">
            <div class="d-flex align-items-start justify-content-between">
                <div>
                    <div class="small text-muted fw-semibold mb-1">Board Resolutions</div>
                    <div class="fs-3 fw-bold text-dark lh-1"><?php echo $totalResolutions; ?></div>
                </div>
                <span class="erp-kpi-icon bg-warning-subtle text-warning"><i class="fa-solid fa-file-signature"></i></span>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <!-- Search & Action Header -->
        <div class="card border-0 shadow-sm rounded-4 p-3 mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 class="h6 fw-bold mb-0">Board of Directors Directory</h2>
                    <small class="text-muted">Manage director profiles, appointments, board resolutions &amp; ID cards</small>
                </div>
                <button type="button" class="btn btn-success btn-sm rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#addDirectorModal">
                    <i class="fa-solid fa-plus me-1"></i> Add Director
                </button>
            </div>
            <form method="GET" class="row g-2">
                <div class="col-md-6">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                        <input type="text" name="q" class="form-control" placeholder="Search by name, code, designation or DIN..." value="<?php echo e($search); ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Status</option>
                        <option value="active" <?php echo $statusF==='active'?'selected':''; ?>>Active</option>
                        <option value="inactive" <?php echo $statusF==='inactive'?'selected':''; ?>>Inactive</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-1">
                    <button class="btn btn-sm btn-success w-100 fw-semibold" type="submit">Filter</button>
                    <?php if ($search !== '' || $statusF !== ''): ?>
                        <a href="directors.php" class="btn btn-sm btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <?php if (empty($directors)): ?>
            <div class="card border-0 shadow-sm rounded-4 p-5 text-center">
                <div class="text-muted mb-2"><i class="fa-solid fa-user-slash fa-2x"></i></div>
                <h3 class="h6 fw-bold mb-1">No Directors Found</h3>
                <p class="small text-muted mb-3">No director records match your current search or filter.</p>
                <div><a href="directors.php" class="btn btn-sm btn-outline-success rounded-pill px-3">Show All Directors</a></div>
            </div>
        <?php else: ?>
            <?php foreach ($directors as $d): ?>
                <?php
                $dirId = (int)$d['id'];
                $photoSrc = 'staff-photo.php?director_id=' . $dirId;
                $editCollapseId = 'editDirector_' . $dirId;
                ?>
                <div class="card director-card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-3 bg-white">
                    <div class="d-flex flex-column flex-sm-row align-items-start gap-3">
                        <img src="<?php echo e($photoSrc); ?>" alt="<?php echo e($d['full_name']); ?>" class="rounded-circle director-avatar flex-shrink-0">
                        <div class="flex-grow-1 w-100">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-1">
                                <div>
                                    <h3 class="h5 fw-bold text-dark mb-0"><?php echo e($d['full_name']); ?></h3>
                                    <div class="small text-success fw-semibold"><?php echo e($d['designation']); ?></div>
                                </div>
                                <div class="d-flex flex-wrap gap-1">
                                    <span class="badge bg-success-subtle text-success border border-success-subtle"><?php echo e($d['director_code']); ?></span>
                                    <span class="badge bg-<?php echo $d['status']==='active'?'primary':'secondary'; ?>"><?php echo e(ucfirst($d['status'])); ?></span>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-3 small text-muted mb-2">
                                <span><i class="fa-regular fa-calendar me-1"></i> Appointed: <strong><?php echo e($d['appointment_date'] ? date('d M Y', strtotime($d['appointment_date'])) : '30 Jul 2026'); ?></strong></span>
                                <span><i class="fa-solid fa-hashtag me-1"></i> DIN: <strong><?php echo !empty($d['din_number']) ? e($d['din_number']) : 'Not Assigned'; ?></strong></span>
                            </div>

                            <?php if (!empty($d['bio'])): ?>
                                <p class="small text-secondary mb-3"><?php echo e($d['bio']); ?></p>
                            <?php endif; ?>

                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <a href="director-profile.php?id=<?php echo $dirId; ?>" class="btn btn-sm btn-success rounded-pill px-3">
                                    <i class="fa-solid fa-id-badge me-1"></i> Profile, Appointments &amp; Resolutions
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-bs-toggle="collapse" data-bs-target="#<?php echo $editCollapseId; ?>" aria-expanded="false">
                                    <i class="fa-solid fa-pen-to-square me-1"></i> Edit Details
                                </button>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Issue a new QR-verified Director ID Card for <?php echo e($d['full_name']); ?>?');">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="issue_id">
                                    <input type="hidden" name="director_id" value="<?php echo $dirId; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                        <i class="fa-solid fa-id-card me-1"></i> Issue ID Card
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Collapsible Edit Panel -->
                    <div class="collapse mt-3 pt-3 border-top" id="<?php echo $editCollapseId; ?>">
                        <form method="POST" enctype="multipart/form-data">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="id" value="<?php echo $dirId; ?>">
                            <div class="row g-2 mb-2">
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold">Full Name *</label>
                                    <input type="text" name="full_name" class="form-control form-control-sm" value="<?php echo e($d['full_name']); ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold">Designation *</label>
                                    <input type="text" name="designation" class="form-control form-control-sm" value="<?php echo e($d['designation']); ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold">DIN Number</label>
                                    <input type="text" name="din_number" class="form-control form-control-sm" value="<?php echo e((string)$d['din_number']); ?>" placeholder="Optional 8-digit DIN">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold">Appointment Date</label>
                                    <input type="date" name="appointment_date" class="form-control form-control-sm" value="<?php echo e((string)$d['appointment_date']); ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold">Status</label>
                                    <select name="status" class="form-select form-select-sm">
                                        <option value="active" <?php echo $d['status']==='active'?'selected':''; ?>>Active</option>
                                        <option value="inactive" <?php echo $d['status']==='inactive'?'selected':''; ?>>Inactive</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold">Update Photo (JPG/PNG)</label>
                                    <input type="file" name="photo" class="form-control form-control-sm" accept="image/jpeg,image/png">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-bold">Profile Info / Bio</label>
                                    <textarea name="bio" rows="2" class="form-control form-control-sm"><?php echo e((string)$d['bio']); ?></textarea>
                                </div>
                            </div>
                            <div class="d-flex justify-content-end gap-2">
                                <button type="button" class="btn btn-sm btn-light" data-bs-toggle="collapse" data-bs-target="#<?php echo $editCollapseId; ?>">Cancel</button>
                                <button type="submit" class="btn btn-sm btn-success fw-bold px-3">Save Changes</button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 p-3 mb-3">
            <h2 class="h6 fw-bold mb-1"><i class="fa-solid fa-id-card text-success me-1"></i> Issue Director ID Card</h2>
            <p class="small text-muted mb-3">Generate a QR-verified official Director ID card.</p>
            <form method="POST" class="d-flex gap-2 mb-3">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="issue_id">
                <select name="director_id" class="form-select form-select-sm">
                    <?php foreach ($allDirectors as $d): ?>
                        <option value="<?php echo (int)$d['id']; ?>"><?php echo e($d['full_name']); ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-sm btn-success text-nowrap fw-semibold" type="submit">Issue ID</button>
            </form>

            <h3 class="small fw-bold text-uppercase text-muted mb-2">Recent Director ID Cards</h3>
            <?php if (empty($dirCards)): ?>
                <div class="text-center py-3 bg-light rounded-3 small text-muted">
                    No director ID cards issued yet.
                </div>
            <?php else: ?>
                <ul class="list-group list-group-flush small">
                    <?php foreach ($dirCards as $c): ?>
                        <li class="list-group-item px-0 py-2">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div>
                                    <div class="fw-bold text-dark"><?php echo e($c['card_number']); ?></div>
                                    <div class="text-muted"><?php echo e($c['full_name']); ?></div>
                                </div>
                                <span class="badge bg-<?php echo $c['status']==='active'?'success':'danger'; ?>"><?php echo e(ucfirst($c['status'])); ?></span>
                            </div>
                            <div class="d-flex gap-1 mt-2">
                                <a href="../verify/?t=<?php echo urlencode($c['qr_token']); ?>" target="_blank" class="btn btn-xs btn-outline-secondary py-0 px-2" style="font-size:0.75rem;">
                                    <i class="fa-solid fa-qrcode me-1"></i>Verify
                                </a>
                                <a href="print-id-card.php?id=<?php echo (int)$c['id']; ?>" target="_blank" class="btn btn-xs btn-outline-primary py-0 px-2" style="font-size:0.75rem;">
                                    <i class="fa-solid fa-print me-1"></i>Print
                                </a>
                                <a href="print-id-card.php?id=<?php echo (int)$c['id']; ?>&pdf=1" class="btn btn-xs btn-outline-success py-0 px-2" style="font-size:0.75rem;">
                                    <i class="fa-solid fa-file-pdf me-1"></i>PDF
                                </a>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <div class="card border-0 shadow-sm rounded-4 p-3 bg-success-subtle">
            <h3 class="h6 fw-bold text-success mb-1"><i class="fa-solid fa-shield-halved me-1"></i> Governance Note</h3>
            <p class="small text-dark mb-0">Director ID cards and Board Resolutions are linked directly to the public QR verification registry at <code>/verify/</code>. Revoking or updating records is logged in the audit trail.</p>
        </div>
    </div>
</div>

<!-- Add Director Modal -->
<div class="modal fade" id="addDirectorModal" tabindex="-1" aria-labelledby="addDirectorModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h5 fw-bold" id="addDirectorModalLabel">Add New Director</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="create">
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Full Name *</label>
                        <input type="text" name="full_name" class="form-control form-control-sm" required>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-bold">Designation</label>
                            <input type="text" name="designation" class="form-control form-control-sm" value="Director">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-bold">DIN Number</label>
                            <input type="text" name="din_number" class="form-control form-control-sm" placeholder="Optional">
                        </div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-bold">Appointment Date</label>
                            <input type="date" name="appointment_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-bold">Photo (JPG/PNG)</label>
                            <input type="file" name="photo" class="form-control form-control-sm" accept="image/jpeg,image/png">
                        </div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-bold">Bio / Profile Summary</label>
                        <textarea name="bio" rows="3" class="form-control form-control-sm" placeholder="Brief leadership profile..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-sm btn-success fw-bold rounded-pill px-4" type="submit">Add Director</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
