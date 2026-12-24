<?php
$footerAddress = get_setting('org_address', ORG_ADDRESS);
$footerPhone = get_setting('org_phone', ORG_PHONE);
$footerAltPhone = get_setting('org_alt_phone', ORG_ALT_PHONE);
$footerEmail = get_setting('org_email', ORG_EMAIL);
$footerWa = preg_replace('/\D+/', '', $footerPhone);
if (strlen($footerWa) === 10) {
    $footerWa = '91' . $footerWa;
}
?>
    <!-- Corporate NGO Footer -->
    <footer class="footer-dense-dark mt-0">
        <div class="container">
            <div class="row g-4 g-lg-5">
                <div class="col-lg-4 col-md-6 pe-lg-4 text-start">
                    <a class="navbar-brand-custom mb-3 d-inline-flex align-items-center" href="index.php" style="color: var(--white);">
                        <img src="images/logo.jpg" alt="Bhavika Welfare Foundation Logo" style="height: 68px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.12); background: var(--white); padding: 4px;">
                    </a>
                    <p class="small fw-bold text-accent-green text-uppercase mb-2" style="letter-spacing: 0.12em;">
                        <?php echo e(get_setting('org_tagline', ORG_TAGLINE)); ?>
                    </p>
                    <p class="mb-4 text-white-50 lh-lg" style="font-size: 0.92rem;">
                        A registered Section 8 Non-Profit Company (incorporated <?php echo e(get_setting('org_incorporation_date', ORG_INCORPORATION_DATE)); ?>) working for Healthcare, Education, Women Empowerment, and Community Welfare.
                    </p>
                    <div class="d-flex flex-column align-items-start gap-1 small text-white-50">
                        <span><i class="fa-solid fa-check text-accent-green me-2"></i> Legal Structure: Section 8 Company</span>
                        <span><i class="fa-solid fa-check text-accent-green me-2"></i> CIN: <?php echo e(get_setting('cin_number', 'U88900UT2026NPL021986')); ?></span>
                        <span><i class="fa-solid fa-check text-accent-green me-2"></i> Registration No.: <?php echo e(get_setting('registration_no', '021986')); ?></span>
                        <span><i class="fa-solid fa-check text-accent-green me-2"></i> Section 8 Licence No.: <?php echo e(get_setting('section8_licence_no', '189318')); ?></span>
                        <span><i class="fa-solid fa-check text-accent-green me-2"></i> PAN: <?php echo e(get_setting('pan_number', 'AAPCB0009E')); ?> | TAN: <?php echo e(get_setting('tan_number', 'MRTB1083F')); ?></span>
                        <span><i class="fa-solid fa-check text-accent-green me-2"></i> DARPAN ID: <?php echo e(get_setting('darpan_id', 'UK/2026/1165289')); ?></span>
                    </div>
                </div>

                <div class="col-lg-2 col-md-6 text-start">
                    <h5 class="fw-bold text-white mb-3">Foundation</h5>
                    <ul class="list-unstyled d-flex flex-column align-items-start gap-2 mt-3" style="font-size: 0.9rem;">
                        <li><a href="index.php">Home</a></li>
                        <li><a href="about.php">About Us</a></li>
                        <li><a href="vision-mission.php">Vision &amp; Mission</a></li>
                        <li><a href="team.php">Board of Directors</a></li>
                        <li><a href="company-documents.php">Company Documents</a></li>
                        <li><a href="hr-administration.php">HR &amp; Administration</a></li>
                        <li><a href="document-verification.php">Document Verification</a></li>
                    </ul>
                </div>

                <div class="col-lg-3 col-md-6 text-start">
                    <h5 class="fw-bold text-white mb-3">Programs &amp; Support</h5>
                    <ul class="list-unstyled d-flex flex-column align-items-start gap-2 mt-3" style="font-size: 0.9rem;">
                        <li><a href="programs.php">Our Work Overview</a></li>
                        <li><a href="healthcare.php">Healthcare</a></li>
                        <li><a href="education.php">Education</a></li>
                        <li><a href="women-empowerment.php">Women Empowerment</a></li>
                        <li><a href="projects.php">Projects &amp; Activities</a></li>
                        <li><a href="csr-funding.php">CSR &amp; Funding</a></li>
                        <li><a href="csr-partnership.php">CSR Partnership</a></li>
                        <li><a href="career.php">Career</a></li>
                        <li><a href="volunteer.php">Volunteer Registration</a></li>
                        <li><a href="donate.php" class="text-accent-green fw-bold">Donate Now</a></li>
                    </ul>
                </div>

                <div class="col-lg-3 col-md-6 text-start">
                    <h5 class="fw-bold text-white mb-3">Contact &amp; Updates</h5>
                    <ul class="list-unstyled d-flex flex-column align-items-start gap-3 mt-3 text-white-50 mb-4" style="font-size: 0.88rem;">
                        <li class="d-flex align-items-start gap-2">
                            <i class="fa-solid fa-location-dot text-accent-green mt-1"></i>
                            <span><?php echo e($footerAddress); ?></span>
                        </li>
                        <li class="d-flex align-items-start gap-2">
                            <i class="fa-solid fa-phone text-accent-green mt-1"></i>
                            <span><?php echo e($footerAltPhone); ?> / <?php echo e($footerPhone); ?></span>
                        </li>
                        <li class="d-flex align-items-start gap-2">
                            <i class="fa-solid fa-envelope text-accent-green mt-1"></i>
                            <span><?php echo e($footerEmail); ?></span>
                        </li>
                    </ul>

                    <h6 class="text-white small fw-bold mb-2">Newsletter Updates</h6>
                    <form id="newsletterForm" action="newsletter-subscribe.php" method="POST" class="input-group mb-3">
                        <?php echo csrf_field(); ?>
                        <input type="email" name="email" class="form-control footer-input-field" placeholder="Email Address" required style="border-radius: 30px 0 0 30px; border-right: none; font-size: 0.85rem;">
                        <button class="btn btn-pill-accent" type="submit" style="border-radius: 0 30px 30px 0; padding: 10px 18px; box-shadow: none;" aria-label="Subscribe"><i class="fa-regular fa-paper-plane"></i></button>
                    </form>
                    <div id="newsletterFeedback" class="small mb-3 d-none"></div>

                    <div class="d-flex justify-content-start gap-2">
                        <a href="https://www.facebook.com/bhavikawelfarefoundation" target="_blank" rel="noopener" class="footer-circle-btn facebook" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                        <a href="https://www.instagram.com/bhavikawelfarefoundation?igsh=ZWdtdTB1bXdlNjQz" target="_blank" rel="noopener" class="footer-circle-btn instagram" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
                        <a href="document-verification.php" class="footer-circle-btn website" aria-label="QR Verification"><i class="fa-solid fa-qrcode"></i></a>
                    </div>
                </div>
            </div>

            <div class="footer-bottom-line text-center text-white-50 d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
                <p class="mb-0">&copy; <?php echo date('Y'); ?> Bhavika Welfare Foundation (Section 8 Company). All rights reserved.</p>
                <div class="d-flex flex-wrap justify-content-center gap-4">
                    <a href="privacy.php" class="text-white-50 small text-decoration-none">Privacy Policy</a>
                    <a href="terms.php" class="text-white-50 small text-decoration-none">Terms of Service</a>
                    <a href="admin/login.php" class="text-white-50 small text-decoration-none">Admin Portal</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Mobile App Bottom Navigation Bar -->
    <div class="mobile-bottom-nav">
        <a href="index.php" class="mobile-bottom-nav-item <?php echo (isset($activePage) && $activePage === 'home') ? 'active' : ''; ?>">
            <i class="fa-solid fa-house"></i>
            <span>Home</span>
        </a>
        <a href="programs.php" class="mobile-bottom-nav-item <?php echo (isset($activePage) && in_array($activePage, ['programs','healthcare','education','women-empowerment','projects'], true)) ? 'active' : ''; ?>">
            <i class="fa-solid fa-hands-holding-child"></i>
            <span>Our Work</span>
        </a>
        <a href="csr-funding.php" class="mobile-bottom-nav-item <?php echo (isset($activePage) && in_array($activePage, ['csr-funding','csr-partnership'], true)) ? 'active' : ''; ?>">
            <i class="fa-solid fa-handshake"></i>
            <span>CSR</span>
        </a>
        <a href="donate.php" class="mobile-bottom-nav-item <?php echo (isset($activePage) && $activePage === 'donate') ? 'active' : ''; ?>">
            <i class="fa-solid fa-heart"></i>
            <span>Donate</span>
        </a>
        <a href="contact.php" class="mobile-bottom-nav-item <?php echo (isset($activePage) && $activePage === 'contact') ? 'active' : ''; ?>">
            <i class="fa-solid fa-phone"></i>
            <span>Contact</span>
        </a>
    </div>

    <!-- Floating WhatsApp Chat Widget -->
    <a href="https://wa.me/<?php echo e($footerWa); ?>?text=Hello%20Bhavika%20Welfare%20Foundation,%20I%20would%20like%20to%20connect." target="_blank" rel="noopener" class="whatsapp-float-btn shadow-lg" aria-label="Chat on WhatsApp">
        <i class="fab fa-whatsapp fs-3"></i>
        <span class="whatsapp-float-text">Chat with Us</span>
    </a>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="js/main.js?v=2.0.0"></script>
    <script>
        AOS.init({
            duration: 750,
            easing: 'ease-out-cubic',
            once: true,
            offset: 40
        });
    </script>
    <?php if (isset($extraScripts)) echo $extraScripts; ?>
</body>
</html>
