<?php
$pageTitle = "CSR & Funding | Bhavika Welfare Foundation";
$pageDescription = "Corporate Social Responsibility funding overview, Section 8 compliance profile, and transparent fund utilization framework.";
$activePage = "csr-funding";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/components.php';

$projects = db()->query("SELECT * FROM csr_projects ORDER BY id ASC")->fetchAll();
$proposals = db()->query("SELECT id, proposal_code, title, version_label, funding_requirement FROM csr_proposals WHERE is_public = 1 AND status = 'active' ORDER BY id DESC")->fetchAll();
?>

<?php render_page_header('Institutional Funding', 'CSR &amp; <span class="text-gradient">Funding Framework</span>', 'Partnering with responsible enterprises and donors to deliver transparent, verifiable social impact under our Section 8 Company framework.'); ?>

    <section class="section-padding bg-canvas">
        <div class="container">
            <div class="row g-4 mb-5">
                <div class="col-lg-6" data-aos="fade-up">
                    <div class="card-corporate p-4 p-lg-5 h-100">
                        <span class="eyebrow-tag mb-3">Compliance Readiness</span>
                        <h2 class="h3 fw-bold mb-3">Section 8 Corporate Governance</h2>
                        <p class="text-muted lh-lg mb-4">
                            Bhavika Welfare Foundation is incorporated as a Section 8 non-profit company (30 July 2026), maintaining statutory books, documented project milestones, and verifiable records for institutional funding partners.
                        </p>
                        <ul class="list-unstyled d-flex flex-column gap-2 small text-dark mb-0">
                            <li><i class="fa-solid fa-check-circle text-success me-2"></i> <strong>CIN:</strong> <?php echo e(get_setting('cin_number', 'U88900UT2026NPL021986')); ?></li>
                            <li><i class="fa-solid fa-check-circle text-success me-2"></i> <strong>Section 8 Licence No.:</strong> <?php echo e(get_setting('section8_licence_no', '189318')); ?></li>
                            <li><i class="fa-solid fa-check-circle text-success me-2"></i> <strong>PAN / TAN:</strong> <?php echo e(get_setting('pan_number', 'AAPCB0009E')); ?> / <?php echo e(get_setting('tan_number', 'MRTB1083F')); ?></li>
                            <li><i class="fa-solid fa-check-circle text-success me-2"></i> <strong>NGO Darpan ID:</strong> <?php echo e(get_setting('darpan_id', 'UK/2026/1165289')); ?></li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-6" data-aos="fade-up" data-aos-delay="150">
                    <div class="card-corporate p-4 p-lg-5 h-100">
                        <span class="eyebrow-tag mb-3">Funding Priorities</span>
                        <h2 class="h3 fw-bold mb-3">Where CSR &amp; Donor Funds Go</h2>
                        <div class="d-flex flex-column gap-3">
                            <div class="p-3 rounded-3 bg-canvas border">
                                <strong class="text-success d-block">1. Healthcare &amp; Pediatric Relief</strong>
                                <span class="small text-muted">Post-surgical care supplies, home-visit follow-ups, and elderly wellness drives.</span>
                            </div>
                            <div class="p-3 rounded-3 bg-canvas border">
                                <strong class="text-success d-block">2. Education &amp; Youth Skills</strong>
                                <span class="small text-muted">Foundational learning support, educational materials, and digital literacy guidance.</span>
                            </div>
                            <div class="p-3 rounded-3 bg-canvas border">
                                <strong class="text-success d-block">3. Women Empowerment</strong>
                                <span class="small text-muted">Vocational training cohorts and self-employment orientation for rural women.</span>
                            </div>
                        </div>
                        <div class="mt-4 d-flex flex-wrap gap-2">
                            <a href="csr-partnership.php" class="btn btn-pill btn-pill-primary">Propose CSR Partnership</a>
                            <a href="company-documents.php" class="btn btn-pill btn-pill-outline">View Documents</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-center mb-4">
                <span class="eyebrow-tag">Fundable Initiatives</span>
                <h3 class="fw-bold">Registered Foundation Projects</h3>
            </div>
            <div class="row g-4">
                <?php foreach ($projects as $p): ?>
                    <div class="col-md-6 col-lg-3">
                        <div class="card-corporate p-4 h-100">
                            <span class="badge bg-success bg-opacity-10 text-success rounded-pill mb-2"><?php echo e($p['focus_area']); ?></span>
                            <h5 class="fw-bold h6 mb-2"><?php echo e($p['title']); ?></h5>
                            <p class="small text-muted mb-3"><?php echo e($p['summary']); ?></p>
                            <small class="text-muted fw-semibold"><i class="fa-solid fa-tag text-success me-1"></i> <?php echo e($p['project_code']); ?></small>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

<?php render_cta_band(); ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
