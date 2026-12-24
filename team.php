<?php
$pageTitle = "Board of Directors | Bhavika Welfare Foundation";
$pageDescription = "Meet the Board of Directors of Bhavika Welfare Foundation: Babita Singh and Brij Mohan.";
$activePage = "team";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/components.php';

$directors = db()->query("SELECT * FROM directors WHERE status = 'active' ORDER BY display_order ASC, id ASC")->fetchAll();
?>

<?php render_page_header('Leadership & Governance', 'Board of <span class="text-gradient">Directors</span>', 'Bhavika Welfare Foundation is governed by its Board of Directors, committed to transparent Section 8 compliance and grassroots community service.'); ?>

    <section class="section-padding bg-canvas">
        <div class="container">
            <div class="row g-4 g-lg-5 justify-content-center">
                <?php foreach ($directors as $idx => $dir): ?>
                    <div class="col-12 col-md-6 col-lg-5" data-aos="fade-up" data-aos-delay="<?php echo ($idx + 1) * 100; ?>">
                        <div class="card-corporate h-100 overflow-hidden d-flex flex-column">
                            <div class="position-relative">
                                <img src="<?php echo e($dir['photo_path'] ?: 'images/logo.jpg'); ?>" class="w-100 object-fit-cover" style="height: 380px; object-position: top center;" alt="<?php echo e($dir['full_name']); ?>">
                                <span class="badge bg-success position-absolute top-0 end-0 m-3 px-3 py-2 rounded-pill fw-bold shadow-sm">
                                    <?php echo e(strtoupper($dir['designation'])); ?>
                                </span>
                            </div>
                            <div class="p-4 text-center d-flex flex-column flex-grow-1 justify-content-between">
                                <div>
                                    <h3 class="fw-bold h4 mb-1"><?php echo e($dir['full_name']); ?></h3>
                                    <p class="text-success small fw-bold text-uppercase mb-2"><?php echo e($dir['designation']); ?> — Bhavika Welfare Foundation</p>
                                    <?php if (!empty($dir['appointment_date'])): ?>
                                        <p class="small text-muted mb-3">Appointed: <?php echo e(date('d M Y', strtotime($dir['appointment_date']))); ?></p>
                                    <?php endif; ?>
                                    <p class="text-muted small lh-lg mb-4"><?php echo e($dir['bio']); ?></p>
                                </div>
                                <div class="pt-3 border-top d-flex justify-content-center gap-2">
                                    <a href="contact.php" class="btn btn-sm btn-pill btn-pill-primary px-4"><i class="fa-solid fa-envelope me-1"></i> Contact Office</a>
                                    <a href="company-documents.php" class="btn btn-sm btn-pill btn-pill-outline px-3"><i class="fa-solid fa-file-shield me-1"></i> Governance</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="section-padding bg-white border-top">
        <div class="container">
            <div class="row g-4 justify-content-center">
                <div class="col-md-4" data-aos="fade-up">
                    <div class="card-corporate p-4 text-center h-100">
                        <i class="fa-solid fa-building-columns text-success fs-2 mb-3"></i>
                        <h4 class="h5 fw-bold mb-2">Section 8 Legal Status</h4>
                        <p class="text-muted small mb-0">Incorporated on 30 July 2026 under CIN <?php echo e(get_setting('cin_number', 'U88900UT2026NPL021986')); ?> and Section 8 Licence <?php echo e(get_setting('section8_licence_no', '189318')); ?>.</p>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="card-corporate p-4 text-center h-100">
                        <i class="fa-solid fa-qrcode text-success fs-2 mb-3"></i>
                        <h4 class="h5 fw-bold mb-2">Verifiable Credentials</h4>
                        <p class="text-muted small mb-0">All official foundation ID cards, offer letters, and certificates carry QR verification tokens.</p>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="card-corporate p-4 text-center h-100">
                        <i class="fa-solid fa-hands-holding-heart text-success fs-2 mb-3"></i>
                        <h4 class="h5 fw-bold mb-2">Community First</h4>
                        <p class="text-muted small mb-0">Direct leadership involvement in field medical aid, elderly care, and women empowerment drives.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

<?php render_cta_band(); ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
