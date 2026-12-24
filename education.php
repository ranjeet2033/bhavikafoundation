<?php
$pageTitle = "Education | Bhavika Welfare Foundation";
$pageDescription = "Supporting foundational education, youth guidance, and digital literacy across Haldwani and rural Uttarakhand.";
$activePage = "education";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/components.php';
?>

<?php render_page_header('Focus Pillar — Education', 'Rural <span class="text-gradient">Education &amp; Youth Guidance</span>', 'Connecting children and young learners with foundational learning resources, mentoring, and practical digital literacy.'); ?>

    <section class="section-padding bg-canvas">
        <div class="container">
            <div class="row g-5 align-items-center mb-5">
                <div class="col-lg-6" data-aos="fade-right">
                    <img src="images/foundation_ribbon_cutting.jpg" class="img-fluid w-100 rounded-4 shadow-lg" style="height: 390px; object-fit: cover; object-position: center 20%;" alt="Education and Community Center">
                </div>
                <div class="col-lg-6" data-aos="fade-left">
                    <span class="eyebrow-tag mb-2">Learning Pathways</span>
                    <h2 class="fw-bold mb-3">Building Strong Foundations for Youth</h2>
                    <p class="text-muted lh-lg mb-4">
                        Access to consistent learning support and digital readiness shapes long-term opportunity. Our Haldwani welfare hub coordinates community study guidance, educational kit support, and youth career awareness sessions.
                    </p>
                    <div class="row g-3 mb-4">
                        <div class="col-sm-6">
                            <div class="card-corporate p-3 h-100">
                                <h5 class="h6 fw-bold text-success mb-1"><i class="fa-solid fa-book me-2"></i>Foundational Support</h5>
                                <p class="small text-muted mb-0">Guidance and study materials for children from economically disadvantaged households.</p>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="card-corporate p-3 h-100">
                                <h5 class="h6 fw-bold text-success mb-1"><i class="fa-solid fa-laptop me-2"></i>Digital Awareness</h5>
                                <p class="small text-muted mb-0">Introducing basic computer literacy and safe digital skills for rural youth.</p>
                            </div>
                        </div>
                    </div>
                    <a href="volunteer.php" class="btn btn-pill btn-pill-primary"><i class="fa-solid fa-chalkboard-user me-2"></i> Volunteer as Mentor</a>
                </div>
            </div>
        </div>
    </section>

<?php render_cta_band('Empower Young Minds Through Education', 'Partner with us as a CSR sponsor, volunteer educator, or donor.'); ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
