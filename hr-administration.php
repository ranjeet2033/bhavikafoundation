<?php
$pageTitle = "HR & Administration | Bhavika Welfare Foundation";
$pageDescription = "Human Resources governance, departments, staff onboarding standards, and administration portals of Bhavika Welfare Foundation.";
$activePage = "hr-administration";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/components.php';

$departments = db()->query('SELECT * FROM departments ORDER BY id ASC')->fetchAll();
?>

<?php render_page_header('Governance & People', 'HR &amp; <span class="text-gradient">Administration</span>', 'Structured human-resource policies, verified staff onboarding, offer letter issuance, and QR-enabled ID credentialing.'); ?>

    <section class="section-padding bg-canvas">
        <div class="container">
            <div class="row g-4 mb-5">
                <div class="col-md-4" data-aos="fade-up">
                    <div class="card-corporate p-4 h-100 border-top border-4 border-success">
                        <i class="fa-solid fa-id-card text-success fs-2 mb-3"></i>
                        <h3 class="h5 fw-bold mb-2">ID Card &amp; Credentialing</h3>
                        <p class="small text-muted mb-3">Every active employee and Board Director receives an official Foundation ID card carrying a unique card number and tamper-resistant QR verification token.</p>
                        <a href="document-verification.php" class="small fw-semibold text-success text-decoration-none">Verify an ID Card <i class="fa-solid fa-arrow-right ms-1"></i></a>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="card-corporate p-4 h-100 border-top border-4 border-success">
                        <i class="fa-solid fa-file-signature text-success fs-2 mb-3"></i>
                        <h3 class="h5 fw-bold mb-2">Offer Letters &amp; Onboarding</h3>
                        <p class="small text-muted mb-3">Formal appointment and offer letters are issued centrally with unique reference numbers (`BWF/OL/...`) and verifiable QR authenticity codes.</p>
                        <a href="career.php" class="small fw-semibold text-success text-decoration-none">View Open Roles <i class="fa-solid fa-arrow-right ms-1"></i></a>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="card-corporate p-4 h-100 border-top border-4 border-success">
                        <i class="fa-solid fa-user-shield text-success fs-2 mb-3"></i>
                        <h3 class="h5 fw-bold mb-2">Admin HR Portal</h3>
                        <p class="small text-muted mb-3">Authorized HR administrators manage staff records, issue printable Offer Letters and ID Cards, and monitor compliance logs securely.</p>
                        <a href="admin/login.php" class="small fw-semibold text-success text-decoration-none">Staff &amp; Admin Login <i class="fa-solid fa-arrow-right ms-1"></i></a>
                    </div>
                </div>
            </div>

            <div class="card-corporate p-4 p-lg-5">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
                    <div>
                        <span class="eyebrow-tag mb-2">Organization Structure</span>
                        <h2 class="h4 fw-bold mb-0">Operational Departments</h2>
                    </div>
                    <a href="team.php" class="btn btn-sm btn-pill btn-pill-outline">Board of Directors</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Code</th>
                                <th>Department</th>
                                <th>Supervising Director</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($departments as $dept): ?>
                                <tr>
                                    <td><span class="badge bg-success bg-opacity-10 text-success"><?php echo e($dept['code']); ?></span></td>
                                    <td class="fw-semibold"><?php echo e($dept['name']); ?></td>
                                    <td class="text-muted"><?php echo e($dept['head_name']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
