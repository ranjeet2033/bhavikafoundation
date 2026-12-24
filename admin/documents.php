<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
$adminUser = require_permission('company_documents');
$canManageDocs = in_array($adminUser['role_slug'], ['super_admin', 'admin', 'document_manager'], true);

$adminActive = 'documents';
$adminHeading = 'Company Documents Management Portal';

$pdo = db();
$categories = $pdo->query('SELECT * FROM document_categories ORDER BY display_order ASC, id ASC')->fetchAll();
$catById = [];
foreach ($categories as $c) {
    $catById[(int)$c['id']] = $c;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        flash_set('danger', 'Security token expired. Please try again.');
        header('Location: documents.php');
        exit;
    }
    if (!$canManageDocs) {
        flash_set('danger', 'You do not have permission to modify company documents.');
        header('Location: documents.php');
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $catId = (int)($_POST['category_id'] ?? 0);
        $catRow = $catById[$catId] ?? null;
        $title = clean_str($_POST['title'] ?? '', 180);
        $docNum = clean_str($_POST['doc_number'] ?? '', 80);
        $issueDate = clean_str($_POST['issue_date'] ?? '', 20) ?: null;
        $expiryDate = clean_str($_POST['expiry_date'] ?? '', 20) ?: null;
        $status = in_array($_POST['status'] ?? 'active', ['active', 'inactive', 'expired'], true) ? $_POST['status'] : 'active';
        $visibility = ($_POST['visibility'] ?? 'internal') === 'public' ? 'public' : 'internal';
        $isApproved = isset($_POST['is_approved']) ? 1 : 0;
        $desc = clean_str($_POST['description'] ?? '', 1000);

        if (!$catRow || $title === '') {
            flash_set('danger', 'Document title and category are required.');
        } elseif ($visibility === 'public' && ((int)$catRow['allow_public'] === 0 || is_sensitive_document_text($title, $desc))) {
            flash_set('danger', 'Restricted document detected (PAN, TAN, Aadhaar, KYC, signatures, or bank details cannot be published publicly). Set visibility to Internal.');
        } elseif (empty($_FILES['doc_file']['name'])) {
            flash_set('danger', 'Please select a PDF file to upload.');
        } else {
            $up = upload_pdf_secure($_FILES['doc_file'], 'documents', 10 * 1024 * 1024);
            if (!$up['ok']) {
                flash_set('danger', $up['error']);
            } else {
                if ($expiryDate && strtotime($expiryDate) < strtotime('today') && $status === 'active') {
                    $status = 'expired';
                }
                $docUid = 'BWF-DOC-' . strtoupper(bin2hex(random_bytes(3)));
                $qrToken = generate_qr_token(16);

                $pdo->beginTransaction();
                $stmt = $pdo->prepare(
                    'INSERT INTO company_documents
                     (doc_uid, category_id, category, title, doc_number, issue_date, expiry_date, status, is_approved, visibility, file_path, original_filename, file_mime, file_size, checksum_sha256, qr_token, description, uploaded_by)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $docUid,
                    $catId,
                    $catRow['name'],
                    $title,
                    $docNum ?: null,
                    $issueDate,
                    $expiryDate,
                    $status,
                    $isApproved,
                    $visibility,
                    $up['relative_path'],
                    $up['original_filename'],
                    $up['mime'],
                    $up['size'],
                    $up['sha256'],
                    $qrToken,
                    $desc ?: null,
                    (int)$adminUser['id'],
                ]);
                $docId = (int)$pdo->lastInsertId();

                $pdo->prepare(
                    'INSERT INTO document_upload_history (document_id, action, file_path, original_filename, file_mime, file_size, checksum_sha256, notes, performed_by)
                     VALUES (?, "created", ?, ?, ?, ?, ?, ?, ?)'
                )->execute([
                    $docId,
                    $up['relative_path'],
                    $up['original_filename'],
                    $up['mime'],
                    $up['size'],
                    $up['sha256'],
                    'Initial upload (' . $catRow['name'] . ', ' . $visibility . ')',
                    (int)$adminUser['id'],
                ]);
                $pdo->commit();

                audit_log('document_created', 'company_document', $docUid, ['title' => $title, 'category' => $catRow['name']]);
                flash_set('success', 'Document uploaded successfully (' . $docUid . ').');
            }
        }
    } elseif ($action === 'update') {
        $docId = (int)($_POST['id'] ?? 0);
        $curStmt = $pdo->prepare('SELECT * FROM company_documents WHERE id = ? LIMIT 1');
        $curStmt->execute([$docId]);
        $existing = $curStmt->fetch();

        $catId = (int)($_POST['category_id'] ?? 0);
        $catRow = $catById[$catId] ?? null;
        $title = clean_str($_POST['title'] ?? '', 180);
        $docNum = clean_str($_POST['doc_number'] ?? '', 80);
        $issueDate = clean_str($_POST['issue_date'] ?? '', 20) ?: null;
        $expiryDate = clean_str($_POST['expiry_date'] ?? '', 20) ?: null;
        $status = in_array($_POST['status'] ?? 'active', ['active', 'inactive', 'expired'], true) ? $_POST['status'] : 'active';
        $visibility = ($_POST['visibility'] ?? 'internal') === 'public' ? 'public' : 'internal';
        $isApproved = isset($_POST['is_approved']) ? 1 : 0;
        $desc = clean_str($_POST['description'] ?? '', 1000);

        if (!$existing || !$catRow || $title === '') {
            flash_set('danger', 'Invalid document or missing required fields.');
        } elseif ($visibility === 'public' && ((int)$catRow['allow_public'] === 0 || is_sensitive_document_text($title, $desc))) {
            flash_set('danger', 'Restricted document detected (PAN, TAN, Aadhaar, KYC, signatures, or bank details cannot be published publicly).');
        } else {
            $newFile = null;
            if (!empty($_FILES['replace_file']['name'])) {
                $up = upload_pdf_secure($_FILES['replace_file'], 'documents', 10 * 1024 * 1024);
                if (!$up['ok']) {
                    flash_set('danger', 'File replacement failed: ' . $up['error']);
                    header('Location: documents.php');
                    exit;
                }
                $newFile = $up;
            }

            if ($expiryDate && strtotime($expiryDate) < strtotime('today') && $status === 'active') {
                $status = 'expired';
            }

            $pdo->beginTransaction();
            if ($newFile) {
                $pdo->prepare(
                    'UPDATE company_documents
                     SET category_id=?, category=?, title=?, doc_number=?, issue_date=?, expiry_date=?, status=?, is_approved=?, visibility=?, description=?, file_path=?, original_filename=?, file_mime=?, file_size=?, checksum_sha256=?
                     WHERE id=?'
                )->execute([
                    $catId,
                    $catRow['name'],
                    $title,
                    $docNum ?: null,
                    $issueDate,
                    $expiryDate,
                    $status,
                    $isApproved,
                    $visibility,
                    $desc ?: null,
                    $newFile['relative_path'],
                    $newFile['original_filename'],
                    $newFile['mime'],
                    $newFile['size'],
                    $newFile['sha256'],
                    $docId,
                ]);
                $pdo->prepare(
                    'INSERT INTO document_upload_history (document_id, action, file_path, original_filename, file_mime, file_size, checksum_sha256, notes, performed_by)
                     VALUES (?, "file_replaced", ?, ?, ?, ?, ?, ?, ?)'
                )->execute([
                    $docId,
                    $newFile['relative_path'],
                    $newFile['original_filename'],
                    $newFile['mime'],
                    $newFile['size'],
                    $newFile['sha256'],
                    'Replaced previous file (' . ($existing['original_filename'] ?: basename($existing['file_path'])) . ')',
                    (int)$adminUser['id'],
                ]);
            } else {
                $pdo->prepare(
                    'UPDATE company_documents
                     SET category_id=?, category=?, title=?, doc_number=?, issue_date=?, expiry_date=?, status=?, is_approved=?, visibility=?, description=?
                     WHERE id=?'
                )->execute([
                    $catId,
                    $catRow['name'],
                    $title,
                    $docNum ?: null,
                    $issueDate,
                    $expiryDate,
                    $status,
                    $isApproved,
                    $visibility,
                    $desc ?: null,
                    $docId,
                ]);
                $histAction = $existing['status'] !== $status ? 'status_changed' : 'edited';
                $pdo->prepare(
                    'INSERT INTO document_upload_history (document_id, action, file_path, original_filename, file_mime, file_size, checksum_sha256, notes, performed_by)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([
                    $docId,
                    $histAction,
                    $existing['file_path'],
                    $existing['original_filename'],
                    $existing['file_mime'],
                    (int)$existing['file_size'],
                    $existing['checksum_sha256'],
                    'Updated metadata (status: ' . $status . ', visibility: ' . $visibility . ')',
                    (int)$adminUser['id'],
                ]);
            }
            $pdo->commit();

            audit_log('document_updated', 'company_document', $existing['doc_uid'] ?: $docId, [
                'title' => $title,
                'replaced_file' => (bool)$newFile,
                'status' => $status,
            ]);
            flash_set('success', $newFile ? 'Document updated and PDF replaced.' : 'Document details updated.');
        }
    } elseif ($action === 'delete') {
        $docId = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT doc_uid, title, file_path FROM company_documents WHERE id = ? LIMIT 1');
        $stmt->execute([$docId]);
        if ($row = $stmt->fetch()) {
            $histFiles = $pdo->prepare('SELECT file_path FROM document_upload_history WHERE document_id = ?');
            $histFiles->execute([$docId]);
            foreach ($histFiles->fetchAll() as $hf) {
                if (!empty($hf['file_path'])) {
                    @unlink(BWF_ROOT . '/' . ltrim((string)$hf['file_path'], '/\\'));
                }
            }
            @unlink(BWF_ROOT . '/' . ltrim((string)$row['file_path'], '/\\'));
            $pdo->prepare('DELETE FROM company_documents WHERE id = ?')->execute([$docId]);
            audit_log('document_deleted', 'company_document', $row['doc_uid'] ?: $docId, ['title' => $row['title']]);
            flash_set('success', 'Document permanently deleted.');
        }
    }

    header('Location: documents.php');
    exit;
}

