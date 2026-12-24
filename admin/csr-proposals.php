<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
$adminUser = require_permission('csr_proposals');

$pdo = db();

$search = clean_str($_GET['q'] ?? '', 100);
$visF = in_array($_GET['vis'] ?? '', ['public', 'private'], true) ? $_GET['vis'] : '';
$projF = isset($_GET['proj']) && ctype_digit((string)$_GET['proj']) ? (int)$_GET['proj'] : 0;

$where = ['1=1'];
$params = [];
if ($search !== '') {
    $where[] = '(cp.proposal_code LIKE ? OR cp.title LIKE ? OR p.title LIKE ?)';
    $like = "%$search%";
    array_push($params, $like, $like, $like);
}
if ($visF === 'public') {
    $where[] = 'cp.is_public = 1';
} elseif ($visF === 'private') {
    $where[] = 'cp.is_public = 0';
}
if ($projF > 0) {
    $where[] = 'cp.project_id = ?';
    $params[] = $projF;
}
$whereSql = implode(' AND ', $where);

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $exp = $pdo->prepare(
        "SELECT cp.proposal_code, cp.title, COALESCE(p.title, 'General CSR') AS project_title, cp.version_label, cp.funding_requirement, cp.is_public, cp.status, cp.created_at
         FROM csr_proposals cp LEFT JOIN csr_projects p ON p.id=cp.project_id
         WHERE $whereSql ORDER BY cp.id DESC"
    );
    $exp->execute($params);
    audit_log('csr_proposals_exported', 'csr_proposal');
    admin_export_csv(
        'csr_proposals_' . date('Ymd') . '.csv',
        ['Code', 'Title', 'Project', 'Version', 'Funding Req (INR)', 'Public', 'Status', 'Created'],
        array_map('array_values', $exp->fetchAll())
    );
}

