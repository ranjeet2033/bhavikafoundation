<?php
$pageTitle = "Bhavika Welfare Foundation | Healing Lives, Building Hope";
$pageDescription = "Bhavika Welfare Foundation is a registered Section 8 Non-Profit Company (incorporated 30 July 2026) in Haldwani, Uttarakhand working in Healthcare, Education, Women Empowerment, and Community Welfare.";
$activePage = "home";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/components.php';

$pdo = db();
$verifiedStats = get_verified_stats();
$featuredProjects = $pdo->query("SELECT * FROM csr_projects WHERE is_featured = 1 ORDER BY id ASC LIMIT 4")->fetchAll();
$latestNews = $pdo->query("SELECT * FROM news_updates WHERE status = 'published' ORDER BY event_date DESC, id DESC LIMIT 3")->fetchAll();
$homeGallery = $pdo->query("SELECT * FROM gallery_items WHERE status = 'active' AND is_sensitive = 0 ORDER BY display_order ASC, id ASC LIMIT 8")->fetchAll();
$directors = $pdo->query("SELECT * FROM directors WHERE status = 'active' ORDER BY display_order ASC, id ASC")->fetchAll();

// Handle Homepage Quick Contact Form
$homeContactFeedback = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_type'] ?? '') === 'home_contact') {
    if (!verify_csrf()) {
        $homeContactFeedback = ['type' => 'danger', 'msg' => 'Security token expired. Please try again.'];
    } else {
        $fn = clean_str($_POST['first_name'] ?? '', 80);
        $ln = clean_str($_POST['last_name'] ?? '', 80);
        $em = strtolower(clean_str($_POST['email'] ?? '', 150));
        $ph = clean_str($_POST['phone'] ?? '', 30);
        $sub = clean_str($_POST['subject'] ?? 'General Inquiry', 120);
        $msg = clean_str($_POST['message'] ?? '', 2000);

        if ($fn === '' || $ln === '' || !valid_email($em) || !valid_phone($ph) || $msg === '') {
            $homeContactFeedback = ['type' => 'danger', 'msg' => 'Please enter valid name, email, 10+ digit phone number, and message.'];
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO contact_inquiries (first_name, last_name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$fn, $ln, $em, $ph, $sub, $msg]);
            $homeContactFeedback = ['type' => 'success', 'msg' => 'Thank you! Your inquiry has been received by our Haldwani office.'];
        }
    }
}
?>

    <!-- 1. Hero Banner with Professional CTA -->
    <div id="heroCarousel" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="5500">
        <div class="carousel-indicators">
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Slide 1"></button>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="1" aria-label="Slide 2"></button>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="2" aria-label="Slide 3"></button>
        </div>
        <div class="carousel-inner">
            <div class="carousel-item active">
                <div class="carousel-img-wrap" style="background-image: linear-gradient(180deg, rgba(6, 26, 16, 0.42) 0%, rgba(10, 46, 26, 0.62) 100%), url('images/foundation_team_group.jpg'); background-position: center 12%;"></div>
                <div class="carousel-caption-custom container">
                    <div class="row w-100 justify-content-center">
                        <div class="col-lg-10 col-xl-8 text-center" data-aos="fade-up">
                            <span class="badge bg-light text-success rounded-pill px-4 py-2 mb-3 fw-bold text-uppercase shadow-sm">
                                <i class="fa-solid fa-leaf me-2"></i> Section 8 Non-Profit Company | Est. 30 July 2026
                            </span>
                            <h1 class="display-4 text-white fw-extrabold mb-3 font-heading">Healing Lives, Building Hope</h1>
                            <p class="lead text-light-50 mb-4 fs-5">
                                Bhavika Welfare Foundation drives accountable grassroots impact in Healthcare, Education, Women Empowerment, and Community Welfare from Haldwani, Uttarakhand.
                            </p>
                            <div class="d-flex flex-wrap justify-content-center gap-3">
                                <a href="donate.php" class="btn btn-pill btn-pill-accent btn-lg shadow-lg"><i class="fa-solid fa-heart me-2"></i> Donate Now</a>
                                <a href="programs.php" class="btn btn-pill btn-pill-outline-light btn-lg"><i class="fa-solid fa-compass me-2"></i> Explore Our Work</a>
                                <a href="csr-partnership.php" class="btn btn-pill btn-pill-outline-light btn-lg"><i class="fa-solid fa-handshake me-2"></i> CSR Partnership</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="carousel-item">
                <div class="carousel-img-wrap" style="background-image: linear-gradient(180deg, rgba(6, 26, 16, 0.48) 0%, rgba(10, 46, 26, 0.68) 100%), url('images/vriddha_ashram_gathering.jpg'); background-position: center center;"></div>
                <div class="carousel-caption-custom container">
                    <div class="row w-100 justify-content-center">
                        <div class="col-lg-10 col-xl-8 text-center">
                            <span class="badge bg-light text-success rounded-pill px-4 py-2 mb-3 fw-bold text-uppercase shadow-sm">
                                <i class="fa-solid fa-heart-pulse me-2"></i> Healthcare &amp; Elderly Care
                            </span>
                            <h2 class="display-4 text-white fw-extrabold mb-3 font-heading">Compassionate Medical &amp; Elder Support</h2>
                            <p class="lead text-light-50 mb-4 fs-5">
                                Direct home-visit medical relief for vulnerable children and dignified support drives at Vriddha Ashram centers.
                            </p>
                            <div class="d-flex flex-wrap justify-content-center gap-3">
                                <a href="healthcare.php" class="btn btn-pill btn-pill-accent btn-lg"><i class="fa-solid fa-stethoscope me-2"></i> Healthcare Programs</a>
                                <a href="donate.php" class="btn btn-pill btn-pill-outline-light btn-lg"><i class="fa-solid fa-hand-holding-heart me-2"></i> Support a Cause</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="carousel-item">
                <div class="carousel-img-wrap" style="background-image: linear-gradient(180deg, rgba(6, 26, 16, 0.42) 0%, rgba(10, 46, 26, 0.62) 100%), url('images/foundation_ribbon_cutting.jpg'); background-position: center 12%;"></div>
                <div class="carousel-caption-custom container">
                    <div class="row w-100 justify-content-center">
                        <div class="col-lg-10 col-xl-8 text-center">
                            <span class="badge bg-light text-success rounded-pill px-4 py-2 mb-3 fw-bold text-uppercase shadow-sm">
                                <i class="fa-solid fa-venus me-2"></i> Education &amp; Women Empowerment
                            </span>
                            <h2 class="display-4 text-white fw-extrabold mb-3 font-heading">Empowering Women &amp; Youth for Self-Reliance</h2>
                            <p class="lead text-light-50 mb-4 fs-5">
                                Building sustainable livelihoods, vocational skills, and educational pathways across communities in Uttarakhand.
                            </p>
                            <div class="d-flex flex-wrap justify-content-center gap-3">
                                <a href="women-empowerment.php" class="btn btn-pill btn-pill-accent btn-lg"><i class="fa-solid fa-award me-2"></i> Women Empowerment</a>
                                <a href="education.php" class="btn btn-pill btn-pill-outline-light btn-lg"><i class="fa-solid fa-book-open me-2"></i> Education Initiatives</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Previous</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Next</span>
        </button>
    </div>

    <!-- Verified Statutory Strip -->
    <div class="bg-forest-dark text-white py-3 border-top border-bottom border-light border-opacity-10">
        <div class="container">
            <div class="row g-3 text-center align-items-center">
                <div class="col-6 col-md-3">
                    <small class="fw-bold d-block"><i class="fa-solid fa-building-columns text-accent-green me-2"></i>Section 8 Company</small>
                </div>
                <div class="col-6 col-md-3">
                    <small class="fw-bold d-block"><i class="fa-regular fa-calendar-check text-accent-green me-2"></i>Inc.: 30 July 2026</small>
                </div>
                <div class="col-6 col-md-3">
                    <small class="fw-bold d-block"><i class="fa-solid fa-file-shield text-accent-green me-2"></i>CIN: <?php echo e(get_setting('cin_number', 'U88900UT2026NPL021986')); ?></small>
                </div>
                <div class="col-6 col-md-3">
                    <small class="fw-bold d-block"><i class="fa-solid fa-shield-check text-accent-green me-2"></i>DARPAN: <?php echo e(get_setting('darpan_id', 'UK/2026/1165289')); ?></small>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. About Foundation -->
    <section class="section-padding bg-white">
        <div class="container">
            <div class="row g-4 g-lg-5 align-items-center">
                <div class="col-lg-6 order-2 order-lg-1" data-aos="fade-right">
                    <span class="eyebrow-tag mb-2">About Foundation</span>
                    <h2 class="fw-bold mb-2">Bhavika Welfare Foundation</h2>
                    <p class="text-success fw-semibold small mb-3"><i class="fa-solid fa-shield-check me-1"></i> Section 8 Non-Profit Company &bull; Incorporated 30 July 2026</p>
                    <p class="text-muted lh-lg mb-4">
                        Guided by our motto <strong>&ldquo;HEALING LIVES, BUILDING HOPE&rdquo;</strong>, Bhavika Welfare Foundation operates from Haldwani, Uttarakhand under Directors <strong>Babita Singh</strong> and <strong>Brij Mohan</strong>. We focus on transparent, community-led programs in Healthcare, Education, Women Empowerment, and Elderly &amp; Social Welfare.
                    </p>
                    <div class="row g-3 mb-4">
                        <div class="col-12 col-sm-6">
                            <div class="p-3 rounded-4 bg-canvas border border-start border-3 border-success h-100 d-flex align-items-start gap-2">
                                <span class="rounded-3 bg-success bg-opacity-10 text-success p-2 flex-shrink-0"><i class="fa-solid fa-location-dot"></i></span>
                                <div>
                                    <small class="text-muted text-uppercase fw-bold d-block mb-1" style="font-size:0.7rem;">Head Office</small>
                                    <span class="small fw-semibold text-dark">Near Kali Chour Temple, Kathgodam Road, Haldwani, Uttarakhand</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <div class="p-3 rounded-4 bg-canvas border border-start border-3 border-success h-100 d-flex align-items-start gap-2">
                                <span class="rounded-3 bg-success bg-opacity-10 text-success p-2 flex-shrink-0"><i class="fa-solid fa-certificate"></i></span>
                                <div>
                                    <small class="text-muted text-uppercase fw-bold d-block mb-1" style="font-size:0.7rem;">Registration</small>
                                    <span class="small fw-semibold text-dark">Licence No. <?php echo e(get_setting('section8_licence_no', '189318')); ?> &bull; Reg. No. <?php echo e(get_setting('registration_no', '021986')); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex flex-column flex-sm-row gap-2 gap-sm-3">
                        <a href="about.php" class="btn btn-pill btn-pill-primary"><i class="fa-solid fa-arrow-right me-2"></i> Read Our Story</a>
                        <a href="company-documents.php" class="btn btn-pill btn-pill-outline"><i class="fa-solid fa-folder-open me-2"></i> Company Documents</a>
                    </div>
                </div>
                <div class="col-lg-6 order-1 order-lg-2" data-aos="fade-left">
                    <div class="position-relative about-media-card">
                        <img src="images/Bhavika_office.jpg" class="img-fluid w-100 rounded-4 shadow-lg about-office-img" alt="Bhavika Welfare Foundation Office Haldwani">
                        <div class="bg-white p-3 rounded-4 shadow about-gov-badge border-start border-4 border-success">
                            <div class="small fw-bold text-success text-uppercase" style="font-size:0.7rem;letter-spacing:0.05em;">Transparent Governance</div>
                            <div class="fw-bold text-dark small">Board: Babita Singh &amp; Brij Mohan</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. Vision and Mission -->
    <section class="section-padding bg-canvas border-top border-bottom">
        <div class="container">
            <div class="text-center mb-5" data-aos="fade-up">
                <span class="eyebrow-tag">Purpose &amp; Direction</span>
                <h2 class="fw-bold">Our Vision &amp; Mission</h2>
            </div>
            <div class="row g-4">
                <div class="col-lg-6" data-aos="fade-up" data-aos-delay="100">
                    <div class="card-corporate p-4 p-lg-5 h-100 border-top border-4 border-success">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="rounded-circle bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center" style="width:54px;height:54px;">
                                <i class="fa-solid fa-eye fs-4"></i>
                            </div>
                            <h3 class="h4 fw-bold mb-0">Our Vision</h3>
                        </div>
                        <p class="text-muted lh-lg mb-0">
                            To nurture resilient, self-reliant, and healthy communities across Uttarakhand where every family has dignified access to medical care, education, and sustainable livelihood opportunities.
                        </p>
                    </div>
                </div>
                <div class="col-lg-6" data-aos="fade-up" data-aos-delay="200">
                    <div class="card-corporate p-4 p-lg-5 h-100 border-top border-4 border-success">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="rounded-circle bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center" style="width:54px;height:54px;">
                                <i class="fa-solid fa-bullseye fs-4"></i>
                            </div>
                            <h3 class="h4 fw-bold mb-0">Our Mission</h3>
                        </div>
                        <p class="text-muted lh-lg mb-0">
                            To deliver direct grassroots support in healthcare relief, foundational learning, women's vocational empowerment, and elderly care through accountable Section 8 governance and community partnerships.
                        </p>
                    </div>
                </div>
            </div>
            <div class="text-center mt-4">
                <a href="vision-mission.php" class="btn btn-pill btn-pill-outline">Explore Vision &amp; Mission <i class="fa-solid fa-arrow-right ms-2"></i></a>
            </div>
        </div>
    </section>

    <!-- 4. Our Initiatives -->
    <section class="section-padding bg-white">
        <div class="container">
            <div class="text-center mb-5" data-aos="fade-up">
                <span class="eyebrow-tag">Our Initiatives</span>
                <h2 class="fw-bold">Core Pillars of Social Impact</h2>
                <p class="text-muted mx-auto mt-2" style="max-width: 640px;">Focused grassroots interventions designed around community needs in Uttarakhand.</p>
            </div>
            <div class="row g-3 g-md-4">
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="card-corporate p-4 h-100 border-top border-4 border-success d-flex flex-column justify-content-between">
                        <div>
                            <div class="rounded-4 bg-success bg-opacity-10 text-success d-inline-flex align-items-center justify-content-center mb-3" style="width:52px;height:52px;">
                                <i class="fa-solid fa-heart-pulse fs-4"></i>
                            </div>
                            <h4 class="h5 fw-bold mb-2">Healthcare &amp; Medical Relief</h4>
                            <p class="text-muted small mb-3 lh-base">Home-visit medical assessments, child surgical/stoma care support, and community health outreach.</p>
                        </div>
                        <a href="healthcare.php" class="text-success fw-bold small text-decoration-none">Learn more <i class="fa-solid fa-arrow-right ms-1"></i></a>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="card-corporate p-4 h-100 border-top border-4 border-primary d-flex flex-column justify-content-between">
                        <div>
                            <div class="rounded-4 bg-primary bg-opacity-10 text-primary d-inline-flex align-items-center justify-content-center mb-3" style="width:52px;height:52px;">
                                <i class="fa-solid fa-graduation-cap fs-4"></i>
                            </div>
                            <h4 class="h5 fw-bold mb-2">Education &amp; Digital Literacy</h4>
                            <p class="text-muted small mb-3 lh-base">Learning kits, mentorship, and foundational digital awareness for children and rural youth.</p>
                        </div>
                        <a href="education.php" class="text-primary fw-bold small text-decoration-none">Learn more <i class="fa-solid fa-arrow-right ms-1"></i></a>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="300">
                    <div class="card-corporate p-4 h-100 border-top border-4 border-warning d-flex flex-column justify-content-between">
                        <div>
                            <div class="rounded-4 bg-warning bg-opacity-10 text-warning d-inline-flex align-items-center justify-content-center mb-3" style="width:52px;height:52px;">
                                <i class="fa-solid fa-venus fs-4"></i>
                            </div>
                            <h4 class="h5 fw-bold mb-2">Women Empowerment</h4>
                            <p class="text-muted small mb-3 lh-base">Vocational skill workshops, self-help orientation, and pathways to financial independence.</p>
                        </div>
                        <a href="women-empowerment.php" class="text-warning fw-bold small text-decoration-none">Learn more <i class="fa-solid fa-arrow-right ms-1"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 5, 6, 7. Dedicated Healthcare, Education & Women Empowerment Spotlights -->
    <section class="section-padding bg-canvas border-top">
        <div class="container">
            <!-- 5. Healthcare -->
            <div class="card-corporate p-3 p-md-4 mb-4 bg-white border-start border-4 border-success">
                <div class="row g-4 align-items-center">
                    <div class="col-lg-6" data-aos="fade-right">
                        <img src="images/medical_aid_home_visit_1.jpg" class="img-fluid w-100 rounded-4 shadow" style="height: 340px; object-fit: cover; object-position: top center;" alt="Healthcare Home Visit Outreach">
                    </div>
                    <div class="col-lg-6" data-aos="fade-left">
                        <span class="eyebrow-tag mb-2">Pillar 01 — Healthcare</span>
                        <h3 class="fw-bold mb-3">Grassroots Medical Relief &amp; Elderly Care</h3>
                        <p class="text-muted lh-lg mb-4">
                            Our field team visits vulnerable households and Vriddha Ashram centers directly—supporting pediatric post-operative care, coordinating essential medical supplies, and providing warmth and nutrition support to senior citizens.
                        </p>
                        <a href="healthcare.php" class="btn btn-pill btn-pill-primary w-100 w-sm-auto">Explore Healthcare <i class="fa-solid fa-arrow-right ms-2"></i></a>
                    </div>
                </div>
            </div>

            <!-- 6. Education -->
            <div class="card-corporate p-3 p-md-4 mb-4 bg-white border-start border-4 border-primary">
                <div class="row g-4 align-items-center flex-lg-row-reverse">
                    <div class="col-lg-6" data-aos="fade-left">
                        <img src="images/foundation_ribbon_cutting.jpg" class="img-fluid w-100 rounded-4 shadow" style="height: 340px; object-fit: cover; object-position: center 20%;" alt="Education and Community Center Launch">
                    </div>
                    <div class="col-lg-6" data-aos="fade-right">
                        <span class="eyebrow-tag mb-2">Pillar 02 — Education</span>
                        <h3 class="fw-bold mb-3">Youth Guidance &amp; Foundational Learning</h3>
                        <p class="text-muted lh-lg mb-4">
                            Through our Haldwani welfare hub and community drives, we work to bridge educational barriers by connecting children and young learners with foundational literacy support, mentoring, and practical digital skills.
                        </p>
                        <a href="education.php" class="btn btn-pill btn-pill-primary w-100 w-sm-auto">Explore Education <i class="fa-solid fa-arrow-right ms-2"></i></a>
                    </div>
                </div>
            </div>

            <!-- 7. Women Empowerment -->
            <div class="card-corporate p-3 p-md-4 bg-white border-start border-4 border-warning">
                <div class="row g-4 align-items-center">
                    <div class="col-lg-6" data-aos="fade-right">
                        <img src="images/foundation_welcome_bouquet.jpg" class="img-fluid w-100 rounded-4 shadow" style="height: 340px; object-fit: cover; object-position: center 20%;" alt="Women Leadership and Empowerment">
                    </div>
                    <div class="col-lg-6" data-aos="fade-left">
                        <span class="eyebrow-tag mb-2">Pillar 03 — Women Empowerment</span>
                        <h3 class="fw-bold mb-3">Skill Development &amp; Self-Reliance</h3>
                        <p class="text-muted lh-lg mb-4">
                            Led by Director Babita Singh, we encourage women across Haldwani and rural Uttarakhand to build practical vocational skills, participate in community leadership, and achieve sustainable household income.
                        </p>
                        <a href="women-empowerment.php" class="btn btn-pill btn-pill-primary w-100 w-sm-auto">Explore Women Empowerment <i class="fa-solid fa-arrow-right ms-2"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 8. Project Showcase (Dynamic from MySQL) -->
    <section class="section-padding bg-white border-top">
        <div class="container">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-5 gap-3">
                <div>
                    <span class="eyebrow-tag mb-2">Project Showcase</span>
                    <h2 class="fw-bold mb-0">Active Projects &amp; Field Activities</h2>
                </div>
                <a href="projects.php" class="btn btn-pill btn-pill-outline">View All Projects <i class="fa-solid fa-arrow-right ms-2"></i></a>
            </div>
            <div class="row g-4">
                <?php foreach ($featuredProjects as $proj): ?>
                    <div class="col-md-6 col-lg-3" data-aos="fade-up">
                        <div class="card-corporate h-100 overflow-hidden d-flex flex-column">
                            <img src="<?php echo e($proj['cover_image'] ?: 'images/Bhavika_office.jpg'); ?>" class="w-100 object-fit-cover" style="height: 190px; object-position: top center;" alt="<?php echo e($proj['title']); ?>" loading="lazy">
                            <div class="p-4 d-flex flex-column flex-grow-1 justify-content-between">
                                <div>
                                    <span class="badge bg-success bg-opacity-10 text-success rounded-pill mb-2"><?php echo e($proj['focus_area']); ?></span>
                                    <h5 class="fw-bold h6 mb-2"><?php echo e($proj['title']); ?></h5>
                                    <p class="text-muted small mb-3"><?php echo e($proj['summary']); ?></p>
                                </div>
                                <div class="small text-muted border-top pt-2">
                                    <i class="fa-solid fa-location-dot text-success me-1"></i> <?php echo e($proj['location']); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- 9. Impact Statistics (Strictly Verified Live/Statutory Data Only) -->
    <section class="bg-forest-dark text-white py-5">
        <div class="container py-3">
            <div class="text-center mb-4">
                <span class="badge bg-light text-success rounded-pill px-3 py-2 fw-bold text-uppercase mb-2">Verified Foundation Records</span>
                <h2 class="text-white fw-bold h3">Live Verified Overview</h2>
            </div>
            <div class="row g-3 g-md-4 text-center">
                <div class="col-6 col-lg-3">
                    <div class="p-3 p-md-4 rounded-4 bg-white bg-opacity-10 border border-white border-opacity-10 h-100">
                        <div class="text-accent-green mb-2"><i class="fa-solid fa-diagram-project fs-4"></i></div>
                        <h3 class="fs-2 fw-extrabold text-accent-green mb-1 stat-number" data-target="<?php echo (int)$verifiedStats['projects']; ?>"><?php echo (int)$verifiedStats['projects']; ?></h3>
                        <p class="small text-white-50 text-uppercase fw-bold mb-0" style="font-size:0.72rem;">Documented Projects</p>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="p-3 p-md-4 rounded-4 bg-white bg-opacity-10 border border-white border-opacity-10 h-100">
                        <div class="text-accent-green mb-2"><i class="fa-solid fa-user-tie fs-4"></i></div>
                        <h3 class="fs-2 fw-extrabold text-accent-green mb-1 stat-number" data-target="<?php echo (int)$verifiedStats['directors']; ?>"><?php echo (int)$verifiedStats['directors']; ?></h3>
                        <p class="small text-white-50 text-uppercase fw-bold mb-0" style="font-size:0.72rem;">Board Directors</p>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="p-3 p-md-4 rounded-4 bg-white bg-opacity-10 border border-white border-opacity-10 h-100">
                        <div class="text-accent-green mb-2"><i class="fa-solid fa-images fs-4"></i></div>
                        <h3 class="fs-2 fw-extrabold text-accent-green mb-1 stat-number" data-target="<?php echo (int)$verifiedStats['gallery_photos']; ?>"><?php echo (int)$verifiedStats['gallery_photos']; ?></h3>
                        <p class="small text-white-50 text-uppercase fw-bold mb-0" style="font-size:0.72rem;">Field Photo Records</p>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="p-3 p-md-4 rounded-4 bg-white bg-opacity-10 border border-white border-opacity-10 h-100">
                        <div class="text-accent-green mb-2"><i class="fa-regular fa-calendar-check fs-4"></i></div>
                        <h3 class="fs-5 fw-extrabold text-accent-green mb-1 pt-1">30 July 2026</h3>
                        <p class="small text-white-50 text-uppercase fw-bold mb-0" style="font-size:0.72rem;">Section 8 Incorporation</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 10. CSR Partnership -->
    <section class="section-padding bg-canvas">
        <div class="container">
            <div class="card-corporate p-4 p-lg-5 border-start border-4 border-success" style="background: linear-gradient(135deg, #ffffff 0%, #f0fdf4 100%);">
                <div class="row g-4 align-items-center">
                    <div class="col-lg-8">
                        <span class="eyebrow-tag mb-2">Corporate Social Responsibility</span>
                        <h2 class="fw-bold h3 mb-3">Partner With Us for High-Integrity CSR Impact</h2>
                        <p class="text-muted mb-0 lh-lg">
                            As a registered Section 8 Company (CIN: <?php echo e(get_setting('cin_number', 'U88900UT2026NPL021986')); ?> | NGO Darpan: <?php echo e(get_setting('darpan_id', 'UK/2026/1165289')); ?>), Bhavika Welfare Foundation collaborates with corporate partners for transparent Healthcare, Education, and Women Empowerment programs in Uttarakhand.
                        </p>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <div class="d-flex flex-column flex-sm-row gap-2 justify-content-lg-end">
                            <a href="csr-funding.php" class="btn btn-pill btn-pill-outline">CSR &amp; Funding</a>
                            <a href="csr-partnership.php" class="btn btn-pill btn-pill-primary">Become a CSR Partner</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 11. Donation CTA -->
    <?php render_cta_band('Support Our Grassroots Work Today', 'Every contribution strengthens medical outreach, educational support, and women self-reliance initiatives in Uttarakhand.'); ?>

    <!-- 12. Gallery (Real Fieldwork Photos from MySQL) -->
    <section class="section-padding bg-white">
        <div class="container">
            <div class="text-center mb-5" data-aos="fade-up">
                <span class="eyebrow-tag">Field Gallery</span>
                <h2 class="fw-bold">Moments of Impact</h2>
                <p class="text-muted mx-auto mt-2" style="max-width: 600px;">Authentic fieldwork documentation from our center launch, Vriddha Ashram visits, and medical aid outreach.</p>
            </div>
            <div class="row g-3 g-md-4">
                <?php foreach ($homeGallery as $item): ?>
                    <div class="col-6 col-lg-3" data-aos="fade-up">
                        <a href="gallery.php" class="text-decoration-none d-block">
                            <div class="gallery-item-home rounded-4 overflow-hidden position-relative shadow-sm">
                                <img src="<?php echo e($item['image_path']); ?>" class="w-100 h-100 object-fit-cover" style="object-position: top center;" alt="<?php echo e($item['title']); ?>" loading="lazy">
                                <div class="gallery-item-home-overlay d-flex flex-column justify-content-end p-3 p-md-4">
                                    <h5 class="text-white fw-bold mb-1" style="font-size: 0.95rem;"><?php echo e($item['title']); ?></h5>
                                    <p class="text-white-50 small mb-0 d-none d-sm-block"><?php echo e($item['caption']); ?></p>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="text-center mt-5">
                <a href="gallery.php" class="btn btn-pill btn-pill-outline px-5">View Full Gallery <i class="fa-solid fa-images ms-2"></i></a>
            </div>
        </div>
    </section>

    <!-- 13. Latest News (Dynamic from MySQL) -->
    <section class="section-padding bg-canvas border-top">
        <div class="container">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-5 gap-3">
                <div>
                    <span class="eyebrow-tag mb-2">Updates</span>
                    <h2 class="fw-bold mb-0">Latest News &amp; Field Updates</h2>
                </div>
                <a href="news.php" class="btn btn-pill btn-pill-outline">All News &amp; Updates <i class="fa-solid fa-arrow-right ms-2"></i></a>
            </div>
            <div class="row g-4">
                <?php foreach ($latestNews as $news): ?>
                    <div class="col-md-4" data-aos="fade-up">
                        <div class="card-corporate h-100 overflow-hidden d-flex flex-column">
                            <img src="<?php echo e($news['cover_image'] ?: 'images/Bhavika_office.jpg'); ?>" class="w-100 object-fit-cover" style="height: 210px; object-position: top center;" alt="<?php echo e($news['title']); ?>" loading="lazy">
                            <div class="p-4 d-flex flex-column flex-grow-1 justify-content-between">
                                <div>
                                    <div class="small text-muted mb-2">
                                        <i class="fa-regular fa-calendar text-success me-1"></i> <?php echo e(date('d M Y', strtotime($news['event_date']))); ?>
                                        <span class="mx-2">|</span>
                                        <span class="text-success fw-semibold"><?php echo e($news['category']); ?></span>
                                    </div>
                                    <h4 class="h6 fw-bold mb-2"><?php echo e($news['title']); ?></h4>
                                    <p class="small text-muted mb-0"><?php echo e($news['summary']); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- 14. Contact Section -->
    <section class="section-padding bg-white border-top" id="homeContactSection">
        <div class="container">
            <div class="row g-5 align-items-start">
                <div class="col-lg-5" data-aos="fade-right">
                    <span class="eyebrow-tag mb-2">Contact Us</span>
                    <h2 class="fw-bold mb-3">Connect With Our Office</h2>
                    <p class="text-muted mb-4">Reach out for CSR collaborations, volunteering, medical relief referrals, or official verification inquiries.</p>
                    <div class="d-flex flex-column gap-3">
                        <div class="p-3 rounded-4 bg-canvas border border-start border-3 border-success d-flex gap-3 align-items-start">
                            <span class="rounded-3 bg-success bg-opacity-10 text-success p-2 flex-shrink-0"><i class="fa-solid fa-location-dot fs-5"></i></span>
                            <div>
                                <strong class="d-block small text-dark">Registered Address</strong>
                                <span class="small text-muted"><?php echo e(get_setting('org_address', ORG_ADDRESS)); ?></span>
                            </div>
                        </div>
                        <div class="p-3 rounded-4 bg-canvas border border-start border-3 border-success d-flex gap-3 align-items-start">
                            <span class="rounded-3 bg-success bg-opacity-10 text-success p-2 flex-shrink-0"><i class="fa-solid fa-phone fs-5"></i></span>
                            <div>
                                <strong class="d-block small text-dark">Phone</strong>
                                <span class="small text-muted"><?php echo e(get_setting('org_alt_phone', ORG_ALT_PHONE)); ?> / <?php echo e(get_setting('org_phone', ORG_PHONE)); ?></span>
                            </div>
                        </div>
                        <div class="p-3 rounded-4 bg-canvas border border-start border-3 border-success d-flex gap-3 align-items-start">
                            <span class="rounded-3 bg-success bg-opacity-10 text-success p-2 flex-shrink-0"><i class="fa-solid fa-envelope fs-5"></i></span>
                            <div>
                                <strong class="d-block small text-dark">Email</strong>
                                <span class="small text-muted text-break"><?php echo e(get_setting('org_email', ORG_EMAIL)); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-7" data-aos="fade-left">
                    <div class="card-corporate p-4 p-md-5 border-top border-4 border-success">
                        <h3 class="h4 fw-bold mb-3">Quick Inquiry</h3>
                        <?php if ($homeContactFeedback): ?>
                            <div class="alert alert-<?php echo e($homeContactFeedback['type']); ?> rounded-3"><?php echo e($homeContactFeedback['msg']); ?></div>
                        <?php endif; ?>
                        <form method="POST" action="index.php#homeContactSection">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="form_type" value="home_contact">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">First Name *</label>
                                    <input type="text" name="first_name" class="form-control" required maxlength="80">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Last Name *</label>
                                    <input type="text" name="last_name" class="form-control" required maxlength="80">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Email Address *</label>
                                    <input type="email" name="email" class="form-control" required maxlength="150">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Phone Number *</label>
                                    <input type="tel" name="phone" class="form-control" required maxlength="20">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-bold">Subject</label>
                                    <select name="subject" class="form-select">
                                        <option value="General Inquiry">General Inquiry</option>
                                        <option value="CSR Partnership">CSR Partnership</option>
                                        <option value="Volunteering">Volunteering</option>
                                        <option value="Donation Support">Donation Support</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-bold">Message *</label>
                                    <textarea name="message" rows="3" class="form-control" required maxlength="2000"></textarea>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-pill btn-pill-primary w-100">
                                        Send Message <i class="fa-solid fa-paper-plane ms-2"></i>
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
