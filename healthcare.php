<?php
$pageTitle = "Healthcare | Bhavika Welfare Foundation";
$pageDescription = "Community healthcare outreach, pediatric medical aid coordination, and elderly care support in Haldwani, Uttarakhand.";
$activePage = "healthcare";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/components.php';

$healthProjects = db()->query("SELECT * FROM csr_projects WHERE focus_area IN ('Healthcare','Community Welfare') ORDER BY id ASC")->fetchAll();
?>

<?php render_page_header('Focus Pillar — Healthcare', 'Community <span class="text-gradient">Healthcare &amp; Medical Relief</span>', 'Delivering compassionate home-visit health assessments, post-surgical care support, and senior citizen wellness assistance.'); ?>

    <section class="section-padding bg-canvas">
        <div class="container">
            <div class="row g-5 align-items-center mb-5">
                <div class="col-lg-6" data-aos="fade-right">
                    <img src="images/medical_aid_home_visit_1.jpg" class="img-fluid w-100 rounded-4 shadow-lg" style="height: 400px; object-fit: cover; object-position: top center;" alt="Medical Relief Home Visit">
                </div>
                <div class="col-lg-6" data-aos="fade-left">
                    <span class="eyebrow-tag mb-2">Direct Field Relief</span>
                    <h2 class="fw-bold mb-3">Standing With Families During Medical Crises</h2>
                    <p class="text-muted lh-lg mb-4">
                        Underprivileged families in rural Uttarakhand often struggle to access specialized follow-up care, surgical consumables, and hygiene supplies. Our field team conducts direct home visits to document urgent pediatric and family health needs and mobilize support.
                    </p>
                    <ul class="list-unstyled d-flex flex-column gap-2 text-muted mb-4">
                        <li><i class="fa-solid fa-circle-check text-success me-2"></i> Home-visit patient assessment and family support</li>
                        <li><i class="fa-solid fa-circle-check text-success me-2"></i> Post-surgical dressing, stoma care supplies &amp; follow-up aid</li>
                        <li><i class="fa-solid fa-circle-check text-success me-2"></i> Vriddha Ashram elderly wellness &amp; nutrition visits</li>
                    </ul>
                    <a href="donate.php" class="btn btn-pill btn-pill-primary"><i class="fa-solid fa-heart me-2"></i> Support Medical Relief</a>
                </div>
            </div>

            <?php if (!empty($healthProjects)): ?>
                <div class="text-center mb-4 pt-3">
                    <span class="eyebrow-tag">Active Initiatives</span>
                    <h3 class="fw-bold">Healthcare &amp; Elderly Care Projects</h3>
                </div>
                <div class="row g-4">
                    <?php foreach ($healthProjects as $p): ?>
                        <div class="col-md-6" data-aos="fade-up">
                            <div class="card-corporate h-100 overflow-hidden d-flex flex-column flex-md-row">
                                <img src="<?php echo e($p['cover_image'] ?: 'images/Bhavika_office.jpg'); ?>" class="object-fit-cover" style="width: 100%; max-width: 220px; min-height: 200px; object-position: top center;" alt="<?php echo e($p['title']); ?>">
                                <div class="p-4">
                                    <span class="badge bg-success bg-opacity-10 text-success rounded-pill mb-2"><?php echo e($p['focus_area']); ?></span>
                                    <h4 class="h5 fw-bold mb-2"><?php echo e($p['title']); ?></h4>
                                    <p class="text-muted small mb-2"><?php echo e($p['summary']); ?></p>
                                    <small class="text-muted"><i class="fa-solid fa-location-dot text-success me-1"></i> <?php echo e($p['location']); ?></small>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

<?php render_cta_band('Help Us Reach More Families in Need', 'Your contribution funds medical supplies, diagnostic referrals, and elderly wellness drives.'); ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
