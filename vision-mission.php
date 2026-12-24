<?php
$pageTitle = "Vision & Mission | Bhavika Welfare Foundation";
$pageDescription = "Our vision, mission, and core ethical principles driving Healthcare, Education, and Women Empowerment in Uttarakhand.";
$activePage = "vision-mission";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/components.php';
?>

<?php render_page_header('Purpose & Values', 'Vision &amp; <span class="text-gradient">Mission</span>', 'Guided by our motto “HEALING LIVES, BUILDING HOPE”, we align every initiative with measurable grassroots welfare and Section 8 transparency.'); ?>

    <section class="section-padding bg-canvas">
        <div class="container">
            <div class="row g-4 mb-5">
                <div class="col-lg-6" data-aos="fade-up">
                    <div class="card-corporate p-4 p-lg-5 h-100 border-top border-4 border-success">
                        <div class="rounded-circle bg-success bg-opacity-10 text-success d-inline-flex align-items-center justify-content-center mb-4" style="width: 64px; height: 64px;">
                            <i class="fa-solid fa-eye fs-3"></i>
                        </div>
                        <h2 class="h3 fw-bold mb-3">Our Vision</h2>
                        <p class="text-muted lh-lg mb-0">
                            To build compassionate, self-reliant communities across Uttarakhand where underprivileged families, women, children, and senior citizens have equitable access to healthcare, quality education, and dignified livelihoods.
                        </p>
                    </div>
                </div>
                <div class="col-lg-6" data-aos="fade-up" data-aos-delay="150">
                    <div class="card-corporate p-4 p-lg-5 h-100 border-top border-4 border-success">
                        <div class="rounded-circle bg-success bg-opacity-10 text-success d-inline-flex align-items-center justify-content-center mb-4" style="width: 64px; height: 64px;">
                            <i class="fa-solid fa-bullseye fs-3"></i>
                        </div>
                        <h2 class="h3 fw-bold mb-3">Our Mission</h2>
                        <p class="text-muted lh-lg mb-0">
                            To execute direct, verifiable social welfare initiatives—from pediatric medical aid and elderly care visits to vocational training and youth literacy—while upholding strict corporate governance and accountability as a Section 8 Company.
                        </p>
                    </div>
                </div>
            </div>

            <div class="text-center mb-4" data-aos="fade-up">
                <span class="eyebrow-tag">Guiding Principles</span>
                <h2 class="fw-bold">Core Operating Principles</h2>
            </div>
            <div class="row g-4">
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="card-corporate p-4 h-100 text-center">
                        <i class="fa-solid fa-scale-balanced text-success fs-2 mb-3"></i>
                        <h4 class="h5 fw-bold mb-2">Section 8 Accountability</h4>
                        <p class="text-muted small mb-0">Operating strictly on a non-profit basis where all resources are reinvested into public welfare goals.</p>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="card-corporate p-4 h-100 text-center">
                        <i class="fa-solid fa-people-carry-box text-success fs-2 mb-3"></i>
                        <h4 class="h5 fw-bold mb-2">Direct Field Outreach</h4>
                        <p class="text-muted small mb-0">Engaging directly with families, old-age homes, and rural communities without intermediaries.</p>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
                    <div class="card-corporate p-4 h-100 text-center">
                        <i class="fa-solid fa-seedling text-success fs-2 mb-3"></i>
                        <h4 class="h5 fw-bold mb-2">Sustainable Dignity</h4>
                        <p class="text-muted small mb-0">Focusing on long-term empowerment through skills, education, and preventative health support.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

<?php render_cta_band(); ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
