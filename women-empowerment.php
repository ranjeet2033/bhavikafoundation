<?php
$pageTitle = "Women Empowerment | Bhavika Welfare Foundation";
$pageDescription = "Promoting women's skill development, self-reliance, and community leadership in Uttarakhand.";
$activePage = "women-empowerment";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/components.php';
?>

<?php render_page_header('Focus Pillar — Women Empowerment', '<span class="text-gradient">Women Empowerment</span> &amp; Self-Reliance', 'Equipping rural and urban women with practical skills, confidence, and pathways to sustainable household livelihoods.'); ?>

    <section class="section-padding bg-canvas">
        <div class="container">
            <div class="row g-5 align-items-center mb-5">
                <div class="col-lg-6" data-aos="fade-right">
                    <img src="images/foundation_welcome_bouquet.jpg" class="img-fluid w-100 rounded-4 shadow-lg" style="height: 390px; object-fit: cover; object-position: center 20%;" alt="Women Empowerment Leadership">
                </div>
                <div class="col-lg-6" data-aos="fade-left">
                    <span class="eyebrow-tag mb-2">Dignity &amp; Livelihoods</span>
                    <h2 class="fw-bold mb-3">Enabling Financial &amp; Social Independence</h2>
                    <p class="text-muted lh-lg mb-4">
                        Under the direction of Babita Singh, Bhavika Welfare Foundation prioritizes practical vocational guidance, community self-help orientation, and entrepreneurship awareness so women can build sustainable livelihoods with dignity.
                    </p>
                    <div class="row g-3 mb-4">
                        <div class="col-sm-6">
                            <div class="card-corporate p-3 h-100">
                                <h5 class="h6 fw-bold text-success mb-1"><i class="fa-solid fa-scissors me-2"></i>Vocational Skills</h5>
                                <p class="small text-muted mb-0">Hands-on training tracks in tailoring, craft production, and local micro-enterprises.</p>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="card-corporate p-3 h-100">
                                <h5 class="h6 fw-bold text-success mb-1"><i class="fa-solid fa-users me-2"></i>Self-Help Orientation</h5>
                                <p class="small text-muted mb-0">Financial literacy, collective savings awareness, and government welfare scheme guidance.</p>
                            </div>
                        </div>
                    </div>
                    <a href="csr-partnership.php" class="btn btn-pill btn-pill-primary"><i class="fa-solid fa-handshake me-2"></i> Sponsor Skill Programs</a>
                </div>
            </div>
        </div>
    </section>

<?php render_cta_band('Invest in Women-Led Community Growth', 'Support skill training cohorts and self-employment kits across Haldwani and nearby villages.'); ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
