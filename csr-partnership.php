<?php
$pageTitle = "CSR Partnership | Bhavika Welfare Foundation";
$pageDescription = "Corporate donor registration and CSR partnership enquiry with Bhavika Welfare Foundation in Uttarakhand.";
$activePage = "csr-partnership";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/components.php';

$pdo = db();
$projects = $pdo->query("SELECT id, project_code, title, focus_area FROM csr_projects WHERE status IN ('active','planned') ORDER BY id ASC")->fetchAll();
$publicProposals = $pdo->query("SELECT id, proposal_code, title, version_label, funding_requirement FROM csr_proposals WHERE is_public = 1 AND status = 'active' ORDER BY id DESC")->fetchAll();

$feedback = null;
$old = ['company_name' => '', 'contact_person' => '', 'designation' => '', 'email' => '', 'phone' => '', 'company_website' => '', 'focus_area' => '', 'estimated_budget' => '', 'project_id' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $k => $_) {
        $old[$k] = clean_str($_POST[$k] ?? '', 1500);
    }
    if (!verify_csrf()) {
        $feedback = ['type' => 'danger', 'msg' => 'Security verification failed. Please reload and submit again.'];
    } elseif ($old['company_name'] === '' || $old['contact_person'] === '' || !valid_email($old['email']) || !valid_phone($old['phone']) || $old['focus_area'] === '' || $old['message'] === '') {
        $feedback = ['type' => 'danger', 'msg' => 'Please complete all required fields with a valid email and phone number.'];
    } else {
        $projId = ctype_digit($old['project_id']) && (int)$old['project_id'] > 0 ? (int)$old['project_id'] : null;
        $website = $old['company_website'];
        if ($website !== '' && !preg_match('#^https?://#i', $website)) {
            $website = 'https://' . $website;
        }
        $stmt = $pdo->prepare(
            'INSERT INTO csr_inquiries (company_name, contact_person, designation, email, phone, company_website, focus_area, estimated_budget, project_id, message)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $old['company_name'],
            $old['contact_person'],
            $old['designation'] ?: null,
            strtolower($old['email']),
            $old['phone'],
            $website ?: null,
            $old['focus_area'],
            $old['estimated_budget'] ?: null,
            $projId,
            $old['message'],
        ]);
        $feedback = ['type' => 'success', 'msg' => 'Thank you! Your CSR partnership enquiry has been recorded. Our CSR desk will follow up with you shortly.'];
        $old = array_map(static fn() => '', $old);
    }
}
?>

<?php render_page_header('Corporate Collaboration', 'CSR <span class="text-gradient">Partnership</span>', 'Register your corporate CSR interest and collaborate with our Haldwani team on Healthcare, Education, Women Empowerment, and Community Development.'); ?>

    <section class="section-padding bg-canvas">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-5" data-aos="fade-right">
                    <span class="eyebrow-tag mb-3">Why Partner With Us</span>
                    <h2 class="fw-bold mb-3">Structured Reporting &amp; Direct Delivery</h2>
                    <p class="text-muted lh-lg mb-4">
                        As a Section 8 Company (CIN: <?php echo e(get_setting('cin_number', 'U88900UT2026NPL021986')); ?>), Bhavika Welfare Foundation provides documented budgets, project reports, and transparent fund utilization.
                    </p>

                    <?php if (!empty($publicProposals)): ?>
                        <div class="card-corporate p-4 mb-4">
                            <h4 class="h6 fw-bold text-success mb-3"><i class="fa-solid fa-file-pdf me-2"></i>Download CSR Proposals</h4>
                            <div class="d-flex flex-column gap-2">
                                <?php foreach ($publicProposals as $pr): ?>
                                    <a href="download-proposal.php?id=<?php echo (int)$pr['id']; ?>" class="btn btn-sm btn-outline-success text-start d-flex justify-content-between align-items-center">
                                        <span><?php echo e($pr['title']); ?> (<?php echo e($pr['version_label']); ?>)</span>
                                        <i class="fa-solid fa-download"></i>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="card-corporate p-3">
                        <h5 class="h6 fw-bold text-success mb-1"><i class="fa-solid fa-file-contract me-2"></i> Due Diligence Ready</h5>
                        <p class="small text-muted mb-0">View approved statutory documents on our <a href="company-documents.php" class="text-success fw-semibold">Company Documents</a> portal.</p>
                    </div>
                </div>

                <div class="col-lg-7" data-aos="fade-left">
                    <div class="card-corporate p-4 p-md-5">
                        <h3 class="fw-bold h4 mb-4">Corporate Donor &amp; CSR Enquiry Form</h3>
                        <?php if ($feedback): ?>
                            <div class="alert alert-<?php echo e($feedback['type']); ?> rounded-3"><?php echo e($feedback['msg']); ?></div>
                        <?php endif; ?>
                        <form method="POST" action="csr-partnership.php">
                            <?php echo csrf_field(); ?>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Company Name *</label>
                                    <input type="text" name="company_name" class="form-control" value="<?php echo e($old['company_name']); ?>" required maxlength="160">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Company Website</label>
                                    <input type="text" name="company_website" class="form-control" placeholder="https://example.com" value="<?php echo e($old['company_website']); ?>" maxlength="255">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Contact Person *</label>
                                    <input type="text" name="contact_person" class="form-control" value="<?php echo e($old['contact_person']); ?>" required maxlength="120">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Designation</label>
                                    <input type="text" name="designation" class="form-control" placeholder="e.g. CSR Head / HR Lead" value="<?php echo e($old['designation']); ?>" maxlength="120">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Official Email *</label>
                                    <input type="email" name="email" class="form-control" value="<?php echo e($old['email']); ?>" required maxlength="150">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Phone Number *</label>
                                    <input type="tel" name="phone" class="form-control" value="<?php echo e($old['phone']); ?>" required maxlength="20">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">CSR Interest *</label>
                                    <select name="focus_area" class="form-select" required>
                                        <option value="" disabled <?php echo $old['focus_area'] === '' ? 'selected' : ''; ?>>Select CSR Interest</option>
                                        <?php foreach (['Healthcare', 'Education', 'Women Empowerment', 'Community Development', 'General CSR'] as $fa): ?>
                                            <option value="<?php echo e($fa); ?>" <?php echo $old['focus_area'] === $fa ? 'selected' : ''; ?>><?php echo e($fa); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Proposed Funding (Optional)</label>
                                    <input type="text" name="estimated_budget" class="form-control" placeholder="e.g. INR 5,00,000" value="<?php echo e($old['estimated_budget']); ?>" maxlength="80">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-bold">Project Selection (Optional)</label>
                                    <select name="project_id" class="form-select">
                                        <option value="">Any / General CSR Collaboration</option>
                                        <?php foreach ($projects as $pr): ?>
                                            <option value="<?php echo (int)$pr['id']; ?>" <?php echo ((string)$pr['id'] === $old['project_id']) ? 'selected' : ''; ?>>
                                                <?php echo e($pr['project_code'] . ' — ' . $pr['title'] . ' (' . $pr['focus_area'] . ')'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-bold">Message *</label>
                                    <textarea name="message" rows="4" class="form-control" required maxlength="1500"><?php echo e($old['message']); ?></textarea>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-pill btn-pill-primary w-100 py-3">
                                        Submit CSR Enquiry <i class="fa-solid fa-paper-plane ms-2"></i>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
