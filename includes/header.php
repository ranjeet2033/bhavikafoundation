<?php
require_once __DIR__ . '/../config.php';
$siteTagline = get_setting('org_tagline', ORG_TAGLINE);
$siteTicker = get_setting('ticker_text', 'Bhavika Welfare Foundation — Healing Lives, Building Hope | Healthcare, Education & Women Empowerment across Uttarakhand.');
$sitePhone = get_setting('org_phone', ORG_PHONE);
$telHref = preg_replace('/[^+\d]/', '', $sitePhone);
$waHref = preg_replace('/\D+/', '', $sitePhone);
if (strlen($waHref) === 10) {
    $waHref = '91' . $waHref;
}
$activePage = $activePage ?? 'home';
$aboutGroup = ['about', 'vision-mission', 'team', 'company-documents'];
$workGroup = ['programs', 'healthcare', 'education', 'women-empowerment', 'projects', 'gallery', 'news'];
$csrGroup = ['csr-funding', 'csr-partnership', 'donate'];
$careerGroup = ['career', 'volunteer', 'hr-administration', 'document-verification'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="<?php echo e(rtrim(app_url(''), '/') . '/'); ?>">
    <title><?php echo e($pageTitle ?? 'Bhavika Welfare Foundation | Healing Lives, Building Hope'); ?></title>
    <link rel="icon" type="image/jpeg" href="images/logo.jpg">
    <link rel="apple-touch-icon" href="images/logo.jpg">
    <meta name="description" content="<?php echo e($pageDescription ?? 'Bhavika Welfare Foundation is a Section 8 non-profit company dedicated to Healthcare, Education, Women Empowerment, and Community Welfare across Uttarakhand.'); ?>">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@500;600;700;800;900&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <!-- AOS.js CSS -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="css/style.css?v=2.1.0">
    <?php if (isset($extraHead)) echo $extraHead; ?>
</head>
<body class="<?php echo e($bodyClass ?? 'bg-canvas'); ?>">

    <!-- Forest Green Top Utility Bar -->
    <div class="top-utility-bar d-block">
        <div class="container-fluid px-3 px-lg-4">
            <div class="d-none d-lg-flex justify-content-between align-items-center w-100">
                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                    <a href="https://www.facebook.com/bhavikawelfarefoundation" target="_blank" rel="noopener" class="top-social-icon" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="https://www.instagram.com/bhavikawelfarefoundation?igsh=ZWdtdTB1bXdlNjQz" target="_blank" rel="noopener" class="top-social-icon" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                    <a href="https://wa.me/<?php echo e($waHref); ?>" target="_blank" rel="noopener" class="top-social-icon bg-success text-white" aria-label="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                    <a href="document-verification.php" class="top-social-icon" title="Verify Official Documents" aria-label="Document Verification"><i class="fas fa-qrcode"></i></a>
                </div>

                <div class="news-ticker-container d-flex align-items-center mx-4 flex-grow-1">
                    <div class="news-ticker-badge">
                        <i class="fa-solid fa-leaf me-1"></i> Section 8 NGO
                    </div>
                    <div class="news-ticker-content">
                        <div class="news-ticker-scroll">
                            <span><?php echo e($siteTicker); ?></span>
                            <span class="ticker-separator"></span>
                            <span><?php echo e($siteTicker); ?></span>
                            <span class="ticker-separator"></span>
                            <span><?php echo e($siteTicker); ?></span>
                        </div>
                    </div>
                </div>

                <div class="top-contact-info d-flex align-items-center gap-3 flex-shrink-0">
                    <a href="tel:<?php echo e($telHref); ?>" class="text-white text-decoration-none fw-bold d-flex align-items-center gap-2 text-nowrap" style="font-size: 0.9rem;">
                        <i class="fa-solid fa-phone text-accent-green"></i> <?php echo e($sitePhone); ?>
                    </a>
                    <a href="admin/login.php" class="text-white-50 text-decoration-none small border-start border-light border-opacity-25 ps-3">
                        <i class="fa-solid fa-user-shield me-1"></i> Portal
                    </a>
                </div>
            </div>

            <!-- Mobile / Tablet Utility Row -->
            <div class="d-lg-none d-flex justify-content-between align-items-center py-1">
                <span class="small fw-semibold text-white text-truncate me-2">
                    <i class="fa-solid fa-seedling text-accent-green me-1"></i> <?php echo e($siteTagline); ?>
                </span>
                <a href="tel:<?php echo e($telHref); ?>" class="text-white text-decoration-none fw-bold small text-nowrap">
                    <i class="fa-solid fa-phone me-1"></i> <?php echo e($sitePhone); ?>
                </a>
            </div>
        </div>
    </div>

    <!-- Primary Corporate Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-custom sticky-top">
        <div class="container-fluid px-3 px-lg-4">
            <a class="navbar-brand-custom" href="index.php">
                <img src="images/logo.jpg" alt="Bhavika Welfare Foundation Logo" style="height: 68px; border-radius: 8px; box-shadow: var(--shadow-xs); border: 1px solid var(--border); background: var(--white); padding: 3px;">
                <div class="d-flex flex-column lh-1">
                    <span class="fw-extrabold brand-title-text" style="font-size: 1.08rem; color: var(--primary);">Bhavika Welfare<span class="d-none d-sm-inline"> Foundation</span></span>
                    <small class="text-muted fw-semibold d-none d-sm-block" style="font-size: 0.68rem; letter-spacing: 0.12em;"><?php echo e($siteTagline); ?></small>
                </div>
            </a>

            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-lg-center">
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($activePage === 'home') ? 'active' : ''; ?>" href="index.php">Home</a>
                    </li>

                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle <?php echo in_array($activePage, $aboutGroup, true) ? 'active' : ''; ?>" href="about.php" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            About
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item <?php echo ($activePage === 'about') ? 'active' : ''; ?>" href="about.php"><span class="sub-icon"><i class="fa-solid fa-building-ngo"></i></span><span>About Us</span></a></li>
                            <li><a class="dropdown-item <?php echo ($activePage === 'vision-mission') ? 'active' : ''; ?>" href="vision-mission.php"><span class="sub-icon"><i class="fa-solid fa-bullseye"></i></span><span>Vision &amp; Mission</span></a></li>
                            <li><a class="dropdown-item <?php echo ($activePage === 'team') ? 'active' : ''; ?>" href="team.php"><span class="sub-icon"><i class="fa-solid fa-user-tie"></i></span><span>Board of Directors</span></a></li>
                            <li><a class="dropdown-item <?php echo ($activePage === 'company-documents') ? 'active' : ''; ?>" href="company-documents.php"><span class="sub-icon"><i class="fa-solid fa-folder-open"></i></span><span>Company Documents</span></a></li>
                        </ul>
                    </li>

                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle <?php echo in_array($activePage, $workGroup, true) ? 'active' : ''; ?>" href="programs.php" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            Our Work
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item <?php echo ($activePage === 'programs') ? 'active' : ''; ?>" href="programs.php"><span class="sub-icon"><i class="fa-solid fa-compass"></i></span><span>Our Work Overview</span></a></li>
                            <li><a class="dropdown-item <?php echo ($activePage === 'healthcare') ? 'active' : ''; ?>" href="healthcare.php"><span class="sub-icon"><i class="fa-solid fa-heart-pulse"></i></span><span>Healthcare</span></a></li>
                            <li><a class="dropdown-item <?php echo ($activePage === 'education') ? 'active' : ''; ?>" href="education.php"><span class="sub-icon"><i class="fa-solid fa-book-open"></i></span><span>Education</span></a></li>
                            <li><a class="dropdown-item <?php echo ($activePage === 'women-empowerment') ? 'active' : ''; ?>" href="women-empowerment.php"><span class="sub-icon"><i class="fa-solid fa-venus"></i></span><span>Women Empowerment</span></a></li>
                            <li><hr class="dropdown-divider my-2"></li>
                            <li><a class="dropdown-item <?php echo ($activePage === 'projects') ? 'active' : ''; ?>" href="projects.php"><span class="sub-icon"><i class="fa-solid fa-diagram-project"></i></span><span>Projects &amp; Activities</span></a></li>
                            <li><a class="dropdown-item <?php echo ($activePage === 'gallery') ? 'active' : ''; ?>" href="gallery.php"><span class="sub-icon"><i class="fa-solid fa-images"></i></span><span>Gallery</span></a></li>
                            <li><a class="dropdown-item <?php echo ($activePage === 'news') ? 'active' : ''; ?>" href="news.php"><span class="sub-icon"><i class="fa-solid fa-newspaper"></i></span><span>News &amp; Updates</span></a></li>
                        </ul>
                    </li>

                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle <?php echo in_array($activePage, $csrGroup, true) ? 'active' : ''; ?>" href="csr-funding.php" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            CSR &amp; Funding
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item <?php echo ($activePage === 'csr-funding') ? 'active' : ''; ?>" href="csr-funding.php"><span class="sub-icon"><i class="fa-solid fa-hand-holding-dollar"></i></span><span>CSR &amp; Funding</span></a></li>
                            <li><a class="dropdown-item <?php echo ($activePage === 'csr-partnership') ? 'active' : ''; ?>" href="csr-partnership.php"><span class="sub-icon"><i class="fa-solid fa-handshake"></i></span><span>CSR Partnership</span></a></li>
                            <li><a class="dropdown-item <?php echo ($activePage === 'donate') ? 'active' : ''; ?>" href="donate.php"><span class="sub-icon"><i class="fa-solid fa-heart"></i></span><span>Online Donation &amp; Bank Details</span></a></li>
                        </ul>
                    </li>

                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle <?php echo in_array($activePage, $careerGroup, true) ? 'active' : ''; ?>" href="career.php" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            Career
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item <?php echo ($activePage === 'career') ? 'active' : ''; ?>" href="career.php"><span class="sub-icon"><i class="fa-solid fa-briefcase"></i></span><span>Career Openings</span></a></li>
                            <li><a class="dropdown-item <?php echo ($activePage === 'volunteer') ? 'active' : ''; ?>" href="volunteer.php"><span class="sub-icon"><i class="fa-solid fa-hands-helping"></i></span><span>Volunteer Registration</span></a></li>
                            <li><a class="dropdown-item <?php echo ($activePage === 'hr-administration') ? 'active' : ''; ?>" href="hr-administration.php"><span class="sub-icon"><i class="fa-solid fa-users-gear"></i></span><span>HR &amp; Administration</span></a></li>
                            <li><a class="dropdown-item <?php echo ($activePage === 'document-verification') ? 'active' : ''; ?>" href="document-verification.php"><span class="sub-icon"><i class="fa-solid fa-qrcode"></i></span><span>Document Verification</span></a></li>
                        </ul>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link <?php echo ($activePage === 'contact') ? 'active' : ''; ?>" href="contact.php">Contact</a>
                    </li>

                    <li class="nav-item ms-lg-3 mt-3 mt-lg-0">
                        <a href="donate.php" class="btn btn-pill btn-pill-accent btn-navbar">
                            <i class="fa-solid fa-heart me-1"></i> Donate Now
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
