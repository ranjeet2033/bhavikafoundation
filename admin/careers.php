<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
$adminUser = require_permission('career_applications');

$pdo = db();

$search = clean_str($_GET['q'] ?? '', 120);
$jobF = isset($_GET['job']) && ctype_digit((string)$_GET['job']) ? (int)$_GET['job'] : 0;
$statusF = in_array($_GET['status'] ?? '', ['received', 'shortlisted', 'rejected', 'hired'], true) ? $_GET['status'] : '';

$where = ['1=1'];
$params = [];
if ($search !== '') {
    $where[] = '(a.full_name LIKE ? OR a.email LIKE ? OR a.phone LIKE ? OR a.qualification LIKE ?)';
    $like = "%$search%";
    array_push($params, $like, $like, $like, $like);
}
if ($jobF > 0) {
    $where[] = 'a.job_id = ?';
    $params[] = $jobF;
}
if ($statusF !== '') {
    $where[] = 'a.status = ?';
    $params[] = $statusF;
}
$whereSql = implode(' AND ', $where);

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $exp = $pdo->prepare(
        "SELECT a.id, a.full_name, a.email, a.phone, COALESCE(j.title, 'General Application') AS job_title, a.qualification, a.experience_years, a.status, a.created_at
         FROM job_applications a LEFT JOIN job_openings j ON j.id = a.job_id
         WHERE $whereSql ORDER BY a.id DESC"
    );
    $exp->execute($params);
    audit_log('career_applications_exported', 'job_application');
    admin_export_csv(
        'career_applications_' . date('Ymd') . '.csv',
        ['ID', 'Applicant Name', 'Email', 'Phone', 'Position', 'Qualification', 'Experience', 'Status', 'Applied On'],
        array_map('array_values', $exp->fetchAll())
    );
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'create_job') {
        $title = clean_str($_POST['title'] ?? '', 160);
        $dept = clean_str($_POST['department'] ?? '', 100);
        $loc = clean_str($_POST['location'] ?? 'Haldwani, Uttarakhand', 120);
        $type = clean_str($_POST['employment_type'] ?? 'Full-Time', 30);
        $desc = clean_str($_POST['description'] ?? '', 1500);
        $req = clean_str($_POST['requirements'] ?? '', 1500);
        if ($title !== '' && $desc !== '') {
            $pdo->prepare('INSERT INTO job_openings (title, department, location, employment_type, description, requirements, status) VALUES (?, ?, ?, ?, ?, ?, "open")')
                ->execute([$title, $dept, $loc, $type, $desc, $req]);
            audit_log('job_opening_created', 'job_opening', $pdo->lastInsertId(), ['title' => $title]);
            flash_set('success', 'Job opening published.');
        }
    } elseif ($action === 'toggle_job') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE job_openings SET status = IF(status="open","closed","open") WHERE id = ?')->execute([$id]);
        audit_log('job_opening_toggled', 'job_opening', $id);
        flash_set('success', 'Job opening status updated.');
    } elseif ($action === 'delete_job') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM job_openings WHERE id = ?')->execute([$id]);
        audit_log('job_opening_deleted', 'job_opening', $id);
        flash_set('success', 'Job opening deleted.');
    } elseif ($action === 'app_status') {
        $id = (int)($_POST['id'] ?? 0);
        $st = in_array($_POST['status'] ?? '', ['received', 'shortlisted', 'rejected', 'hired'], true) ? $_POST['status'] : 'received';
        $pdo->prepare('UPDATE job_applications SET status = ? WHERE id = ?')->execute([$st, $id]);
        audit_log('job_application_status', 'job_application', $id, ['status' => $st]);
        flash_set('success', 'Application status updated.');
    }
    header('Location: careers.php');
    exit;
}

