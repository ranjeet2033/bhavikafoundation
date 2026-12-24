<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
$adminUser = require_permission('csr_partnerships');

$pdo = db();

$search = clean_str($_GET['q'] ?? '', 100);
$statusF = in_array($_GET['status'] ?? '', ['new', 'reviewing', 'partnered', 'closed'], true) ? $_GET['status'] : '';

$where = ['1=1'];
$params = [];
if ($search !== '') {
    $where[] = '(ci.company_name LIKE ? OR ci.contact_person LIKE ? OR ci.email LIKE ? OR ci.focus_area LIKE ?)';
    $like = "%$search%";
    array_push($params, $like, $like, $like, $like);
}
if ($statusF !== '') {
    $where[] = 'ci.status = ?';
    $params[] = $statusF;
}
$whereSql = implode(' AND ', $where);

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $exp = $pdo->prepare(
        "SELECT ci.id, ci.company_name, ci.contact_person, ci.designation, ci.email, ci.phone, ci.company_website, ci.focus_area, ci.estimated_budget, p.title AS project_title, ci.follow_up_date, ci.status, ci.created_at
         FROM csr_inquiries ci LEFT JOIN csr_projects p ON p.id=ci.project_id
         WHERE $whereSql ORDER BY ci.id DESC"
    );
    $exp->execute($params);
    audit_log('csr_partnerships_exported', 'csr_inquiry');
    admin_export_csv(
        'csr_partnerships_' . date('Ymd') . '.csv',
        ['ID', 'Company', 'Contact Person', 'Designation', 'Email', 'Phone', 'Website', 'CSR Interest', 'Proposed Funding', 'Project', 'Follow-Up', 'Status', 'Date'],
        array_map('array_values', $exp->fetchAll())
    );
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $action = $_POST['action'] ?? 'update';
    if ($action === 'create') {
        $company = clean_str($_POST['company_name'] ?? '', 160);
        $person = clean_str($_POST['contact_person'] ?? '', 120);
        $desig = clean_str($_POST['designation'] ?? '', 120);
        $email = strtolower(clean_str($_POST['email'] ?? '', 150));
        $phone = clean_str($_POST['phone'] ?? '', 30);
        $website = clean_str($_POST['company_website'] ?? '', 255);
        if ($website !== '' && !preg_match('#^https?://#i', $website)) {
            $website = 'https://' . $website;
        }
        $focus = clean_str($_POST['focus_area'] ?? 'General CSR', 100);
        $budget = clean_str($_POST['estimated_budget'] ?? '', 80);
        $projId = isset($_POST['project_id']) && ctype_digit((string)$_POST['project_id']) && (int)$_POST['project_id'] > 0 ? (int)$_POST['project_id'] : null;
        $msg = clean_str($_POST['message'] ?? '', 1500);
        $followUp = clean_str($_POST['follow_up_date'] ?? '', 20) ?: null;

        if ($company === '' || $person === '' || !valid_email($email) || !valid_phone($phone)) {
            flash_set('danger', 'Provide valid company name, contact person, email, and 10+ digit phone.');
        } else {
            $pdo->prepare(
                'INSERT INTO csr_inquiries (company_name, contact_person, designation, email, phone, company_website, focus_area, estimated_budget, project_id, message, follow_up_date, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "new")'
            )->execute([$company, $person, $desig ?: null, $email, $phone, $website ?: null, $focus, $budget ?: null, $projId, $msg ?: 'Logged by CSR Desk', $followUp]);
            audit_log('csr_inquiry_created', 'csr_inquiry', $pdo->lastInsertId(), ['company' => $company]);
            flash_set('success', 'CSR partnership enquiry logged.');
        }
    } else {
        $id = (int)($_POST['id'] ?? 0);
        $status = in_array($_POST['status'] ?? '', ['new', 'reviewing', 'partnered', 'closed'], true) ? $_POST['status'] : 'new';
        $notes = clean_str($_POST['internal_notes'] ?? '', 1000);
        $followUp = clean_str($_POST['follow_up_date'] ?? '', 20) ?: null;
        $pdo->prepare('UPDATE csr_inquiries SET status = ?, internal_notes = ?, follow_up_date = ? WHERE id = ?')
            ->execute([$status, $notes ?: null, $followUp, $id]);
        audit_log('csr_inquiry_updated', 'csr_inquiry', $id, ['status' => $status, 'follow_up_date' => $followUp]);
        flash_set('success', 'CSR partnership enquiry updated.');
    }
    header('Location: csr-partnerships.php');
    exit;
}

