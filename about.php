<?php
$pageTitle = "About Us | Bhavika Welfare Foundation";
$pageDescription = "Learn about Bhavika Welfare Foundation, a Section 8 Non-Profit Company incorporated on 30 July 2026 in Haldwani, Uttarakhand.";
$activePage = "about";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/components.php';

$aboutHighlights = db()->query("SELECT * FROM gallery_items WHERE status = 'active' AND is_sensitive = 0 ORDER BY display_order ASC LIMIT 4")->fetchAll();
$directors = db()->query("SELECT * FROM directors WHERE status = 'active' ORDER BY display_order ASC")->fetchAll();
?>

<?php render_page_header('Our Organization', 'About <span class="text-gradient">Bhavika Welfare Foundation</span>', 'A Section 8 Non-Profit Company incorporated on 30 July 2026, committed to Healthcare, Education, Women Empowerment, and Community Welfare.'); ?>

    <section class="section-padding bg-canvas">
        <div class="container">
            <div class="row g-5 align-items-center">
                <div class="col-lg-6" data-aos="fade-right">
                    <span class="eyebrow-tag mb-3">Section 8 Company</span>
                    <h2 class="fw-bold mb-3">Healing Lives, Building Hope</h2>
                    <p class="text-muted lh-lg mb-4">
                        <strong>Bhavika Welfare Foundation</strong> was incorporated on <strong>30 July 2026</strong> as a Section 8 Company dedicated to charitable and social welfare objectives across Haldwani and rural Uttarakhand.
                    </p>
                    <p class="text-muted lh-lg mb-4">
                        Working under the leadership of Directors <strong>Babita Singh</strong> and <strong>Brij Mohan</strong> from our headquarters at <strong>Near Kali Chour Temple, Kathgodam Road, Haldwani, Uttarakhand, India</strong>, we operate community-driven programs in Healthcare, Education, Women Empowerment, and Elderly Care.
                    </p>
                    <div class="card-corporate p-4 bg-white">
                        <h5 class="fw-bold h6 text-success text-uppercase mb-3">Verified Statutory Profile</h5>
                        <div class="row g-2 small">
                            <div class="col-sm-6"><strong>Legal Structure:</strong> Section 8 Company</div>
                            <div class="col-sm-6"><strong>Incorporation Date:</strong> 30 July 2026</div>
                            <div class="col-sm-6"><strong>CIN:</strong> <?php echo e(get_setting('cin_number', 'U88900UT2026NPL021986')); ?></div>
                            <div class="col-sm-6"><strong>Registration No.:</strong> <?php echo e(get_setting('registration_no', '021986')); ?></div>
                            <div class="col-sm-6"><strong>Section 8 Licence:</strong> <?php echo e(get_setting('section8_licence_no', '189318')); ?></div>
                            <div class="col-sm-6"><strong>NGO Darpan ID:</strong> <?php echo e(get_setting('darpan_id', 'UK/2026/1165289')); ?></div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6" data-aos="fade-left">
                    <img src="images/foundation_team_group.jpg" class="img-fluid w-100 rounded-4 shadow-lg" style="height: 440px; object-fit: cover; object-position: center top;" alt="Bhavika Welfare Foundation Team">
                </div>
            </div>
        </div>
    </section>

    <section class="section-padding bg-white border-top">
        <div class="container">
            <div class="text-center mb-5" data-aos="fade-up">
                <span class="eyebrow-tag">Governance</span>
                <h2 class="fw-bold">Board of Directors</h2>
            </div>
            <div class="row g-4 justify-content-center">
                <?php foreach ($directors as $dir): ?>
                    <div class="col-md-5" data-aos="fade-up">
                        <div class="card-corporate p-4 h-100 text-center">
                            <img src="<?php echo e($dir['photo_path'] ?: 'images/logo.jpg'); ?>" class="rounded-circle mx-auto mb-3 shadow-sm" style="width: 130px; height: 130px; object-fit: cover; object-position: top center;" alt="<?php echo e($dir['full_name']); ?>">
                            <h4 class="fw-bold h5 mb-1"><?php echo e($dir['full_name']); ?></h4>
                            <p class="text-success small fw-bold text-uppercase mb-3"><?php echo e($dir['designation']); ?></p>
                            <p class="text-muted small mb-0"><?php echo e($dir['bio']); ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="text-center mt-4">
                <a href="team.php" class="btn btn-pill btn-pill-primary">View Board of Directors <i class="fa-solid fa-arrow-right ms-2"></i></a>
            </div>
        </div>
    </section>

    <section class="section-padding bg-canvas border-top">
        <div class="container">
            <div class="text-center mb-5" data-aos="fade-up">
                <span class="eyebrow-tag">On The Ground</span>
                <h2 class="fw-bold">Fieldwork &amp; Community Moments</h2>
            </div>
            <div class="row g-4">
                <?php foreach ($aboutHighlights as $h): ?>
                    <div class="col-sm-6 col-lg-3" data-aos="fade-up">
                        <a href="gallery.php" class="text-decoration-none d-block h-100">
                            <div class="card-corporate h-100 overflow-hidden">
                                <img src="<?php echo e($h['image_path']); ?>" class="w-100 object-fit-cover" style="height: 210px; object-position: top center;" alt="<?php echo e($h['title']); ?>" loading="lazy">
                                <div class="p-3 text-center">
                                    <h5 class="fw-bold h6 text-dark mb-1"><?php echo e($h['title']); ?></h5>
                                    <p class="text-muted small mb-0"><?php echo e($h['caption']); ?></p>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

<?php render_cta_band(); ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
