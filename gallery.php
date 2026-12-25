<?php
$pageTitle = "Photo Gallery | Bhavika Welfare Foundation";
$pageDescription = "View the impact of our fieldwork through our photo gallery — center inaugurations, elderly care drives, and medical relief outreach.";
$activePage = "gallery";
require_once __DIR__ . '/config.php';

$galleryItems = db()->query("SELECT * FROM gallery_items WHERE status = 'active' ORDER BY display_order ASC, id DESC")->fetchAll();
$badgeLabels = [
    'events' => 'Events & Center',
    'elderly' => 'Elderly Care',
    'medical' => 'Medical Relief',
    'programs' => 'Programs',
];

$extraHead = '
    <style>
        .gallery-filter-btn {
            border: 1px solid rgba(20, 83, 45, 0.18);
            background: var(--white);
            color: var(--dark);
            border-radius: 50px;
            padding: 0.55rem 1.25rem;
            font-weight: 600;
            font-size: 0.9rem;
            transition: var(--transition);
        }
        .gallery-filter-btn:hover,
        .gallery-filter-btn.active {
            background: var(--primary);
            border-color: var(--primary);
            color: #ffffff;
            box-shadow: var(--shadow-sm);
        }
        .gallery-grid {
            column-count: 1;
            column-gap: 1.5rem;
        }
        @media (min-width: 768px) {
            .gallery-grid { column-count: 2; }
        }
        @media (min-width: 992px) {
            .gallery-grid { column-count: 3; }
        }
        .gallery-item {
            break-inside: avoid;
            margin-bottom: 1.5rem;
            border-radius: var(--radius-sm);
            overflow: hidden;
            position: relative;
            box-shadow: var(--shadow-sm);
            transition: var(--transition);
            cursor: pointer;
            background: #0A2E1A;
        }
        .gallery-item.is-hidden {
            display: none;
        }
        .gallery-item:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }
        .gallery-item img {
            width: 100%;
            height: auto;
            display: block;
            transition: transform 0.5s ease, filter 0.35s ease;
        }
        .gallery-item:not(.is-sensitive-locked):hover img {
            transform: scale(1.04);
        }
        .gallery-item.is-sensitive-locked img {
            filter: blur(22px) brightness(0.75);
            transform: scale(1.08);
        }
        .gallery-overlay {
            position: absolute;
            bottom: 0; left: 0; right: 0;
            background: linear-gradient(to top, rgba(6, 26, 16, 0.85) 0%, rgba(6, 26, 16, 0.35) 60%, transparent 100%);
            padding: 1.6rem 1rem 0.8rem;
            color: white;
            opacity: 0;
            transition: opacity 0.3s ease;
            pointer-events: none;
        }
        .gallery-overlay h5 {
            font-size: 0.95rem;
            line-height: 1.25;
            margin-bottom: 0;
        }
        .gallery-item:not(.is-sensitive-locked):hover .gallery-overlay {
            opacity: 1;
        }
        .gallery-item.is-sensitive-locked .gallery-overlay {
            opacity: 0 !important;
        }
        .sensitive-gate {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 1.5rem;
            background: rgba(10, 46, 26, 0.65);
            color: #ffffff;
            z-index: 3;
        }
        .gallery-item:not(.is-sensitive-locked) .sensitive-gate {
            display: none;
        }
        .sensitive-rehide-btn {
            position: absolute;
            top: 12px;
            right: 12px;
            z-index: 4;
            display: none;
            font-size: 0.78rem;
            padding: 0.35rem 0.75rem;
            border-radius: 50px;
        }
        .gallery-item.is-sensitive-revealed .sensitive-rehide-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }
        .gallery-cat-badge {
            position: absolute;
            top: 12px;
            left: 12px;
            z-index: 2;
            font-size: 0.72rem;
            letter-spacing: 0.3px;
        }
        @media (max-width: 768px) {
            .gallery-overlay {
                opacity: 1 !important;
                padding: 1.1rem 0.65rem 0.5rem !important;
            }
            .gallery-overlay h5 {
                font-size: 0.78rem !important;
            }
            .gallery-cat-badge {
                font-size: 0.62rem;
                top: 8px;
                left: 8px;
                padding: 0.2rem 0.5rem !important;
            }
        }
    </style>
';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/components.php';
?>