$page = isset($_GET['page']) && ctype_digit((string)$_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 10;

$cnt = $pdo->prepare("SELECT COUNT(*) FROM csr_inquiries ci WHERE $whereSql");
$cnt->execute($params);
$totalRows = (int)$cnt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    "SELECT ci.*, p.title AS project_title
     FROM csr_inquiries ci
     LEFT JOIN csr_projects p ON p.id=ci.project_id
     WHERE $whereSql ORDER BY ci.id DESC LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$inquiries = $stmt->fetchAll();

$proposals = $pdo->query('SELECT id, proposal_code, title, version_label FROM csr_proposals WHERE status="active" ORDER BY id DESC LIMIT 10')->fetchAll();
$projects = $pdo->query("SELECT id, project_code, title FROM csr_projects WHERE status IN ('active','planned') ORDER BY title ASC")->fetchAll();

// KPI Stats
$kpiTotal = (int)$pdo->query('SELECT COUNT(*) FROM csr_inquiries')->fetchColumn();
$kpiNew = (int)$pdo->query("SELECT COUNT(*) FROM csr_inquiries WHERE status='new'")->fetchColumn();
$kpiPartnered = (int)$pdo->query("SELECT COUNT(*) FROM csr_inquiries WHERE status='partnered'")->fetchColumn();
$kpiFollowUpDue = (int)$pdo->query("SELECT COUNT(*) FROM csr_inquiries WHERE status IN ('new','reviewing') AND follow_up_date IS NOT NULL AND follow_up_date <= CURDATE()")->fetchColumn();

$exportQuery = http_build_query(array_filter(['export' => 'csv', 'q' => $search, 'status' => $statusF]));

$adminActive = 'csr_partnerships';
$adminHeading = 'CSR Partnerships & Follow-Ups';
require_once __DIR__ . '/includes/layout_top.php';
?>

<!-- KPI Row -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0d6efd;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Total Enquiries</div><div class="fs-3 fw-bold text-dark lh-1"><?php echo $kpiTotal; ?></div></div>
                <span class="erp-kpi-icon bg-primary-subtle text-primary"><i class="fa-solid fa-handshake"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0dcaf0;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">New Enquiries</div><div class="fs-3 fw-bold text-info lh-1"><?php echo $kpiNew; ?></div></div>
                <span class="erp-kpi-icon bg-info-subtle text-info"><i class="fa-solid fa-inbox"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#f59e0b;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Follow-Ups Due</div><div class="fs-3 fw-bold text-warning lh-1"><?php echo $kpiFollowUpDue; ?></div></div>
                <span class="erp-kpi-icon bg-warning-subtle text-warning"><i class="fa-solid fa-bell"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#198754;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Active Partners</div><div class="fs-3 fw-bold text-success lh-1"><?php echo $kpiPartnered; ?></div></div>
                <span class="erp-kpi-icon bg-success-subtle text-success"><i class="fa-solid fa-building-circle-check"></i></span>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold mb-0">Corporate CSR Enquiries (<?php echo $totalRows; ?>)</h2>
            <small class="text-muted">Manage corporate donor enquiries, follow-up dates &amp; internal notes</small>
        </div>
        <div class="d-flex flex-wrap gap-2 no-print">
            <a href="../csr-partnership.php" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-3"><i class="fa-solid fa-globe me-1"></i> Public Form</a>
            <a href="csr-partnerships.php?<?php echo e($exportQuery); ?>" class="btn btn-sm btn-outline-success rounded-pill px-3"><i class="fa-solid fa-file-excel me-1"></i> Export CSV</a>
            <button type="button" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#addCsrModal">
                <i class="fa-solid fa-plus me-1"></i> Log CSR Enquiry
            </button>
        </div>
    </div>

    <form method="GET" class="row g-2 mb-3 no-print bg-light p-2 rounded-3">
        <div class="col-md-5">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                <input type="text" name="q" class="form-control" placeholder="Search company, contact, email, focus area..." value="<?php echo e($search); ?>">
            </div>
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select form-select-sm">
                <option value="">All Status</option>
                <?php foreach (['new' => 'New', 'reviewing' => 'Reviewing', 'partnered' => 'Partnered', 'closed' => 'Closed'] as $st => $sl): ?>
                    <option value="<?php echo $st; ?>" <?php echo $statusF === $st ? 'selected' : ''; ?>><?php echo $sl; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4 d-flex gap-1">
            <button class="btn btn-sm btn-success w-100 fw-semibold" type="submit">Filter</button>
            <?php if ($search !== '' || $statusF !== ''): ?>
                <a href="csr-partnerships.php" class="btn btn-sm btn-outline-secondary">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if (empty($inquiries)): ?>
        <div class="text-center py-5">
            <div class="text-muted mb-2"><i class="fa-solid fa-handshake fa-2x"></i></div>
            <h3 class="h6 fw-bold mb-1">No CSR Partnership Enquiries Found</h3>
            <p class="small text-muted mb-0">Enquiries submitted from the public CSR Partnership form or logged here will appear in this table.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-uppercase text-muted">
                    <tr><th>Company &amp; Contact</th><th>CSR Interest &amp; Project</th><th>Status, Follow-Up &amp; Notes</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($inquiries as $row): ?>
                        <?php
                        $isDue = in_array($row['status'], ['new', 'reviewing'], true)
                            && !empty($row['follow_up_date'])
                            && strtotime($row['follow_up_date']) <= strtotime('today');
                        $safeWeb = (!empty($row['company_website']) && preg_match('#^https?://#i', $row['company_website'])) ? $row['company_website'] : '';
                        ?>
                        <tr>
                            <td class="small">
                                <div class="fw-bold text-dark">
                                    <?php echo e($row['company_name']); ?>
                                    <?php if ($isDue): ?>
                                        <span class="badge bg-warning text-dark ms-1">Follow-Up Due</span>
                                    <?php endif; ?>
                                </div>
                                <div><?php echo e($row['contact_person']); ?><?php echo $row['designation'] ? ' (' . e($row['designation']) . ')' : ''; ?></div>
                                <div class="text-muted"><?php echo e($row['email'] . ' | ' . $row['phone']); ?></div>
                                <?php if ($safeWeb !== ''): ?>
                                    <a href="<?php echo e($safeWeb); ?>" target="_blank" rel="noopener noreferrer" class="small"><?php echo e($safeWeb); ?></a>
                                <?php endif; ?>
                                <div class="text-muted" style="font-size:0.75rem;">Received: <?php echo e(date('d M Y', strtotime($row['created_at']))); ?></div>
                            </td>
                            <td class="small">
                                <span class="badge bg-success-subtle text-success border border-success-subtle mb-1"><?php echo e($row['focus_area']); ?></span>
                                <div><strong>Proposed Funding:</strong> <?php echo e($row['estimated_budget'] ?: 'N/A'); ?></div>
                                <?php if ($row['project_title']): ?>
                                    <div class="text-success"><strong>Project:</strong> <?php echo e($row['project_title']); ?></div>
                                <?php endif; ?>
                                <div class="text-muted mt-1"><?php echo e($row['message']); ?></div>
                            </td>
                            <td style="min-width:220px;">
                                <form method="POST">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>">
                                    <div class="row g-1 mb-1">
                                        <div class="col-6">
                                            <select name="status" class="form-select form-select-sm">
                                                <?php foreach (['new' => 'New', 'reviewing' => 'Reviewing', 'partnered' => 'Partnered', 'closed' => 'Closed'] as $st => $sl): ?>
                                                    <option value="<?php echo $st; ?>" <?php echo $row['status'] === $st ? 'selected' : ''; ?>><?php echo $sl; ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-6">
                                            <input type="date" name="follow_up_date" class="form-control form-control-sm" value="<?php echo e($row['follow_up_date'] ?? ''); ?>" title="Follow-up date">
                                        </div>
                                    </div>
                                    <textarea name="internal_notes" rows="2" class="form-control form-control-sm mb-1" placeholder="Internal follow-up notes..."><?php echo e($row['internal_notes'] ?? ''); ?></textarea>
                                    <button class="btn btn-sm btn-outline-success py-0 w-100 fw-semibold" type="submit">Save Update</button>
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
                        <a class="page-link" href="csr-partnerships.php?<?php echo e(http_build_query(['q' => $search, 'status' => $statusF, 'page' => $p])); ?>"><?php echo $p; ?></a>
                    </li>
                <?php endfor; ?>
            </ul></nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php if (!empty($proposals)): ?>
<div class="card border-0 shadow-sm rounded-4 p-3 p-md-4">
    <h2 class="h6 fw-bold mb-2"><i class="fa-solid fa-file-pdf text-success me-1"></i> Active CSR Proposals</h2>
    <div class="d-flex flex-wrap gap-2">
        <?php foreach ($proposals as $pr): ?>
            <a href="../download-proposal.php?id=<?php echo (int)$pr['id']; ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                <i class="fa-solid fa-file-pdf me-1"></i> <?php echo e($pr['proposal_code'] . ': ' . $pr['title'] . ' (' . $pr['version_label'] . ')'); ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- Add CSR Enquiry Modal -->
<div class="modal fade" id="addCsrModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold">Log Corporate CSR Enquiry</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="create">
                    <div class="row g-2">
                        <div class="col-md-6"><label class="form-label small fw-bold">Company Name *</label><input type="text" name="company_name" class="form-control form-control-sm" required></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">Company Website</label><input type="text" name="company_website" class="form-control form-control-sm" placeholder="https://example.com"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">Contact Person *</label><input type="text" name="contact_person" class="form-control form-control-sm" required></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">Designation</label><input type="text" name="designation" class="form-control form-control-sm"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">Email *</label><input type="email" name="email" class="form-control form-control-sm" required></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">Phone (10+ digits) *</label><input type="tel" name="phone" class="form-control form-control-sm" required></div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">CSR Interest</label>
                            <select name="focus_area" class="form-select form-select-sm">
                                <?php foreach (['Healthcare', 'Education', 'Women Empowerment', 'Community Development', 'General CSR'] as $fa): ?>
                                    <option value="<?php echo e($fa); ?>"><?php echo e($fa); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Proposed Funding</label><input type="text" name="estimated_budget" class="form-control form-control-sm" placeholder="e.g. INR 5,00,000"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Follow-Up Date</label><input type="date" name="follow_up_date" class="form-control form-control-sm"></div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Project (Optional)</label>
                            <select name="project_id" class="form-select form-select-sm">
                                <option value="">General CSR Collaboration</option>
                                <?php foreach ($projects as $pr): ?>
                                    <option value="<?php echo (int)$pr['id']; ?>"><?php echo e($pr['project_code'] . ' — ' . $pr['title']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12"><label class="form-label small fw-bold">Notes / Message</label><textarea name="message" rows="2" class="form-control form-control-sm"></textarea></div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-success fw-bold rounded-pill px-4">Save Enquiry</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
