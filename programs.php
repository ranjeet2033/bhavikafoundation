<?php
$pageTitle = "Our Work | Bhavika Welfare Foundation";
$pageDescription = "Explore Bhavika Welfare Foundation programs across Healthcare, Education, Women Empowerment, Elderly Care, and Community Welfare.";
$activePage = "programs";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/components.php';
?>

<?php render_page_header('Impact Areas', 'Our <span class="text-gradient">Work &amp; Initiatives</span>', 'Dedicated to Healthcare, Education, Women Empowerment, Community Welfare, and Emergency Relief across Haldwani and Uttarakhand.'); ?>

    <section class="section-padding bg-canvas">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-6 col-lg-4" data-aos="fade-up">
                    <div class="card-corporate p-4 p-lg-5 h-100 border-top border-4 border-success d-flex flex-column justify-content-between">
                        <div>
                            <i class="fa-solid fa-heart-pulse text-success fs-1 mb-3"></i>
                            <h3 class="h4 fw-bold mb-3">Healthcare</h3>
                            <p class="text-muted lh-lg mb-4">Home-visit medical assessments, child surgical and post-operative care coordination, and rural health awareness.</p>
                        </div>
                        <a href="healthcare.php" class="btn btn-pill btn-pill-primary btn-sm align-self-start">View Healthcare <i class="fa-solid fa-arrow-right ms-1"></i></a>
                    </div>
                </div>

                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="card-corporate p-4 p-lg-5 h-100 border-top border-4 border-success d-flex flex-column justify-content-between">
                        <div>
                            <i class="fa-solid fa-book-open text-success fs-1 mb-3"></i>
                            <h3 class="h4 fw-bold mb-3">Education</h3>
                            <p class="text-muted lh-lg mb-4">Foundational learning support, student kits, youth mentorship, and digital literacy awareness for underserved learners.</p>
                        </div>
                        <a href="education.php" class="btn btn-pill btn-pill-primary btn-sm align-self-start">View Education <i class="fa-solid fa-arrow-right ms-1"></i></a>
                    </div>
                </div>

                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="card-corporate p-4 p-lg-5 h-100 border-top border-4 border-success d-flex flex-column justify-content-between">
                        <div>
                            <i class="fa-solid fa-venus text-success fs-1 mb-3"></i>
                            <h3 class="h4 fw-bold mb-3">Women Empowerment</h3>
                            <p class="text-muted lh-lg mb-4">Vocational skill development, self-help group orientation, and pathways to sustainable self-employment.</p>
                        </div>
                        <a href="women-empowerment.php" class="btn btn-pill btn-pill-primary btn-sm align-self-start">View Women Empowerment <i class="fa-solid fa-arrow-right ms-1"></i></a>
                    </div>
                </div>

                <div class="col-md-6 col-lg-4" data-aos="fade-up">
                    <div class="card-corporate p-4 p-lg-5 h-100 border-top border-4 border-success d-flex flex-column justify-content-between">
                        <div>
                            <i class="fa-solid fa-hands-holding-child text-success fs-1 mb-3"></i>
                            <h3 class="h4 fw-bold mb-3">Elderly Care (Vriddha Ashram)</h3>
                            <p class="text-muted lh-lg mb-4">Regular visits to old-age homes with warm shawls, refreshments, health support, and companionship.</p>
                        </div>
                        <a href="projects.php" class="btn btn-pill btn-pill-outline btn-sm align-self-start">See Field Projects <i class="fa-solid fa-arrow-right ms-1"></i></a>
                    </div>
                </div>

                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="card-corporate p-4 p-lg-5 h-100 border-top border-4 border-success d-flex flex-column justify-content-between">
                        <div>
                            <i class="fa-solid fa-leaf text-success fs-1 mb-3"></i>
                            <h3 class="h4 fw-bold mb-3">Environment &amp; Community</h3>
                            <p class="text-muted lh-lg mb-4">Cleanliness awareness, tree plantation drives, and sustainable community welfare campaigns in Uttarakhand.</p>
                        </div>
                        <a href="projects.php" class="btn btn-pill btn-pill-outline btn-sm align-self-start">See Field Projects <i class="fa-solid fa-arrow-right ms-1"></i></a>
                    </div>
                </div>

                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="card-corporate p-4 p-lg-5 h-100 border-top border-4 border-success d-flex flex-column justify-content-between">
                        <div>
                            <i class="fa-solid fa-handshake-angle text-success fs-1 mb-3"></i>
                            <h3 class="h4 fw-bold mb-3">Emergency &amp; Relief Aid</h3>
                            <p class="text-muted lh-lg mb-4">Immediate humanitarian support, winter warmth drives, and essential relief assistance during crises.</p>
                        </div>
                        <a href="donate.php" class="btn btn-pill btn-pill-accent btn-sm align-self-start">Support Relief Work <i class="fa-solid fa-heart ms-1"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </section>

<?php render_cta_band(); ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