$page = isset($_GET['page']) && ctype_digit((string)$_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 10;

$cnt = $pdo->prepare("SELECT COUNT(*) FROM job_applications a WHERE $whereSql");
$cnt->execute($params);
$totalApps = (int)$cnt->fetchColumn();
$totalPages = max(1, (int)ceil($totalApps / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$jobs = $pdo->query('SELECT j.*, (SELECT COUNT(*) FROM job_applications a WHERE a.job_id=j.id) AS app_count FROM job_openings j ORDER BY j.id DESC')->fetchAll();
$appsStmt = $pdo->prepare("SELECT a.*, j.title AS job_title FROM job_applications a LEFT JOIN job_openings j ON j.id = a.job_id WHERE $whereSql ORDER BY a.id DESC LIMIT $perPage OFFSET $offset");
$appsStmt->execute($params);
$apps = $appsStmt->fetchAll();

// KPI Stats
$kpiTotalApps = (int)$pdo->query('SELECT COUNT(*) FROM job_applications')->fetchColumn();
$kpiNew = (int)$pdo->query("SELECT COUNT(*) FROM job_applications WHERE status='received'")->fetchColumn();
$kpiShortlisted = (int)$pdo->query("SELECT COUNT(*) FROM job_applications WHERE status='shortlisted'")->fetchColumn();
$kpiOpenJobs = (int)$pdo->query("SELECT COUNT(*) FROM job_openings WHERE status='open'")->fetchColumn();

$filterQuery = array_filter(['q' => $search ?: null, 'job' => $jobF ?: null, 'status' => $statusF ?: null]);

$adminActive = 'careers';
$adminHeading = 'Careers & Job Applications';
require_once __DIR__ . '/includes/layout_top.php';
?>

<!-- KPI Row -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0d6efd;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Total Applications</div><div class="fs-3 fw-bold text-dark lh-1"><?php echo $kpiTotalApps; ?></div></div>
                <span class="erp-kpi-icon bg-primary-subtle text-primary"><i class="fa-solid fa-briefcase"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0dcaf0;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">New / Received</div><div class="fs-3 fw-bold text-info lh-1"><?php echo $kpiNew; ?></div></div>
                <span class="erp-kpi-icon bg-info-subtle text-info"><i class="fa-solid fa-inbox"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#f59e0b;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Shortlisted</div><div class="fs-3 fw-bold text-warning lh-1"><?php echo $kpiShortlisted; ?></div></div>
                <span class="erp-kpi-icon bg-warning-subtle text-warning"><i class="fa-solid fa-star"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#198754;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Open Positions</div><div class="fs-3 fw-bold text-success lh-1"><?php echo $kpiOpenJobs; ?></div></div>
                <span class="erp-kpi-icon bg-success-subtle text-success"><i class="fa-solid fa-door-open"></i></span>
            </div>
        </div>
    </div>
</div>

<!-- Full-Width Job Applications -->
<div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold mb-0">Job Applications (<?php echo $totalApps; ?>)</h2>
            <small class="text-muted">Review candidate resumes, qualifications &amp; hiring pipeline</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="../career.php" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-3"><i class="fa-solid fa-globe me-1"></i> Public Careers</a>
            <a href="careers.php?<?php echo e(http_build_query(array_merge($filterQuery, ['export' => 'csv']))); ?>" class="btn btn-sm btn-outline-success rounded-pill px-3"><i class="fa-solid fa-file-excel me-1"></i> Export CSV</a>
            <button type="button" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#postJobModal">
                <i class="fa-solid fa-plus me-1"></i> Post Job Opening
            </button>
        </div>
    </div>

            <form method="GET" class="row g-2 mb-3 bg-light p-2 rounded-3">
                <div class="col-md-4"><input type="text" name="q" class="form-control form-control-sm" placeholder="Search name, email, qualification..." value="<?php echo e($search); ?>"></div>
                <div class="col-md-3">
                    <select name="job" class="form-select form-select-sm">
                        <option value="0">All Positions</option>
                        <?php foreach ($jobs as $j): ?>
                            <option value="<?php echo (int)$j['id']; ?>" <?php echo $jobF===(int)$j['id']?'selected':''; ?>><?php echo e($j['title']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Status</option>
                        <?php foreach (['received' => 'Received', 'shortlisted' => 'Shortlisted', 'hired' => 'Hired', 'rejected' => 'Rejected'] as $st => $sl): ?>
                            <option value="<?php echo $st; ?>" <?php echo $statusF===$st?'selected':''; ?>><?php echo $sl; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-1">
                    <button class="btn btn-sm btn-success w-100 fw-semibold" type="submit">Filter</button>
                    <?php if ($search !== '' || $jobF > 0 || $statusF !== ''): ?>
                        <a href="careers.php" class="btn btn-sm btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </div>
            </form>

            <?php if (empty($apps)): ?>
                <div class="text-center py-5">
                    <div class="text-muted mb-2"><i class="fa-solid fa-briefcase fa-2x"></i></div>
                    <h3 class="h6 fw-bold mb-1">No Applications Found</h3>
                    <p class="small text-muted mb-0">Candidate applications submitted on the public Careers page will appear here.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-uppercase text-muted">
                            <tr><th>Applicant</th><th>Role &amp; Qualification</th><th>Resume / Note</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($apps as $a): ?>
                                <?php
                                $stBadge = match ($a['status']) {
                                    'shortlisted' => 'bg-warning text-dark',
                                    'hired' => 'bg-success',
                                    'rejected' => 'bg-danger',
                                    default => 'bg-info text-dark',
                                };
                                ?>
                                <tr>
                                    <td class="small">
                                        <div class="fw-bold text-dark"><?php echo e($a['full_name']); ?></div>
                                        <div class="text-muted"><?php echo e($a['email']); ?> &middot; <?php echo e($a['phone']); ?></div>
                                        <span class="badge <?php echo $stBadge; ?> mt-1"><?php echo e(ucfirst($a['status'])); ?></span>
                                    </td>
                                    <td class="small">
                                        <div class="fw-semibold text-dark"><?php echo e($a['job_title'] ?: 'General Application'); ?></div>
                                        <div class="text-muted"><?php echo e($a['qualification']); ?><?php echo $a['experience_years'] ? ' &middot; ' . e($a['experience_years']) : ''; ?></div>
                                    </td>
                                    <td class="small text-nowrap">
                                        <div class="d-flex flex-wrap gap-1">
                                            <?php if ($a['resume_path']): ?>
                                                <a href="download-resume.php?id=<?php echo (int)$a['id']; ?>" class="btn btn-sm btn-outline-primary py-0 px-2"><i class="fa-solid fa-download me-1"></i>CV</a>
                                            <?php else: ?>
                                                <span class="text-muted">No CV</span>
                                            <?php endif; ?>
                                            <?php if (!empty($a['cover_note'])): ?>
                                                <button type="button"
                                                        class="btn btn-sm btn-outline-secondary py-0 px-2 btn-view-note"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#coverNoteModal"
                                                        data-name="<?php echo e($a['full_name']); ?>"
                                                        data-note="<?php echo e($a['cover_note']); ?>">
                                                    Note
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <form method="POST" class="d-flex gap-1">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="app_status">
                                            <input type="hidden" name="id" value="<?php echo (int)$a['id']; ?>">
                                            <select name="status" class="form-select form-select-sm" style="width:115px;">
                                                <?php foreach (['received' => 'Received', 'shortlisted' => 'Shortlisted', 'hired' => 'Hired', 'rejected' => 'Rejected'] as $st => $sl): ?>
                                                    <option value="<?php echo e($st); ?>" <?php echo $a['status']===$st?'selected':''; ?>><?php echo e($sl); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button class="btn btn-sm btn-outline-success py-0 px-2" type="submit">Save</button>
                                        </form>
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
                                <a class="page-link" href="careers.php?<?php echo e(http_build_query(array_merge($filterQuery, ['page' => $p]))); ?>"><?php echo $p; ?></a>
                            </li>
                        <?php endfor; ?>
                    </ul></nav>
                <?php endif; ?>
            <?php endif; ?>
</div>

<!-- Full-Width Job Postings -->
<div class="card border-0 shadow-sm rounded-4 p-3 p-md-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-bold mb-0"><i class="fa-solid fa-briefcase text-success me-2"></i>Active &amp; Past Job Postings (<?php echo count($jobs); ?>)</h2>
        <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#postJobModal">
            <i class="fa-solid fa-plus me-1"></i> New Opening
        </button>
    </div>
    <?php if (empty($jobs)): ?>
        <p class="small text-muted mb-0">No job openings posted yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light small text-uppercase text-muted"><tr><th>Title</th><th>Department &amp; Location</th><th>Applicants</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($jobs as $j): ?>
                        <tr>
                            <td class="small fw-bold text-dark"><?php echo e($j['title']); ?></td>
                            <td class="small text-muted"><?php echo e($j['department']); ?> &middot; <?php echo e($j['location']); ?> (<?php echo e($j['employment_type']); ?>)</td>
                            <td class="small fw-semibold"><?php echo (int)$j['app_count']; ?> applicant(s)</td>
                            <td><span class="badge bg-<?php echo $j['status']==='open'?'success':'secondary'; ?>"><?php echo e(ucfirst($j['status'])); ?></span></td>
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex gap-1">
                                    <form method="POST" class="d-inline">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="action" value="toggle_job">
                                        <input type="hidden" name="id" value="<?php echo (int)$j['id']; ?>">
                                        <button class="btn btn-sm btn-outline-secondary py-0 px-2" type="submit"><?php echo $j['status']==='open'?'Close':'Reopen'; ?></button>
                                    </form>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Delete this job posting?');">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="action" value="delete_job">
                                        <input type="hidden" name="id" value="<?php echo (int)$j['id']; ?>">
                                        <button class="btn btn-sm btn-outline-danger py-0 px-2" type="submit"><i class="fa-solid fa-trash"></i></button>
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

<!-- Post New Job Opening Modal -->
<div class="modal fade" id="postJobModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold"><i class="fa-solid fa-plus-circle text-success me-2"></i>Post New Job Opening</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="create_job">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label small fw-bold">Job Title *</label><input type="text" name="title" class="form-control form-control-sm" required></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">Department *</label><input type="text" name="department" class="form-control form-control-sm" required></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">Location</label><input type="text" name="location" class="form-control form-control-sm" value="Haldwani, Uttarakhand"></div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Type</label>
                            <select name="employment_type" class="form-select form-select-sm">
                                <option value="Full-Time">Full-Time</option>
                                <option value="Part-Time">Part-Time</option>
                                <option value="Contract">Contract</option>
                                <option value="Internship">Internship</option>
                            </select>
                        </div>
                        <div class="col-md-6"><label class="form-label small fw-bold">Description *</label><textarea name="description" rows="3" class="form-control form-control-sm" required></textarea></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">Requirements</label><textarea name="requirements" rows="3" class="form-control form-control-sm"></textarea></div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-success btn-sm fw-bold rounded-pill px-4" type="submit">Post Opening</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Cover Note Modal -->
<div class="modal fade" id="coverNoteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold">Applicant Cover Note: <span id="cnName" class="text-success"></span></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body small text-secondary" id="cnBody" style="white-space:pre-line;"></div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.btn-view-note').forEach(function (btn) {
    btn.addEventListener('click', function () {
        document.getElementById('cnName').textContent = btn.getAttribute('data-name');
        document.getElementById('cnBody').textContent = btn.getAttribute('data-note');
    });
});
</script>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