<?php render_page_header('Fieldwork Photos', 'Photo <span class="text-gradient">Gallery</span>', 'Real moments from our community outreach.'); ?>

    <section class="section-padding bg-canvas position-relative">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-center gap-2 mb-5" data-aos="fade-up">
                <button type="button" class="gallery-filter-btn active" data-filter="all">All Photos (<?php echo count($galleryItems); ?>)</button>
                <button type="button" class="gallery-filter-btn" data-filter="events">Events &amp; Center</button>
                <button type="button" class="gallery-filter-btn" data-filter="elderly">Elderly Care</button>
                <button type="button" class="gallery-filter-btn" data-filter="medical">Medical Relief</button>
            </div>

            <div class="gallery-grid" id="galleryGrid">
                <?php foreach ($galleryItems as $index => $item): ?>
                    <?php
                        $isSensitive = !empty($item['is_sensitive']);
                        $delay = (($index % 3) + 1) * 80;
                        $badge = $badgeLabels[$item['category']] ?? ucfirst((string)$item['category']);
                        $itemClasses = 'gallery-item' . ($isSensitive ? ' is-sensitive-locked' : '');
                    ?>
                    <div class="<?php echo $itemClasses; ?>"
                         data-category="<?php echo e($item['category']); ?>"
                         data-src="<?php echo e($item['image_path']); ?>"
                         data-title="<?php echo e($item['title']); ?>"
                         data-caption="<?php echo e($item['caption']); ?>"
                         data-aos="fade-up"
                         data-aos-delay="<?php echo $delay; ?>">

                        <span class="badge bg-dark bg-opacity-75 text-white rounded-pill px-3 py-1 gallery-cat-badge">
                            <?php echo e($badge); ?>
                        </span>

                        <img src="<?php echo e($item['image_path']); ?>" alt="<?php echo e($item['title']); ?>" loading="lazy">

                        <?php if ($isSensitive): ?>
                            <div class="sensitive-gate">
                                <div class="bg-danger bg-opacity-25 text-white rounded-circle d-flex align-items-center justify-content-center mb-3" style="width: 52px; height: 52px;">
                                    <i class="fa-solid fa-eye-slash fs-4"></i>
                                </div>
                                <h6 class="fw-bold text-white mb-1">Medical Case Documentation</h6>
                                <p class="small text-white-50 mb-3" style="max-width: 240px;">Contains close-up clinical imagery of a child patient requiring medical aid.</p>
                                <button type="button" class="btn btn-sm btn-light rounded-pill px-3 fw-semibold js-reveal-btn">
                                    <i class="fa-regular fa-eye me-1"></i> Click to View
                                </button>
                            </div>
                            <button type="button" class="btn btn-sm btn-dark bg-opacity-75 text-white sensitive-rehide-btn js-hide-btn" aria-label="Hide medical photo">
                                <i class="fa-solid fa-eye-slash"></i> Hide
                            </button>
                        <?php endif; ?>

                        <div class="gallery-overlay">
                            <h5 class="fw-bold text-white mb-0"><?php echo e($item['title']); ?></h5>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Lightbox Modal -->
    <div class="modal fade" id="galleryLightboxModal" tabindex="-1" aria-labelledby="galleryLightboxTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content bg-dark text-white border-0 rounded-4 overflow-hidden">
                <div class="modal-header border-bottom border-secondary border-opacity-25">
                    <h5 class="modal-title fw-bold text-white" id="galleryLightboxTitle"></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0 text-center bg-black">
                    <img id="galleryLightboxImg" src="" alt="" class="img-fluid" style="max-height: 75vh; object-fit: contain;">
                </div>
                <div class="modal-footer border-top border-secondary border-opacity-25 justify-content-start">
                    <p id="galleryLightboxCaption" class="small text-white-50 mb-0"></p>
                </div>
            </div>
        </div>
    </div>

<?php
$extraScripts = '
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const filterButtons = document.querySelectorAll(".gallery-filter-btn");
            const galleryItems = document.querySelectorAll("#galleryGrid .gallery-item");
            const lightboxEl = document.getElementById("galleryLightboxModal");
            const lightboxModal = lightboxEl ? new bootstrap.Modal(lightboxEl) : null;
            const lightboxImg = document.getElementById("galleryLightboxImg");
            const lightboxTitle = document.getElementById("galleryLightboxTitle");
            const lightboxCaption = document.getElementById("galleryLightboxCaption");

            filterButtons.forEach(function (btn) {
                btn.addEventListener("click", function () {
                    filterButtons.forEach(function (b) { b.classList.remove("active"); });
                    btn.classList.add("active");
                    const filter = btn.getAttribute("data-filter");

                    galleryItems.forEach(function (item) {
                        const match = filter === "all" || item.getAttribute("data-category") === filter;
                        item.classList.toggle("is-hidden", !match);
                    });
                });
            });

            galleryItems.forEach(function (item) {
                const revealBtn = item.querySelector(".js-reveal-btn");
                const hideBtn = item.querySelector(".js-hide-btn");

                if (revealBtn) {
                    revealBtn.addEventListener("click", function (e) {
                        e.stopPropagation();
                        item.classList.remove("is-sensitive-locked");
                        item.classList.add("is-sensitive-revealed");
                    });
                }

                if (hideBtn) {
                    hideBtn.addEventListener("click", function (e) {
                        e.stopPropagation();
                        item.classList.add("is-sensitive-locked");
                        item.classList.remove("is-sensitive-revealed");
                    });
                }

                item.addEventListener("click", function () {
                    if (item.classList.contains("is-sensitive-locked")) {
                        item.classList.remove("is-sensitive-locked");
                        item.classList.add("is-sensitive-revealed");
                        return;
                    }
                    if (!lightboxModal) return;
                    lightboxImg.src = item.getAttribute("data-src");
                    lightboxImg.alt = item.getAttribute("data-title");
                    lightboxTitle.textContent = item.getAttribute("data-title");
                    lightboxCaption.textContent = item.getAttribute("data-caption");
                    lightboxModal.show();
                });
            });
        });
    </script>
';
render_cta_band();
include __DIR__ . '/includes/footer.php';
?>
