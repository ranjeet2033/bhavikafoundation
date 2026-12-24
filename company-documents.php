<?php
$pageTitle = "Company Documents | Bhavika Welfare Foundation";
$pageDescription = "Public compliance documents and statutory filings of Bhavika Welfare Foundation (Section 8 Company).";
$activePage = "company-documents";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/components.php';

$pdo = db();
$categories = $pdo->query('SELECT * FROM document_categories WHERE allow_public = 1 ORDER BY display_order ASC')->fetchAll();
$catFilter = isset($_GET['cat']) && ctype_digit((string)$_GET['cat']) ? (int)$_GET['cat'] : 0;
$search = clean_str($_GET['q'] ?? '', 100);

$where = [
    "d.visibility = 'public'",
    "d.is_approved = 1",
    "d.status = 'active'",
    "(d.expiry_date IS NULL OR d.expiry_date >= CURDATE())",
    "COALESCE(c.allow_public, 1) = 1",
];
$params = [];
if ($catFilter > 0) {
    $where[] = 'd.category_id = ?';
    $params[] = $catFilter;
}
if ($search !== '') {
    $where[] = '(d.title LIKE ? OR d.description LIKE ? OR d.doc_number LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
$whereSql = implode(' AND ', $where);

$stmt = $pdo->prepare(
    "SELECT d.*, COALESCE(c.name, d.category) AS category_name
     FROM company_documents d
     LEFT JOIN document_categories c ON c.id = d.category_id
     WHERE $whereSql
     ORDER BY COALESCE(c.display_order, 99) ASC, d.issue_date DESC, d.id DESC"
);
$stmt->execute($params);
$docs = $stmt->fetchAll();
?>

<?php render_page_header('Statutory Transparency', 'Company <span class="text-gradient">Documents Portal</span>', 'Verified Section 8 incorporation details and approved public compliance documents of Bhavika Welfare Foundation.'); ?>

    <section class="section-padding bg-canvas">
        <div class="container">
            <div class="card-corporate p-4 p-lg-5 mb-5 border-top border-4 border-success">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
                    <div>
                        <span class="eyebrow-tag mb-2">Corporate Registry</span>
                        <h2 class="h4 fw-bold mb-0">Verified Section 8 Profile</h2>
                    </div>
                    <a href="document-verification.php" class="btn btn-sm btn-pill btn-pill-primary"><i class="fa-solid fa-qrcode me-2"></i> Verify Certificate / ID</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0">
                        <tbody>
                            <tr>
                                <th class="bg-light w-25">Legal Name</th>
                                <td>Bhavika Welfare Foundation</td>
                                <th class="bg-light w-25">Legal Structure</th>
                                <td>Section 8 Company</td>
                            </tr>
                            <tr>
                                <th class="bg-light">Incorporation Date</th>
                                <td>30 July 2026</td>
                                <th class="bg-light">CIN Number</th>
                                <td><?php echo e(get_setting('cin_number', 'U88900UT2026NPL021986')); ?></td>
                            </tr>
                            <tr>
                                <th class="bg-light">Registration No.</th>
                                <td><?php echo e(get_setting('registration_no', '021986')); ?></td>
                                <th class="bg-light">Section 8 Licence No.</th>
                                <td><?php echo e(get_setting('section8_licence_no', '189318')); ?></td>
                            </tr>
                            <tr>
                                <th class="bg-light">NGO Darpan ID</th>
                                <td><?php echo e(get_setting('darpan_id', 'UK/2026/1165289')); ?></td>
                                <th class="bg-light">Board of Directors</th>
                                <td>Babita Singh, Brij Mohan</td>
                            </tr>
                            <tr>
                                <th class="bg-light">Registered Address</th>
                                <td colspan="3"><?php echo e(get_setting('org_address', ORG_ADDRESS)); ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Public Document Filter Bar -->
            <div class="card-corporate p-3 p-md-4 mb-4">
                <form method="GET" action="company-documents.php" class="row g-2 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label small fw-bold mb-1">Search Approved Documents</label>
                        <input type="text" name="q" class="form-control" placeholder="Search by title or reference..." value="<?php echo e($search); ?>">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-bold mb-1">Category</label>
                        <select name="cat" class="form-select">
                            <option value="0">All Public Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo (int)$cat['id']; ?>" <?php echo $catFilter === (int)$cat['id'] ? 'selected' : ''; ?>><?php echo e($cat['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-pill btn-pill-primary btn-sm w-100">Filter</button>
                        <?php if ($search !== '' || $catFilter > 0): ?>
                            <a href="company-documents.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">Reset</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <h3 class="h4 fw-bold mb-0">Approved Public Documents</h3>
                <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3 py-2"><?php echo count($docs); ?> Document(s)</span>
            </div>

            <?php if (empty($docs)): ?>
                <div class="card-corporate p-5 text-center">
                    <i class="fa-solid fa-folder-open text-success fs-1 mb-3"></i>
                    <h4 class="h5 fw-bold mb-2">No Public Documents Found</h4>
                    <p class="text-muted small mb-0 mx-auto" style="max-width: 540px;">
                        Approved public statutory documents uploaded by our administration will appear here for download and QR verification.
                    </p>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($docs as $doc): ?>
                        <div class="col-md-6 col-lg-4" data-aos="fade-up">
                            <div class="card-corporate p-4 h-100 d-flex flex-column justify-content-between border-top border-4 border-success">
                                <div>
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                        <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3 py-1"><?php echo e($doc['category_name']); ?></span>
                                        <span class="badge bg-success text-white rounded-pill">Active</span>
                                    </div>
                                    <div class="d-flex align-items-start gap-2 mb-2">
                                        <span class="rounded-3 p-2 bg-danger bg-opacity-10 text-danger flex-shrink-0"><i class="fa-solid fa-file-pdf fs-5"></i></span>
                                        <h4 class="h6 fw-bold mb-0"><?php echo e($doc['title']); ?></h4>
                                    </div>
                                    <?php if (!empty($doc['doc_number'])): ?>
                                        <p class="small text-muted mb-1"><strong>Ref No.:</strong> <?php echo e($doc['doc_number']); ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($doc['issue_date'])): ?>
                                        <p class="small text-muted mb-2"><strong>Issue Date:</strong> <?php echo e(date('d M Y', strtotime($doc['issue_date']))); ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($doc['description'])): ?>
                                        <p class="small text-muted mb-3"><?php echo e($doc['description']); ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                                    <a href="download-doc.php?id=<?php echo (int)$doc['id']; ?>&dl=1" class="btn btn-sm btn-pill btn-pill-primary">
                                        <i class="fa-solid fa-file-pdf me-1"></i> Download PDF
                                    </a>
                                    <a href="document-verification.php?t=<?php echo urlencode($doc['qr_token']); ?>" class="small text-success fw-semibold text-decoration-none">
                                        <i class="fa-solid fa-qrcode me-1"></i> Verify
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
