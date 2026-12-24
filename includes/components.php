<?php
declare(strict_types=1);

function render_page_header(string $eyebrow, string $titleHtml, string $subtitle): void
{
    ?>
    <header class="page-header bg-white border-bottom position-relative overflow-hidden">
        <div class="hero-shape hero-shape-1" style="background: rgba(34, 197, 94, 0.14); top: -45%; right: -15%; width: 420px; height: 420px;"></div>
        <div class="container position-relative z-1 text-center" data-aos="fade-up">
            <span class="eyebrow-tag mx-auto d-table mb-3"><?php echo e($eyebrow); ?></span>
            <h1 class="page-header-title mb-3"><?php echo $titleHtml; ?></h1>
            <div class="mx-auto mb-3" style="width: 64px; height: 4px; background: linear-gradient(90deg, var(--primary), var(--accent)); border-radius: var(--radius-pill);"></div>
            <p class="lead text-muted mx-auto mb-0" style="max-width: 720px; font-size: 1.08rem; line-height: 1.65;">
                <?php echo e($subtitle); ?>
            </p>
        </div>
    </header>
    <?php
}

function render_flash_alert(): void
{
    $flash = flash_get();
    if (!$flash) {
        return;
    }
    $cls = $flash['type'] === 'success' ? 'alert-success' : ($flash['type'] === 'warning' ? 'alert-warning' : 'alert-danger');
    ?>
    <div class="alert <?php echo e($cls); ?> alert-dismissible fade show rounded-4 shadow-sm mb-4" role="alert">
        <?php echo e($flash['message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php
}

function render_cta_band(string $title = 'Partner With Us to Heal Lives & Build Hope', string $subtitle = 'Support grassroots healthcare, rural education, and women empowerment initiatives across Uttarakhand.'): void
{
    ?>
    <section class="section-padding bg-forest-dark text-white text-center position-relative overflow-hidden">
        <div class="hero-shape hero-shape-1" style="background: rgba(74, 222, 128, 0.16); top: -45%; left: 50%; transform: translateX(-50%);"></div>
        <div class="container position-relative z-1" data-aos="zoom-in">
            <span class="badge bg-light text-success rounded-pill px-3 py-2 fw-bold text-uppercase mb-3">Section 8 Non-Profit Company</span>
            <h2 class="text-white fw-bold mb-3"><?php echo e($title); ?></h2>
            <p class="lead text-white-50 mb-4 mx-auto" style="max-width: 650px;"><?php echo e($subtitle); ?></p>
            <div class="d-flex flex-wrap justify-content-center gap-3">
                <a href="donate.php" class="btn btn-pill btn-pill-accent btn-lg px-4"><i class="fa-solid fa-heart me-2"></i> Donate Now</a>
                <a href="csr-partnership.php" class="btn btn-pill btn-pill-outline-light btn-lg px-4"><i class="fa-solid fa-handshake me-2"></i> CSR Partnership</a>
                <a href="contact.php" class="btn btn-pill btn-pill-outline-light btn-lg px-4"><i class="fa-solid fa-envelope me-2"></i> Contact Us</a>
            </div>
        </div>
    </section>
    <?php
}