$adminActive = 'csr_proposals';
$adminHeading = 'CSR Proposal Management';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $projId = (int)($_POST['project_id'] ?? 0) ?: null;
        $title = clean_str($_POST['title'] ?? '', 180);
        $ver = clean_str($_POST['version_label'] ?? 'v1.0', 20) ?: 'v1.0';
        $req = max(0, (float)($_POST['funding_requirement'] ?? 0));
        $budget = clean_str($_POST['budget_details'] ?? '', 2000);
        $tmpl = clean_str($_POST['template_content'] ?? '', 5000);
        $isPub = isset($_POST['is_public']) ? 1 : 0;

        $fileData = ['relative_path' => null, 'original_filename' => null, 'mime' => null, 'size' => 0];
        if (!empty($_FILES['proposal_pdf']['name'])) {
            $up = upload_pdf_secure($_FILES['proposal_pdf'], 'documents', 10 * 1024 * 1024);
            if (!$up['ok']) {
                flash_set('danger', $up['error']);
                header('Location: csr-proposals.php');
                exit;
            }
            $fileData = $up;
        }

        if ($title !== '') {
            $code = 'BWF-PROP-' . strtoupper(bin2hex(random_bytes(2)));
            $pdo->beginTransaction();
            $pdo->prepare(
                'INSERT INTO csr_proposals (proposal_code, project_id, title, version_label, budget_details, funding_requirement, template_content, file_path, original_filename, file_mime, file_size, is_public, status, uploaded_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "active", ?)'
            )->execute([$code, $projId, $title, $ver, $budget ?: null, $req, $tmpl ?: null, $fileData['relative_path'], $fileData['original_filename'], $fileData['mime'], $fileData['size'], $isPub, (int)$adminUser['id']]);
            $pid = (int)$pdo->lastInsertId();
            $pdo->prepare(
                'INSERT INTO csr_proposal_versions (proposal_id, version_label, file_path, original_filename, notes, created_by)
                 VALUES (?, ?, ?, ?, "Initial proposal created", ?)'
            )->execute([$pid, $ver, $fileData['relative_path'], $fileData['original_filename'], (int)$adminUser['id']]);
            $pdo->commit();
            audit_log('csr_proposal_created', 'csr_proposal', $code, ['title' => $title]);
            flash_set('success', 'CSR Proposal created: ' . $code);
        }
    } elseif ($action === 'update') {
        $pid = (int)($_POST['id'] ?? 0);
        $projId = (int)($_POST['project_id'] ?? 0) ?: null;
        $title = clean_str($_POST['title'] ?? '', 180);
        $req = max(0, (float)($_POST['funding_requirement'] ?? 0));
        $budget = clean_str($_POST['budget_details'] ?? '', 2000);
        $tmpl = clean_str($_POST['template_content'] ?? '', 5000);
        $status = ($_POST['status'] ?? 'active') === 'archived' ? 'archived' : 'active';
        if ($pid > 0 && $title !== '') {
            $pdo->prepare('UPDATE csr_proposals SET project_id=?, title=?, funding_requirement=?, budget_details=?, template_content=?, status=? WHERE id=?')
                ->execute([$projId, $title, $req, $budget ?: null, $tmpl ?: null, $status, $pid]);
            audit_log('csr_proposal_updated', 'csr_proposal', $pid, ['title' => $title, 'status' => $status]);
            flash_set('success', 'CSR Proposal updated.');
        }
    } elseif ($action === 'new_version') {
        $pid = (int)($_POST['proposal_id'] ?? 0);
        $ver = clean_str($_POST['version_label'] ?? 'v1.1', 20) ?: 'v1.1';
        $notes = clean_str($_POST['notes'] ?? 'Updated proposal PDF', 255);
        if ($pid > 0 && !empty($_FILES['proposal_pdf']['name'])) {
            $up = upload_pdf_secure($_FILES['proposal_pdf'], 'documents', 10 * 1024 * 1024);
            if ($up['ok']) {
                $pdo->beginTransaction();
                $pdo->prepare('UPDATE csr_proposals SET version_label=?, file_path=?, original_filename=?, file_mime=?, file_size=? WHERE id=?')
                    ->execute([$ver, $up['relative_path'], $up['original_filename'], $up['mime'], $up['size'], $pid]);
                $pdo->prepare('INSERT INTO csr_proposal_versions (proposal_id, version_label, file_path, original_filename, notes, created_by) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([$pid, $ver, $up['relative_path'], $up['original_filename'], $notes, (int)$adminUser['id']]);
                $pdo->commit();
                audit_log('csr_proposal_versioned', 'csr_proposal', $pid, ['version' => $ver]);
                flash_set('success', 'New proposal version uploaded (' . $ver . ').');
            } else {
                flash_set('danger', $up['error']);
            }
        }
    } elseif ($action === 'toggle_public') {
        $pid = (int)($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE csr_proposals SET is_public = IF(is_public=1,0,1) WHERE id = ?')->execute([$pid]);
        audit_log('csr_proposal_visibility_toggled', 'csr_proposal', $pid);
        flash_set('success', 'Public download setting updated.');
    } elseif ($action === 'delete') {
        $pid = (int)($_POST['id'] ?? 0);
        $st = $pdo->prepare('SELECT proposal_code, file_path FROM csr_proposals WHERE id = ? LIMIT 1');
        $st->execute([$pid]);
        if ($row = $st->fetch()) {
            $vFiles = $pdo->prepare('SELECT file_path FROM csr_proposal_versions WHERE proposal_id = ?');
            $vFiles->execute([$pid]);
            foreach ($vFiles->fetchAll() as $vf) {
                if (!empty($vf['file_path'])) {
                    @unlink(BWF_ROOT . '/' . ltrim((string)$vf['file_path'], '/\\'));
                }
            }
            if (!empty($row['file_path'])) {
                @unlink(BWF_ROOT . '/' . ltrim((string)$row['file_path'], '/\\'));
            }
            $pdo->prepare('DELETE FROM csr_proposals WHERE id = ?')->execute([$pid]);
            audit_log('csr_proposal_deleted', 'csr_proposal', $row['proposal_code']);
            flash_set('success', 'CSR Proposal deleted.');
        }
    }
    header('Location: csr-proposals.php');
    exit;
}

$page = isset($_GET['page']) && ctype_digit((string)$_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 10;

$cnt = $pdo->prepare("SELECT COUNT(*) FROM csr_proposals cp LEFT JOIN csr_projects p ON p.id=cp.project_id WHERE $whereSql");
$cnt->execute($params);
$totalRows = (int)$cnt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$listStmt = $pdo->prepare("SELECT cp.*, p.title AS project_title FROM csr_proposals cp LEFT JOIN csr_projects p ON p.id=cp.project_id WHERE $whereSql ORDER BY cp.id DESC LIMIT $perPage OFFSET $offset");
$listStmt->execute($params);
$proposals = $listStmt->fetchAll();

$allPropsForSelect = $pdo->query('SELECT id, proposal_code, title FROM csr_proposals ORDER BY id DESC')->fetchAll();
$projects = $pdo->query('SELECT id, project_code, title FROM csr_projects ORDER BY id DESC')->fetchAll();
$versions = $pdo->query('SELECT v.*, cp.proposal_code, cp.title FROM csr_proposal_versions v INNER JOIN csr_proposals cp ON cp.id=v.proposal_id ORDER BY v.id DESC LIMIT 20')->fetchAll();

// KPI Stats
$kpiTotal = (int)$pdo->query('SELECT COUNT(*) FROM csr_proposals')->fetchColumn();
$kpiPublic = (int)$pdo->query('SELECT COUNT(*) FROM csr_proposals WHERE is_public = 1 AND status = "active"')->fetchColumn();
$kpiPrivate = (int)$pdo->query('SELECT COUNT(*) FROM csr_proposals WHERE is_public = 0')->fetchColumn();
$kpiFunding = (float)$pdo->query('SELECT COALESCE(SUM(funding_requirement), 0) FROM csr_proposals WHERE status = "active"')->fetchColumn();

$exportQuery = http_build_query(array_filter(['export' => 'csv', 'q' => $search, 'vis' => $visF, 'proj' => $projF ?: null]));

require_once __DIR__ . '/includes/layout_top.php';
?>

<!-- KPI Row -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0d6efd;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Total Proposals</div><div class="fs-3 fw-bold text-dark lh-1"><?php echo $kpiTotal; ?></div></div>
                <span class="erp-kpi-icon bg-primary-subtle text-primary"><i class="fa-solid fa-file-lines"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#198754;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Public Downloads</div><div class="fs-3 fw-bold text-success lh-1"><?php echo $kpiPublic; ?></div></div>
                <span class="erp-kpi-icon bg-success-subtle text-success"><i class="fa-solid fa-globe"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#f59e0b;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Private / Internal</div><div class="fs-3 fw-bold text-dark lh-1"><?php echo $kpiPrivate; ?></div></div>
                <span class="erp-kpi-icon bg-warning-subtle text-warning"><i class="fa-solid fa-lock"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0dcaf0;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Active Funding Req.</div><div class="fs-4 fw-bold text-success lh-1">INR <?php echo number_format($kpiFunding, 0); ?></div></div>
                <span class="erp-kpi-icon bg-info-subtle text-info"><i class="fa-solid fa-indian-rupee-sign"></i></span>
            </div>
        </div>
    </div>
</div>

<!-- Full-Width CSR Proposals Registry -->
<div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold mb-0">CSR Proposals (<?php echo $totalRows; ?>)</h2>
            <small class="text-muted">Manage project-wise proposals, budgets &amp; public downloads</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="csr-proposals.php?<?php echo e($exportQuery); ?>" class="btn btn-sm btn-outline-success rounded-pill px-3"><i class="fa-solid fa-file-excel me-1"></i> Export CSV</a>
            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#newVersionModal">
                <i class="fa-solid fa-code-branch me-1"></i> Upload Version
            </button>
            <button type="button" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#createPropModal">
                <i class="fa-solid fa-plus me-1"></i> Create Proposal
            </button>
        </div>
    </div>

            <form method="GET" class="row g-2 mb-3 bg-light p-2 rounded-3">
                <div class="col-md-4">
                    <input type="text" name="q" class="form-control form-control-sm" placeholder="Search code, title..." value="<?php echo e($search); ?>">
                </div>
                <div class="col-md-3">
                    <select name="proj" class="form-select form-select-sm">
                        <option value="0">All Projects</option>
                        <?php foreach ($projects as $p): ?>
                            <option value="<?php echo (int)$p['id']; ?>" <?php echo $projF === (int)$p['id'] ? 'selected' : ''; ?>><?php echo e($p['title']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="vis" class="form-select form-select-sm">
                        <option value="">All Access</option>
                        <option value="public" <?php echo $visF === 'public' ? 'selected' : ''; ?>>Public</option>
                        <option value="private" <?php echo $visF === 'private' ? 'selected' : ''; ?>>Private</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-1">
                    <button class="btn btn-sm btn-success w-100 fw-semibold" type="submit">Filter</button>
                    <?php if ($search !== '' || $visF !== '' || $projF > 0): ?>
                        <a href="csr-proposals.php" class="btn btn-sm btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </div>
            </form>

            <?php if (empty($proposals)): ?>
                <div class="text-center py-4 text-muted small">
                    <i class="fa-solid fa-file-lines fa-2x mb-2 d-block"></i>
                    No CSR proposals found.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-uppercase text-muted">
                            <tr><th>Code &amp; Title</th><th>Version &amp; Req.</th><th>Access</th><th class="text-end">Actions</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($proposals as $pr): ?>
                                <tr>
                                    <td class="small">
                                        <div class="fw-bold text-dark"><?php echo e($pr['proposal_code']); ?> — <?php echo e($pr['title']); ?></div>
                                        <span class="text-muted"><?php echo e($pr['project_title'] ?: 'General CSR'); ?></span>
                                        <?php if ($pr['status'] === 'archived'): ?>
                                            <span class="badge bg-secondary ms-1">Archived</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small">
                                        <span class="badge bg-light text-dark border"><?php echo e($pr['version_label']); ?></span>
                                        <div class="fw-semibold text-success">INR <?php echo number_format((float)$pr['funding_requirement'], 0); ?></div>
                                    </td>
                                    <td>
                                        <form method="POST">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="toggle_public">
                                            <input type="hidden" name="id" value="<?php echo (int)$pr['id']; ?>">
                                            <button class="btn btn-sm btn-outline-<?php echo $pr['is_public'] ? 'success' : 'secondary'; ?> py-0" type="submit"><?php echo $pr['is_public'] ? 'Public' : 'Private'; ?></button>
                                        </form>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <div class="d-inline-flex gap-1">
                                            <a href="../download-proposal.php?id=<?php echo (int)$pr['id']; ?>" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2">PDF</a>
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-secondary py-0 px-2 btn-edit-prop"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editPropModal"
                                                    data-id="<?php echo (int)$pr['id']; ?>"
                                                    data-proj="<?php echo (int)($pr['project_id'] ?: 0); ?>"
                                                    data-title="<?php echo e($pr['title']); ?>"
                                                    data-req="<?php echo e((string)$pr['funding_requirement']); ?>"
                                                    data-budget="<?php echo e((string)$pr['budget_details']); ?>"
                                                    data-tmpl="<?php echo e((string)$pr['template_content']); ?>"
                                                    data-status="<?php echo e($pr['status']); ?>"
                                                    title="Edit">
                                                <i class="fa-solid fa-pen"></i>
                                            </button>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('Delete proposal <?php echo e($pr['proposal_code']); ?>?');">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?php echo (int)$pr['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                            </form>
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
                                <a class="page-link" href="csr-proposals.php?<?php echo e(http_build_query(['q' => $search, 'vis' => $visF, 'proj' => $projF, 'page' => $p])); ?>"><?php echo $p; ?></a>
                            </li>
                        <?php endfor; ?>
                    </ul></nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>

<!-- Proposal Version History -->
<div class="card border-0 shadow-sm rounded-4 p-3 p-md-4">
    <h2 class="h6 fw-bold mb-2"><i class="fa-solid fa-clock-rotate-left text-success me-2"></i>Proposal Version History</h2>
    <?php if (empty($versions)): ?>
        <p class="small text-muted mb-0">No version history recorded yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light small"><tr><th>Date</th><th>Proposal</th><th>Version</th><th>Notes</th></tr></thead>
                <tbody>
                    <?php foreach ($versions as $v): ?>
                        <tr>
                            <td class="small text-nowrap"><?php echo e(date('d M Y H:i', strtotime($v['created_at']))); ?></td>
                            <td class="small fw-semibold"><?php echo e($v['proposal_code']); ?></td>
                            <td class="small"><span class="badge bg-light text-dark border"><?php echo e($v['version_label']); ?></span></td>
                            <td class="small text-muted"><?php echo e($v['notes']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Create CSR Proposal Modal -->
<div class="modal fade" id="createPropModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold"><i class="fa-solid fa-file-circle-plus text-success me-2"></i>Create CSR Proposal / Upload PDF</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="create">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Linked CSR Project</label>
                            <select name="project_id" class="form-select form-select-sm">
                                <option value="">General Foundation CSR Proposal</option>
                                <?php foreach ($projects as $p): ?>
                                    <option value="<?php echo (int)$p['id']; ?>"><?php echo e($p['project_code'] . ' — ' . $p['title']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6"><label class="form-label small fw-bold">Proposal Title *</label><input type="text" name="title" class="form-control form-control-sm" required></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Version</label><input type="text" name="version_label" class="form-control form-control-sm" value="v1.0"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Funding Req. (INR)</label><input type="number" step="0.01" min="0" name="funding_requirement" class="form-control form-control-sm" value="0"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Upload Proposal PDF (Optional)</label><input type="file" name="proposal_pdf" class="form-control form-control-sm" accept=".pdf,application/pdf"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">Budget Breakdown</label><textarea name="budget_details" rows="2" class="form-control form-control-sm"></textarea></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">Template Content (for PDF generation)</label><textarea name="template_content" rows="2" class="form-control form-control-sm" placeholder="Executive summary &amp; implementation plan..."></textarea></div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_public" id="propPub" checked>
                                <label class="form-check-label small fw-semibold" for="propPub">Allow public download on CSR pages</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-sm btn-success fw-bold rounded-pill px-4" type="submit">Save Proposal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Upload New Version Modal -->
<div class="modal fade" id="newVersionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold"><i class="fa-solid fa-code-branch text-success me-2"></i>Upload New Proposal Version</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <?php if (empty($allPropsForSelect)): ?>
                <div class="modal-body">
                    <p class="small text-muted mb-0">Create a proposal first to upload new versions.</p>
                </div>
            <?php else: ?>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="new_version">
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Select Proposal *</label>
                            <select name="proposal_id" class="form-select form-select-sm" required>
                                <?php foreach ($allPropsForSelect as $pr): ?>
                                    <option value="<?php echo (int)$pr['id']; ?>"><?php echo e($pr['proposal_code'] . ' — ' . $pr['title']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-4"><label class="form-label small fw-bold">Version *</label><input type="text" name="version_label" class="form-control form-control-sm" placeholder="v1.1" required></div>
                            <div class="col-8"><label class="form-label small fw-bold">Notes</label><input type="text" name="notes" class="form-control form-control-sm" placeholder="Version notes..."></div>
                        </div>
                        <div class="mb-1">
                            <label class="form-label small fw-bold">Proposal PDF *</label>
                            <input type="file" name="proposal_pdf" class="form-control form-control-sm" accept=".pdf,application/pdf" required>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                        <button class="btn btn-sm btn-dark fw-bold rounded-pill px-4" type="submit">Upload Version</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Edit Proposal Modal -->
<div class="modal fade" id="editPropModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold">Edit CSR Proposal</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" id="epId" value="">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Linked CSR Project</label>
                            <select name="project_id" id="epProj" class="form-select form-select-sm">
                                <option value="0">General Foundation CSR Proposal</option>
                                <?php foreach ($projects as $p): ?>
                                    <option value="<?php echo (int)$p['id']; ?>"><?php echo e($p['project_code'] . ' — ' . $p['title']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Funding Req. (INR)</label>
                            <input type="number" step="0.01" min="0" name="funding_requirement" id="epReq" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Status</label>
                            <select name="status" id="epStatus" class="form-select form-select-sm">
                                <option value="active">Active</option>
                                <option value="archived">Archived</option>
                            </select>
                        </div>
                        <div class="col-12"><label class="form-label small fw-bold">Proposal Title *</label><input type="text" name="title" id="epTitle" class="form-control form-control-sm" required></div>
                        <div class="col-12"><label class="form-label small fw-bold">Budget Breakdown</label><textarea name="budget_details" id="epBudget" rows="2" class="form-control form-control-sm"></textarea></div>
                        <div class="col-12"><label class="form-label small fw-bold">Template Content</label><textarea name="template_content" id="epTmpl" rows="3" class="form-control form-control-sm"></textarea></div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-success fw-bold rounded-pill px-4">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.btn-edit-prop').forEach(function (btn) {
    btn.addEventListener('click', function () {
        document.getElementById('epId').value = btn.getAttribute('data-id');
        document.getElementById('epProj').value = btn.getAttribute('data-proj') || '0';
        document.getElementById('epTitle').value = btn.getAttribute('data-title');
        document.getElementById('epReq').value = btn.getAttribute('data-req');
        document.getElementById('epBudget').value = btn.getAttribute('data-budget');
        document.getElementById('epTmpl').value = btn.getAttribute('data-tmpl');
        document.getElementById('epStatus').value = btn.getAttribute('data-status');
    });
});
</script>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