// Search, Filter & Pagination
$search = clean_str($_GET['q'] ?? '', 120);
$catFilter = isset($_GET['cat']) && ctype_digit((string)$_GET['cat']) ? (int)$_GET['cat'] : 0;
$statusFilter = in_array($_GET['status'] ?? '', ['active', 'inactive', 'expired'], true) ? $_GET['status'] : '';
$visFilter = in_array($_GET['vis'] ?? '', ['public', 'internal'], true) ? $_GET['vis'] : '';
$page = isset($_GET['page']) && ctype_digit((string)$_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 10;

$where = ['1=1'];
$params = [];
if ($search !== '') {
    $where[] = '(d.title LIKE ? OR d.doc_uid LIKE ? OR d.doc_number LIKE ? OR d.description LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}
if ($catFilter > 0) {
    $where[] = 'd.category_id = ?';
    $params[] = $catFilter;
}
if ($statusFilter !== '') {
    $where[] = 'd.status = ?';
    $params[] = $statusFilter;
}
if ($visFilter !== '') {
    $where[] = 'd.visibility = ?';
    $params[] = $visFilter;
}
$whereSql = implode(' AND ', $where);

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $expStmt = $pdo->prepare(
        "SELECT d.doc_uid, d.title, COALESCE(c.name, d.category) AS category_name, d.doc_number, d.issue_date, d.expiry_date, d.status, d.visibility, d.is_approved, d.original_filename
         FROM company_documents d
         LEFT JOIN document_categories c ON c.id = d.category_id
         WHERE $whereSql
         ORDER BY d.updated_at DESC, d.id DESC"
    );
    $expStmt->execute($params);
    audit_log('documents_exported', 'company_document');
    admin_export_csv(
        'company_documents_' . date('Ymd') . '.csv',
        ['Doc UID', 'Title', 'Category', 'Ref No', 'Issue Date', 'Expiry Date', 'Status', 'Visibility', 'Approved', 'Filename'],
        array_map('array_values', $expStmt->fetchAll())
    );
}

$kpiTotal = (int)$pdo->query('SELECT COUNT(*) FROM company_documents')->fetchColumn();
$kpiActive = (int)$pdo->query("SELECT COUNT(*) FROM company_documents WHERE status='active'")->fetchColumn();
$kpiPublic = (int)$pdo->query("SELECT COUNT(*) FROM company_documents WHERE visibility='public' AND is_approved=1 AND status='active'")->fetchColumn();
$kpiPrivate = (int)$pdo->query("SELECT COUNT(*) FROM company_documents WHERE visibility='internal'")->fetchColumn();

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM company_documents d WHERE $whereSql");
$countStmt->execute($params);
$totalDocs = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalDocs / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$listStmt = $pdo->prepare(
    "SELECT d.*, c.name AS category_name, c.allow_public, u.full_name AS uploader_name
     FROM company_documents d
     LEFT JOIN document_categories c ON c.id = d.category_id
     LEFT JOIN admin_users u ON u.id = d.uploaded_by
     WHERE $whereSql
     ORDER BY d.updated_at DESC, d.id DESC
     LIMIT $perPage OFFSET $offset"
);
$listStmt->execute($params);
$docs = $listStmt->fetchAll();

// Edit target if requested
$editDoc = null;
if (isset($_GET['edit']) && ctype_digit((string)$_GET['edit'])) {
    $eStmt = $pdo->prepare('SELECT * FROM company_documents WHERE id = ? LIMIT 1');
    $eStmt->execute([(int)$_GET['edit']]);
    $editDoc = $eStmt->fetch() ?: null;
}

// History target if requested
$historyDoc = null;
$historyRows = [];
if (isset($_GET['history']) && ctype_digit((string)$_GET['history'])) {
    $hDocStmt = $pdo->prepare('SELECT id, doc_uid, title FROM company_documents WHERE id = ? LIMIT 1');
    $hDocStmt->execute([(int)$_GET['history']]);
    $historyDoc = $hDocStmt->fetch() ?: null;
    if ($historyDoc) {
        $hStmt = $pdo->prepare(
            'SELECT h.*, u.full_name AS actor_name
             FROM document_upload_history h
             LEFT JOIN admin_users u ON u.id = h.performed_by
             WHERE h.document_id = ?
             ORDER BY h.id DESC'
        );
        $hStmt->execute([(int)$historyDoc['id']]);
        $historyRows = $hStmt->fetchAll();
    }
}

require_once __DIR__ . '/includes/layout_top.php';
?>

<!-- KPI Row -->
<style>
.doc-kpi { border: 1px solid #e6ece8; border-top: 3px solid #14532D; transition: transform .18s ease, box-shadow .18s ease; }
.doc-kpi:hover { transform: translateY(-2px); box-shadow: 0 10px 22px rgba(20,83,45,.08) !important; }
.doc-kpi-icon { width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; }
</style>
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card doc-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0d6efd;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Total Documents</div><div class="fs-3 fw-bold text-dark lh-1"><?php echo $kpiTotal; ?></div></div>
                <span class="doc-kpi-icon bg-primary-subtle text-primary"><i class="fa-solid fa-folder-open"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card doc-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#198754;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Active Filings</div><div class="fs-3 fw-bold text-success lh-1"><?php echo $kpiActive; ?></div></div>
                <span class="doc-kpi-icon bg-success-subtle text-success"><i class="fa-solid fa-circle-check"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card doc-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0dcaf0;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Public Portal</div><div class="fs-3 fw-bold text-dark lh-1"><?php echo $kpiPublic; ?></div></div>
                <span class="doc-kpi-icon bg-info-subtle text-info"><i class="fa-solid fa-globe"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card doc-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#f59e0b;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Internal / Private</div><div class="fs-3 fw-bold text-dark lh-1"><?php echo $kpiPrivate; ?></div></div>
                <span class="doc-kpi-icon bg-warning-subtle text-warning"><i class="fa-solid fa-lock"></i></span>
            </div>
        </div>
    </div>
</div>

<?php if ($canManageDocs && $editDoc): ?>
    <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4 border-start border-4 border-success">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h6 fw-bold mb-0"><i class="fa-solid fa-pen-to-square text-success me-2"></i>Edit / Replace Document: <?php echo e($editDoc['title']); ?></h2>
            <a href="documents.php" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Cancel Edit</a>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?php echo (int)$editDoc['id']; ?>">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label small fw-bold">Document Category *</label>
                    <select name="category_id" id="docCatSelect" class="form-select form-select-sm" required onchange="syncDocVisibility()">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo (int)$cat['id']; ?>"
                                data-public="<?php echo (int)$cat['allow_public']; ?>"
                                <?php echo ((int)$editDoc['category_id'] === (int)$cat['id']) ? 'selected' : ''; ?>>
                                <?php echo e($cat['name']); ?><?php echo (int)$cat['allow_public'] === 0 ? ' (Private Only)' : ''; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold">Document Title *</label>
                    <input type="text" name="title" class="form-control form-control-sm" value="<?php echo e($editDoc['title']); ?>" required maxlength="180">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold">Reference / Certificate No.</label>
                    <input type="text" name="doc_number" class="form-control form-control-sm" value="<?php echo e($editDoc['doc_number'] ?? ''); ?>" maxlength="80">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Issue Date</label>
                    <input type="date" name="issue_date" class="form-control form-control-sm" value="<?php echo e($editDoc['issue_date'] ?? ''); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Expiry Date</label>
                    <input type="date" name="expiry_date" class="form-control form-control-sm" value="<?php echo e($editDoc['expiry_date'] ?? ''); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <?php foreach (['active' => 'Active', 'inactive' => 'Inactive', 'expired' => 'Expired'] as $sk => $sl): ?>
                            <option value="<?php echo $sk; ?>" <?php echo (($editDoc['status'] ?? 'active') === $sk) ? 'selected' : ''; ?>><?php echo $sl; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Visibility</label>
                    <select name="visibility" id="docVisSelect" class="form-select form-select-sm">
                        <option value="internal" <?php echo (($editDoc['visibility'] ?? 'internal') === 'internal') ? 'selected' : ''; ?>>Internal (Private)</option>
                        <option value="public" <?php echo (($editDoc['visibility'] ?? '') === 'public') ? 'selected' : ''; ?>>Public Portal</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Description</label>
                    <input type="text" name="description" class="form-control form-control-sm" value="<?php echo e($editDoc['description'] ?? ''); ?>" maxlength="1000">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold">Replace PDF File (Optional, max 10MB)</label>
                    <input type="file" name="replace_file" class="form-control form-control-sm" accept=".pdf,application/pdf">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <div class="form-check mb-1">
                        <input class="form-check-input" type="checkbox" name="is_approved" id="isApprovedCheck" <?php echo (($editDoc['is_approved'] ?? 1) == 1) ? 'checked' : ''; ?>>
                        <label class="form-check-label small fw-semibold" for="isApprovedCheck">Approved</label>
                    </div>
                </div>
            </div>
            <div class="d-flex justify-content-end gap-2 mt-3">
                <a href="documents.php" class="btn btn-sm btn-light rounded-pill px-3">Cancel</a>
                <button type="submit" class="btn btn-success btn-sm fw-bold rounded-pill px-4">Save Changes</button>
            </div>
        </form>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-12">
        <?php if ($historyDoc): ?>
            <div class="card border-0 shadow-sm rounded-3 p-3 mb-4 border-start border-4 border-success">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h3 class="h6 fw-bold mb-0">Upload &amp; Change History: <?php echo e($historyDoc['title']); ?></h3>
                        <small class="text-muted"><?php echo e($historyDoc['doc_uid']); ?></small>
                    </div>
                    <a href="documents.php" class="btn btn-sm btn-outline-secondary py-0">Close</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Timestamp</th><th>Action</th><th>File / Checksum</th><th>By</th><th>Notes</th></tr></thead>
                        <tbody>
                            <?php foreach ($historyRows as $hr): ?>
                                <tr>
                                    <td class="small text-nowrap"><?php echo e(date('d M Y H:i', strtotime($hr['created_at']))); ?></td>
                                    <td><span class="badge bg-light text-dark border"><?php echo e($hr['action']); ?></span></td>
                                    <td class="small"><?php echo e($hr['original_filename'] ?: '-'); ?><br><span class="text-muted" style="font-size:0.7rem;"><?php echo e(substr((string)$hr['checksum_sha256'], 0, 12)); ?></span></td>
                                    <td class="small"><?php echo e($hr['actor_name'] ?: 'System'); ?></td>
                                    <td class="small text-muted"><?php echo e($hr['notes']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 class="h6 fw-bold mb-0">Documents (<?php echo $totalDocs; ?>)</h2>
                    <small class="text-muted">Page <?php echo $page; ?> of <?php echo $totalPages; ?></small>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="../company-documents.php" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-3"><i class="fa-solid fa-globe me-1"></i> Public Portal</a>
                    <a href="documents.php?<?php echo e(http_build_query(array_filter(['export' => 'csv', 'q' => $search, 'cat' => $catFilter ?: null, 'status' => $statusFilter ?: null, 'vis' => $visFilter ?: null]))); ?>" class="btn btn-sm btn-outline-success rounded-pill px-3"><i class="fa-solid fa-file-excel me-1"></i> Export CSV</a>
                    <?php if ($canManageDocs): ?>
                        <button type="button" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#uploadDocModal">
                            <i class="fa-solid fa-plus me-1"></i> Upload Document
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            <form method="GET" action="documents.php" class="row g-2 mb-3 align-items-end bg-light p-2 rounded-3">
                <div class="col-md-3">
                    <label class="form-label small fw-bold mb-1">Search</label>
                    <input type="text" name="q" class="form-control form-control-sm" placeholder="Title, ID, Ref No..." value="<?php echo e($search); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold mb-1">Category</label>
                    <select name="cat" class="form-select form-select-sm">
                        <option value="0">All 14 Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo (int)$cat['id']; ?>" <?php echo $catFilter === (int)$cat['id'] ? 'selected' : ''; ?>><?php echo e($cat['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All</option>
                        <option value="active" <?php echo $statusFilter==='active'?'selected':''; ?>>Active</option>
                        <option value="inactive" <?php echo $statusFilter==='inactive'?'selected':''; ?>>Inactive</option>
                        <option value="expired" <?php echo $statusFilter==='expired'?'selected':''; ?>>Expired</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold mb-1">Visibility</label>
                    <select name="vis" class="form-select form-select-sm">
                        <option value="">All</option>
                        <option value="public" <?php echo $visFilter==='public'?'selected':''; ?>>Public</option>
                        <option value="internal" <?php echo $visFilter==='internal'?'selected':''; ?>>Internal</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-success w-100">Filter</button>
                    <a href="documents.php" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>

            <?php if (empty($docs)): ?>
                <p class="text-muted small mb-0 py-3 text-center">No matching company documents found.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead>
                            <tr>
                                <th>Document</th>
                                <th>Dates</th>
                                <th>Status &amp; Access</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($docs as $doc): ?>
                                <tr>
                                    <td class="small">
                                        <div class="d-flex align-items-start gap-2">
                                            <span class="rounded-2 p-2 bg-danger-subtle text-danger flex-shrink-0"><i class="fa-solid fa-file-pdf"></i></span>
                                            <div>
                                                <strong class="text-dark"><?php echo e($doc['title']); ?></strong>
                                                <div class="text-muted">
                                                    <span class="badge bg-light text-dark border"><?php echo e($doc['doc_uid'] ?: ('ID-' . $doc['id'])); ?></span>
                                                    <span class="ms-1"><?php echo e($doc['category_name'] ?: $doc['category']); ?></span>
                                                    <?php echo $doc['doc_number'] ? ' &middot; Ref: ' . e($doc['doc_number']) : ''; ?>
                                                    <?php if (!empty($doc['file_size'])): ?>
                                                        &middot; <?php echo number_format(((int)$doc['file_size']) / 1024, 1); ?> KB
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="small text-nowrap">
                                        <div>Iss: <?php echo $doc['issue_date'] ? e(date('d M Y', strtotime($doc['issue_date']))) : '-'; ?></div>
                                        <div class="text-muted">Exp: <?php echo $doc['expiry_date'] ? e(date('d M Y', strtotime($doc['expiry_date']))) : 'N/A'; ?></div>
                                    </td>
                                    <td class="small">
                                        <span class="badge bg-<?php echo $doc['status']==='active'?'success':($doc['status']==='expired'?'danger':'secondary'); ?>"><?php echo e(ucfirst($doc['status'])); ?></span>
                                        <span class="badge bg-<?php echo $doc['visibility']==='public'?'primary':'dark'; ?>"><?php echo e(ucfirst($doc['visibility'])); ?></span>
                                        <?php if ((int)$doc['is_approved'] === 1): ?>
                                            <span class="badge bg-success bg-opacity-10 text-success">Approved</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark">Pending</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-1">
                                            <a href="../download-doc.php?id=<?php echo (int)$doc['id']; ?>&dl=1" class="btn btn-sm btn-outline-success py-0" title="Download"><i class="fa-solid fa-download"></i></a>
                                            <?php if (!empty($doc['qr_token'])): ?>
                                                <a href="../verify/?t=<?php echo urlencode($doc['qr_token']); ?>" target="_blank" class="btn btn-sm btn-outline-secondary py-0" title="Verify QR"><i class="fa-solid fa-qrcode"></i></a>
                                            <?php endif; ?>
                                            <a href="documents.php?history=<?php echo (int)$doc['id']; ?>" class="btn btn-sm btn-outline-info py-0" title="Upload History"><i class="fa-solid fa-clock-rotate-left"></i></a>
                                            <?php if ($canManageDocs): ?>
                                                <a href="documents.php?edit=<?php echo (int)$doc['id']; ?>" class="btn btn-sm btn-outline-primary py-0" title="Edit / Replace"><i class="fa-solid fa-pen"></i></a>
                                                <form method="POST" onsubmit="return confirm('Permanently delete this document and its file history?');">
                                                    <?php echo csrf_field(); ?>
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?php echo (int)$doc['id']; ?>">
                                                    <button class="btn btn-sm btn-outline-danger py-0" type="submit" title="Delete"><i class="fa-solid fa-trash"></i></button>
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
                    <nav class="mt-3">
                        <ul class="pagination pagination-sm justify-content-center mb-0">
                            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                <?php $qs = http_build_query(['q' => $search, 'cat' => $catFilter, 'status' => $statusFilter, 'vis' => $visFilter, 'page' => $p]); ?>
                                <li class="page-item <?php echo $p === $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="documents.php?<?php echo e($qs); ?>"><?php echo $p; ?></a>
                                </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($canManageDocs): ?>
<!-- Upload New Document Modal -->
<div class="modal fade" id="uploadDocModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold"><i class="fa-solid fa-file-arrow-up text-success me-2"></i>Upload New PDF Document</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="create">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Document Category *</label>
                            <select name="category_id" id="docCatSelectModal" class="form-select form-select-sm" required onchange="syncDocVisibilityModal()">
                                <option value="" disabled selected>Select Category</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo (int)$cat['id']; ?>" data-public="<?php echo (int)$cat['allow_public']; ?>">
                                        <?php echo e($cat['name']); ?><?php echo (int)$cat['allow_public'] === 0 ? ' (Private Only)' : ''; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Document Title *</label>
                            <input type="text" name="title" class="form-control form-control-sm" required maxlength="180">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Reference / Certificate No.</label>
                            <input type="text" name="doc_number" class="form-control form-control-sm" maxlength="80">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Issue Date</label>
                            <input type="date" name="issue_date" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Expiry Date</label>
                            <input type="date" name="expiry_date" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Status</label>
                            <select name="status" class="form-select form-select-sm">
                                <option value="active" selected>Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="expired">Expired</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Visibility</label>
                            <select name="visibility" id="docVisSelectModal" class="form-select form-select-sm">
                                <option value="internal" selected>Internal (Private)</option>
                                <option value="public">Public Portal</option>
                            </select>
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <div class="form-check mb-1">
                                <input class="form-check-input" type="checkbox" name="is_approved" id="isApprovedCheckModal" checked>
                                <label class="form-check-label small fw-semibold" for="isApprovedCheckModal">Approved for display</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Description</label>
                            <textarea name="description" rows="2" class="form-control form-control-sm" maxlength="1000"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Upload PDF File (PDF only, max 10MB) *</label>
                            <input type="file" name="doc_file" class="form-control form-control-sm" accept=".pdf,application/pdf" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-sm fw-bold rounded-pill px-4">Upload Document</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
function syncDocVisibility() {
    var catSel = document.getElementById('docCatSelect');
    var visSel = document.getElementById('docVisSelect');
    if (!catSel || !visSel || !catSel.selectedOptions.length) return;
    var allowPub = catSel.selectedOptions[0].getAttribute('data-public');
    var pubOpt = visSel.querySelector('option[value="public"]');
    if (allowPub === '0') {
        visSel.value = 'internal';
        if (pubOpt) pubOpt.disabled = true;
    } else if (pubOpt) {
        pubOpt.disabled = false;
    }
}
function syncDocVisibilityModal() {
    var catSel = document.getElementById('docCatSelectModal');
    var visSel = document.getElementById('docVisSelectModal');
    if (!catSel || !visSel || !catSel.selectedOptions.length) return;
    var allowPub = catSel.selectedOptions[0].getAttribute('data-public');
    var pubOpt = visSel.querySelector('option[value="public"]');
    if (allowPub === '0') {
        visSel.value = 'internal';
        if (pubOpt) pubOpt.disabled = true;
    } else if (pubOpt) {
        pubOpt.disabled = false;
    }
}
document.addEventListener('DOMContentLoaded', syncDocVisibility);
</script>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
