<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
$adminUser = require_permission('csr_projects');

$adminActive = 'projects';
$adminHeading = 'CSR Project Management';

$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'create' || $action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $title = clean_str($_POST['title'] ?? '', 180);
        $focus = clean_str($_POST['focus_area'] ?? 'Healthcare', 60);
        $location = clean_str($_POST['location'] ?? 'Haldwani, Uttarakhand', 150);
        $partner = clean_str($_POST['partner_company'] ?? '', 150);
        $budget = max(0, (float)($_POST['budget_amount'] ?? 0));
        $req = max(0, (float)($_POST['funding_requirement'] ?? 0));
        $received = max(0, (float)($_POST['funding_received'] ?? 0));
        $utilized = max(0, (float)($_POST['utilized_amount'] ?? 0));
        $duration = clean_str($_POST['duration_text'] ?? '', 80);
        $start = clean_str($_POST['start_date'] ?? '', 20) ?: null;
        $end = clean_str($_POST['end_date'] ?? '', 20) ?: null;
        $status = in_array($_POST['status'] ?? 'active', ['planned','active','completed','paused'], true) ? $_POST['status'] : 'active';
        $summary = clean_str($_POST['summary'] ?? '', 2000);
        $objectives = clean_str($_POST['objectives'] ?? '', 2000);
        $cover = clean_str($_POST['cover_image'] ?? 'images/Bhavika_office.jpg', 255);

        if (!empty($_FILES['cover_file']['name'])) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = (string)$finfo->file($_FILES['cover_file']['tmp_name']);
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (isset($allowed[$mime]) && $_FILES['cover_file']['size'] <= 5 * 1024 * 1024) {
                $fname = 'proj_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
                if (move_uploaded_file($_FILES['cover_file']['tmp_name'], BWF_ROOT . '/images/' . $fname)) {
                    $cover = 'images/' . $fname;
                }
            }
        }

        if ($title !== '' && $summary !== '') {
            if ($action === 'create') {
                $code = 'BWF-PRJ-' . strtoupper(bin2hex(random_bytes(2)));
                $slug = slugify($title) . '-' . random_int(10, 99);
                $pdo->prepare(
                    'INSERT INTO csr_projects (project_code, title, slug, focus_area, location, partner_company, budget_amount, funding_requirement, funding_received, utilized_amount, start_date, end_date, duration_text, status, summary, objectives, cover_image, created_by)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([$code, $title, $slug, $focus, $location, $partner ?: null, $budget, $req, $received, $utilized, $start, $end, $duration ?: null, $status, $summary, $objectives ?: null, $cover, (int)$adminUser['id']]);
                audit_log('project_created', 'csr_project', $code, ['title' => $title]);
                flash_set('success', 'CSR Project created: ' . $code);
            } elseif ($id > 0) {
                $pdo->prepare(
                    'UPDATE csr_projects SET title=?, focus_area=?, location=?, partner_company=?, budget_amount=?, funding_requirement=?, funding_received=?, utilized_amount=?, start_date=?, end_date=?, duration_text=?, status=?, summary=?, objectives=?, cover_image=? WHERE id=?'
                )->execute([$title, $focus, $location, $partner ?: null, $budget, $req, $received, $utilized, $start, $end, $duration ?: null, $status, $summary, $objectives ?: null, $cover, $id]);
                audit_log('project_updated', 'csr_project', $id, ['title' => $title, 'status' => $status]);
                flash_set('success', 'CSR Project updated.');
            }
        }
    } elseif ($action === 'upload_report') {
        $pid = (int)($_POST['project_id'] ?? 0);
        $rTitle = clean_str($_POST['report_title'] ?? '', 180);
        $rDate = clean_str($_POST['report_date'] ?? date('Y-m-d'), 20);
        if ($pid > 0 && $rTitle !== '' && !empty($_FILES['report_file']['name'])) {
            $up = upload_pdf_secure($_FILES['report_file'], 'documents', 10 * 1024 * 1024);
            if ($up['ok']) {
                $pdo->prepare(
                    'INSERT INTO csr_project_reports (project_id, title, report_date, file_path, original_filename, file_mime, file_size, uploaded_by)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([$pid, $rTitle, $rDate, $up['relative_path'], $up['original_filename'], $up['mime'], $up['size'], (int)$adminUser['id']]);
                audit_log('project_report_uploaded', 'csr_project', $pid, ['title' => $rTitle]);
                flash_set('success', 'Project report PDF uploaded.');
            } else {
                flash_set('danger', $up['error']);
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM csr_projects WHERE id = ?')->execute([$id]);
        audit_log('project_deleted', 'csr_project', $id);
        flash_set('success', 'Project deleted.');
    }
    header('Location: projects.php');
    exit;
}

$editProj = null;
if (isset($_GET['edit']) && ctype_digit((string)$_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM csr_projects WHERE id = ? LIMIT 1');
    $st->execute([(int)$_GET['edit']]);
    $editProj = $st->fetch() ?: null;
}

$catF = clean_str($_GET['cat'] ?? '', 60);
$where = $catF !== '' ? 'WHERE focus_area = ?' : '';
$stmt = $pdo->prepare("SELECT * FROM csr_projects $where ORDER BY id DESC");
$stmt->execute($catF !== '' ? [$catF] : []);
$projects = $stmt->fetchAll();

$reports = $pdo->query('SELECT r.*, p.title AS project_title FROM csr_project_reports r INNER JOIN csr_projects p ON p.id=r.project_id ORDER BY r.id DESC LIMIT 20')->fetchAll();

require_once __DIR__ . '/includes/layout_top.php';
?>

<?php
$kpiTotalProj = count($projects);
$kpiActiveProj = count(array_filter($projects, static fn(array $p): bool => ($p['status'] ?? '') === 'active'));
$kpiBudgetSum = array_sum(array_map(static fn(array $p): float => (float)($p['budget_amount'] ?? 0), $projects));
$kpiUtilSum = array_sum(array_map(static fn(array $p): float => (float)($p['utilized_amount'] ?? 0), $projects));
?>

<!-- KPI Row -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#14532D;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Total Projects</div><div class="fs-3 fw-bold text-dark lh-1"><?php echo $kpiTotalProj; ?></div></div>
                <span class="erp-kpi-icon bg-success-subtle text-success"><i class="fa-solid fa-diagram-project"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#198754;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Active Projects</div><div class="fs-3 fw-bold text-success lh-1"><?php echo $kpiActiveProj; ?></div></div>
                <span class="erp-kpi-icon bg-success-subtle text-success"><i class="fa-solid fa-circle-check"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0d6efd;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Total Budget</div><div class="fs-4 fw-bold text-dark lh-1">&#8377;<?php echo number_format($kpiBudgetSum, 0); ?></div></div>
                <span class="erp-kpi-icon bg-primary-subtle text-primary"><i class="fa-solid fa-indian-rupee-sign"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0dcaf0;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Funds Utilized</div><div class="fs-4 fw-bold text-success lh-1">&#8377;<?php echo number_format($kpiUtilSum, 0); ?></div></div>
                <span class="erp-kpi-icon bg-info-subtle text-info"><i class="fa-solid fa-chart-pie"></i></span>
            </div>
        </div>
    </div>
</div>

<?php if ($editProj): ?>
    <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4 border-start border-4 border-success">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h6 fw-bold mb-0"><i class="fa-solid fa-pen-to-square text-success me-2"></i>Edit Project: <?php echo e($editProj['project_code']); ?></h2>
            <a href="projects.php" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Cancel Edit</a>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?php echo (int)$editProj['id']; ?>">
            <input type="hidden" name="cover_image" value="<?php echo e($editProj['cover_image'] ?: 'images/Bhavika_office.jpg'); ?>">
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label small fw-bold">Project Name *</label><input type="text" name="title" class="form-control form-control-sm" value="<?php echo e($editProj['title']); ?>" required></div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Category *</label>
                    <select name="focus_area" class="form-select form-select-sm">
                        <?php foreach (['Healthcare','Education','Women Empowerment','Community Development'] as $fa): ?>
                            <option value="<?php echo e($fa); ?>" <?php echo (($editProj['focus_area'] ?? '')===$fa)?'selected':''; ?>><?php echo e($fa); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <?php foreach (['planned','active','completed','paused'] as $st): ?>
                            <option value="<?php echo $st; ?>" <?php echo (($editProj['status'] ?? 'active')===$st)?'selected':''; ?>><?php echo ucfirst($st); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3"><label class="form-label small fw-bold">Location</label><input type="text" name="location" class="form-control form-control-sm" value="<?php echo e($editProj['location'] ?? 'Haldwani, Uttarakhand'); ?>"></div>
                <div class="col-md-3"><label class="form-label small fw-bold">Duration</label><input type="text" name="duration_text" class="form-control form-control-sm" value="<?php echo e($editProj['duration_text'] ?? ''); ?>"></div>
                <div class="col-md-3"><label class="form-label small fw-bold">Start Date</label><input type="date" name="start_date" class="form-control form-control-sm" value="<?php echo e($editProj['start_date'] ?? ''); ?>"></div>
                <div class="col-md-3"><label class="form-label small fw-bold">End Date</label><input type="date" name="end_date" class="form-control form-control-sm" value="<?php echo e($editProj['end_date'] ?? ''); ?>"></div>
                <div class="col-md-3"><label class="form-label small fw-bold">Budget (&#8377;)</label><input type="number" step="0.01" name="budget_amount" class="form-control form-control-sm" value="<?php echo e((string)($editProj['budget_amount'] ?? '0')); ?>"></div>
                <div class="col-md-3"><label class="form-label small fw-bold">Funding Req. (&#8377;)</label><input type="number" step="0.01" name="funding_requirement" class="form-control form-control-sm" value="<?php echo e((string)($editProj['funding_requirement'] ?? '0')); ?>"></div>
                <div class="col-md-3"><label class="form-label small fw-bold">Received (&#8377;)</label><input type="number" step="0.01" name="funding_received" class="form-control form-control-sm" value="<?php echo e((string)($editProj['funding_received'] ?? '0')); ?>"></div>
                <div class="col-md-3"><label class="form-label small fw-bold">Utilized (&#8377;)</label><input type="number" step="0.01" name="utilized_amount" class="form-control form-control-sm" value="<?php echo e((string)($editProj['utilized_amount'] ?? '0')); ?>"></div>
                <div class="col-md-6"><label class="form-label small fw-bold">CSR Partner (Optional)</label><input type="text" name="partner_company" class="form-control form-control-sm" value="<?php echo e($editProj['partner_company'] ?? ''); ?>"></div>
                <div class="col-md-6"><label class="form-label small fw-bold">Project Image (JPG/PNG)</label><input type="file" name="cover_file" class="form-control form-control-sm" accept="image/*"></div>
                <div class="col-md-6"><label class="form-label small fw-bold">Objectives</label><textarea name="objectives" rows="2" class="form-control form-control-sm"><?php echo e($editProj['objectives'] ?? ''); ?></textarea></div>
                <div class="col-md-6"><label class="form-label small fw-bold">Description *</label><textarea name="summary" rows="2" class="form-control form-control-sm" required><?php echo e($editProj['summary'] ?? ''); ?></textarea></div>
            </div>
            <div class="d-flex justify-content-end gap-2 mt-3">
                <a href="projects.php" class="btn btn-sm btn-light rounded-pill px-3">Cancel</a>
                <button type="submit" class="btn btn-success btn-sm fw-bold rounded-pill px-4">Update Project</button>
            </div>
        </form>
    </div>
<?php endif; ?>

<!-- Full-Width CSR Projects Registry -->
<div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold mb-0">CSR Projects (<?php echo count($projects); ?>)</h2>
            <small class="text-muted">Manage CSR initiatives, budgets, fund utilization &amp; reports</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#uploadReportModal">
                <i class="fa-solid fa-file-arrow-up me-1"></i> Upload Report
            </button>
            <button type="button" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#addProjectModal">
                <i class="fa-solid fa-plus me-1"></i> Add CSR Project
            </button>
        </div>
    </div>

    <form method="GET" class="row g-2 mb-3 bg-light p-2 rounded-3">
        <div class="col-md-6">
            <select name="cat" class="form-select form-select-sm">
                <option value="">All Categories</option>
                <?php foreach (['Healthcare','Education','Women Empowerment','Community Development'] as $fa): ?>
                    <option value="<?php echo e($fa); ?>" <?php echo $catF===$fa?'selected':''; ?>><?php echo e($fa); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6 d-flex gap-2"><button class="btn btn-sm btn-success px-4 fw-semibold" type="submit">Filter</button><a href="projects.php" class="btn btn-sm btn-outline-secondary">Reset</a></div>
    </form>

    <?php if (empty($projects)): ?>
        <div class="text-center py-5">
            <div class="text-muted mb-2"><i class="fa-solid fa-diagram-project fa-2x"></i></div>
            <h3 class="h6 fw-bold mb-1">No CSR Projects Found</h3>
            <p class="small text-muted mb-3">Create a CSR project to start tracking budgets and impact.</p>
            <button type="button" class="btn btn-sm btn-success rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#addProjectModal">
                <i class="fa-solid fa-plus me-1"></i> Add CSR Project
            </button>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-uppercase text-muted"><tr><th>Code &amp; Project</th><th>Budget / Received / Utilized</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($projects as $p): ?>
                        <tr>
                            <td class="small">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="rounded-2 p-2 bg-success-subtle text-success flex-shrink-0"><i class="fa-solid fa-diagram-project"></i></span>
                                    <div>
                                        <div class="fw-bold text-dark"><?php echo e($p['project_code']); ?> — <?php echo e($p['title']); ?></div>
                                        <span class="text-muted"><?php echo e($p['focus_area']); ?> &bull; <?php echo e($p['location']); ?></span>
                                    </div>
                                </div>
                            </td>
                            <td class="small">
                                <div class="fw-semibold">Bud: &#8377;<?php echo number_format((float)$p['budget_amount'], 0); ?></div>
                                <span class="text-muted">Rec: &#8377;<?php echo number_format((float)$p['funding_received'], 0); ?> &bull; Utl: &#8377;<?php echo number_format((float)$p['utilized_amount'], 0); ?></span>
                            </td>
                            <td><span class="badge bg-<?php echo $p['status']==='active'?'success':'secondary'; ?>"><?php echo e(ucfirst($p['status'])); ?></span></td>
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex gap-1">
                                    <a href="projects.php?edit=<?php echo (int)$p['id']; ?>" class="btn btn-sm btn-outline-primary py-0 px-2">Edit</a>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Delete this project?');">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo (int)$p['id']; ?>">
                                        <button class="btn btn-sm btn-outline-danger py-0 px-2" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Uploaded Project Reports -->
<div class="card border-0 shadow-sm rounded-4 p-3 p-md-4">
    <h2 class="h6 fw-bold mb-3"><i class="fa-solid fa-file-pdf text-danger me-2"></i>Uploaded Project Reports</h2>
    <?php if (empty($reports)): ?>
        <p class="small text-muted mb-0">No project reports uploaded yet.</p>
    <?php else: ?>
        <ul class="list-group list-group-flush small">
            <?php foreach ($reports as $rep): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                    <div><strong><?php echo e($rep['title']); ?></strong> (<?php echo e($rep['project_title']); ?>)<br><span class="text-muted"><?php echo e($rep['report_date']); ?></span></div>
                    <span class="badge bg-light text-dark border"><?php echo e($rep['original_filename']); ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>

<!-- Add CSR Project Modal -->
<div class="modal fade" id="addProjectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold"><i class="fa-solid fa-diagram-project text-success me-2"></i>Add CSR Project</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="create">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label small fw-bold">Project Name *</label><input type="text" name="title" class="form-control form-control-sm" required></div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Category *</label>
                            <select name="focus_area" class="form-select form-select-sm">
                                <?php foreach (['Healthcare','Education','Women Empowerment','Community Development'] as $fa): ?>
                                    <option value="<?php echo e($fa); ?>"><?php echo e($fa); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Status</label>
                            <select name="status" class="form-select form-select-sm">
                                <?php foreach (['planned','active','completed','paused'] as $st): ?>
                                    <option value="<?php echo $st; ?>" <?php echo $st==='active'?'selected':''; ?>><?php echo ucfirst($st); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3"><label class="form-label small fw-bold">Location</label><input type="text" name="location" class="form-control form-control-sm" value="Haldwani, Uttarakhand"></div>
                        <div class="col-md-3"><label class="form-label small fw-bold">Duration</label><input type="text" name="duration_text" class="form-control form-control-sm" placeholder="e.g. 12 Months"></div>
                        <div class="col-md-3"><label class="form-label small fw-bold">Start Date</label><input type="date" name="start_date" class="form-control form-control-sm"></div>
                        <div class="col-md-3"><label class="form-label small fw-bold">End Date</label><input type="date" name="end_date" class="form-control form-control-sm"></div>
                        <div class="col-md-3"><label class="form-label small fw-bold">Budget (&#8377;)</label><input type="number" step="0.01" name="budget_amount" class="form-control form-control-sm" value="0"></div>
                        <div class="col-md-3"><label class="form-label small fw-bold">Funding Req. (&#8377;)</label><input type="number" step="0.01" name="funding_requirement" class="form-control form-control-sm" value="0"></div>
                        <div class="col-md-3"><label class="form-label small fw-bold">Received (&#8377;)</label><input type="number" step="0.01" name="funding_received" class="form-control form-control-sm" value="0"></div>
                        <div class="col-md-3"><label class="form-label small fw-bold">Utilized (&#8377;)</label><input type="number" step="0.01" name="utilized_amount" class="form-control form-control-sm" value="0"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">CSR Partner (Optional)</label><input type="text" name="partner_company" class="form-control form-control-sm"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">Project Image (JPG/PNG)</label><input type="file" name="cover_file" class="form-control form-control-sm" accept="image/*"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">Objectives</label><textarea name="objectives" rows="2" class="form-control form-control-sm"></textarea></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">Description *</label><textarea name="summary" rows="2" class="form-control form-control-sm" required></textarea></div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-sm fw-bold rounded-pill px-4">Create Project</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Upload Project Report Modal -->
<div class="modal fade" id="uploadReportModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold"><i class="fa-solid fa-file-arrow-up text-success me-2"></i>Upload Project Report (PDF)</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="upload_report">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Project *</label>
                        <select name="project_id" class="form-select form-select-sm" required>
                            <?php foreach ($projects as $p): ?>
                                <option value="<?php echo (int)$p['id']; ?>"><?php echo e($p['project_code'] . ' — ' . $p['title']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-7"><label class="form-label small fw-bold">Report Title *</label><input type="text" name="report_title" class="form-control form-control-sm" required></div>
                        <div class="col-5"><label class="form-label small fw-bold">Report Date</label><input type="date" name="report_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>"></div>
                    </div>
                    <div class="mb-1">
                        <label class="form-label small fw-bold">PDF File *</label>
                        <input type="file" name="report_file" class="form-control form-control-sm" accept=".pdf,application/pdf" required>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-sm btn-dark fw-bold rounded-pill px-4" type="submit">Upload Report</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
