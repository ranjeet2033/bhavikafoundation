<?php
$pageTitle = "Photo Gallery | Bhavika Welfare Foundation";
$pageDescription = "View the impact of our fieldwork through our photo gallery — center inaugurations, elderly care drives, and medical relief outreach.";
$activePage = "gallery";

$galleryItems = [
    [
        'src' => 'images/foundation_ribbon_cutting.jpg',
        'alt' => 'Bhavika Welfare Foundation Center Inauguration Ribbon Cutting',
        'title' => 'Foundation Center Inauguration',
        'caption' => 'Ribbon-cutting ceremony marking the launch of our community welfare center.',
        'category' => 'events',
        'badge' => 'Events & Center',
        'sensitive' => false,
    ],
    [
        'src' => 'images/foundation_team_group.jpg',
        'alt' => 'Bhavika Welfare Foundation Leadership and Team Group Photo',
        'title' => 'Leadership & Community Team',
        'caption' => 'Directors, volunteers, and community well-wishers together at our center launch.',
        'category' => 'events',
        'badge' => 'Events & Center',
        'sensitive' => false,
    ],
    [
        'src' => 'images/foundation_welcome_bouquet.jpg',
        'alt' => 'Director Mrs. Babita Welcoming Chief Guest with Bouquet',
        'title' => 'Welcoming Our Dignitaries',
        'caption' => 'Director Mrs. Babita greeting our honored guest at the foundation ceremony.',
        'category' => 'events',
        'badge' => 'Events & Center',
        'sensitive' => false,
    ],
    [
        'src' => 'images/vriddha_ashram_gathering.jpg',
        'alt' => 'Bhavika Welfare Foundation Visit to Vriddha Ashram',
        'title' => 'Vriddha Ashram Community Visit',
        'caption' => 'Spending quality time and listening to elderly residents at the old age home.',
        'category' => 'elderly',
        'badge' => 'Elderly Care',
        'sensitive' => false,
    ],
    [
        'src' => 'images/elders_blessing_volunteer.jpg',
        'alt' => 'Elderly Resident Blessing Volunteer at Vriddha Ashram',
        'title' => 'Blessings & Warmth Drive',
        'caption' => 'Distributing warm shawls and receiving heartfelt blessings from senior residents.',
        'category' => 'elderly',
        'badge' => 'Elderly Care',
        'sensitive' => false,
    ],
    [
        'src' => 'images/elders_sweets_distribution.jpg',
        'alt' => 'Volunteer Sharing Sweets and Snacks with Elderly Woman',
        'title' => 'Sweets & Refreshment Distribution',
        'caption' => 'Sharing sweets and tea snacks with elderly residents during our care visit.',
        'category' => 'elderly',
        'badge' => 'Elderly Care',
        'sensitive' => false,
    ],
    [
        'src' => 'images/medical_aid_home_visit_1.jpg',
        'alt' => 'Medical Relief Home Visit with Child and Father',
        'title' => 'Child Medical Relief Outreach',
        'caption' => 'Home visit to assess urgent surgical and medical assistance for a young girl.',
        'category' => 'medical',
        'badge' => 'Medical Relief',
        'sensitive' => false,
    ],
    [
        'src' => 'images/medical_aid_home_visit_2.jpg',
        'alt' => 'Father and Daughter During Foundation Medical Assessment',
        'title' => 'Family Care & Case Support',
        'caption' => 'Standing beside underprivileged families to coordinate specialized treatment.',
        'category' => 'medical',
        'badge' => 'Medical Relief',
        'sensitive' => false,
    ],
    [
        'src' => 'images/medical_aid_dressing_care.jpg',
        'alt' => 'Caregiver Tending to Child Medical Dressing at Home',
        'title' => 'Post-Surgery Care & Support',
        'caption' => 'Supporting ongoing wound care, hygiene supplies, and medical follow-ups at home.',
        'category' => 'medical',
        'badge' => 'Medical Relief',
        'sensitive' => false,
    ],
    [
        'src' => 'images/medical_aid_closeup_1.jpg',
        'alt' => 'Medical Case Documentation - Abdominal Stoma Assessment',
        'title' => 'Medical Case Documentation (1)',
        'caption' => 'Clinical documentation used to arrange urgent pediatric surgical care.',
        'category' => 'medical',
        'badge' => 'Medical Relief',
        'sensitive' => true,
    ],
    [
        'src' => 'images/medical_aid_closeup_2.jpg',
        'alt' => 'Medical Case Documentation - Physical Health Check',
        'title' => 'Medical Case Documentation (2)',
        'caption' => 'Field health assessment documented for medical aid sponsorship.',
        'category' => 'medical',
        'badge' => 'Medical Relief',
        'sensitive' => true,
    ],
    [
        'src' => 'images/medical_aid_closeup_3.jpg',
        'alt' => 'Medical Case Documentation - Stoma Care Need',
        'title' => 'Medical Case Documentation (3)',
        'caption' => 'Medical review showing critical need for stoma supplies and follow-up treatment.',
        'category' => 'medical',
        'badge' => 'Medical Relief',
        'sensitive' => true,
    ],
    [
        'src' => 'images/Bhavika_office.jpg',
        'alt' => 'Bhavika Welfare Foundation Office',
        'title' => 'Foundation Headquarters',
        'caption' => 'Bhavika Welfare Foundation office and community support hub.',
        'category' => 'events',
        'badge' => 'Events & Center',
        'sensitive' => false,
    ],
];

$extraHead = '
    <style>
        .gallery-filter-btn {
            border: 1px solid rgba(15, 23, 42, 0.12);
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
            background: #0f172a;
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
            background: linear-gradient(to top, rgba(15, 23, 42, 0.92) 0%, rgba(15, 23, 42, 0.55) 65%, transparent 100%);
            padding: 2rem 1.25rem 1.25rem;
            color: white;
            opacity: 0;
            transition: opacity 0.3s ease;
            pointer-events: none;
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
            background: rgba(15, 23, 42, 0.55);
            color: #ffffff;
            z-index: 3;
            transition: opacity 0.25s ease;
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
                padding: 1.2rem 1rem 0.8rem !important;
            }
        }
    </style>
';
include 'includes/header.php';
?>

    <!-- Page Header -->
    <header class="page-header bg-white">
        <div class="container" data-aos="fade-up">
            <span class="eyebrow-tag">Our Impact in Pictures</span>
            <h1 class="page-header-title">Photo <span class="text-gradient">Gallery</span></h1>
            <p class="lead text-muted mx-auto" style="max-width: 680px; font-size: 1.05rem;">A genuine visual journey through our center inauguration, Vriddha Ashram elderly care visits, and grassroots medical relief outreach.</p>
        </div>
    </header>

    <!-- Gallery Section -->
    <section class="section-padding bg-canvas position-relative">
        <div class="container">

            <!-- Category Filters -->
            <div class="d-flex flex-wrap justify-content-center gap-2 mb-5" data-aos="fade-up">
                <button type="button" class="gallery-filter-btn active" data-filter="all">All Photos (<?php echo count($galleryItems); ?>)</button>
                <button type="button" class="gallery-filter-btn" data-filter="events">Events &amp; Center</button>
                <button type="button" class="gallery-filter-btn" data-filter="elderly">Elderly Care</button>
                <button type="button" class="gallery-filter-btn" data-filter="medical">Medical Relief</button>
            </div>

            <div class="gallery-grid" id="galleryGrid">
                <?php foreach ($galleryItems as $index => $item): ?>
                    <?php
                        $isSensitive = !empty($item['sensitive']);
                        $delay = (($index % 3) + 1) * 100;
                        $itemClasses = 'gallery-item' . ($isSensitive ? ' is-sensitive-locked' : '');
                    ?>
                    <div class="<?php echo $itemClasses; ?>"
                         data-category="<?php echo htmlspecialchars($item['category']); ?>"
                         data-sensitive="<?php echo $isSensitive ? 'true' : 'false'; ?>"
                         data-src="<?php echo htmlspecialchars($item['src']); ?>"
                         data-title="<?php echo htmlspecialchars($item['title']); ?>"
                         data-caption="<?php echo htmlspecialchars($item['caption']); ?>"
                         data-aos="fade-up"
                         data-aos-delay="<?php echo $delay; ?>">

                        <span class="badge bg-dark bg-opacity-75 text-white rounded-pill px-3 py-1 gallery-cat-badge">
                            <?php echo htmlspecialchars($item['badge']); ?>
                        </span>

                        <img src="<?php echo htmlspecialchars($item['src']); ?>" alt="<?php echo htmlspecialchars($item['alt']); ?>" loading="lazy">

                        <?php if ($isSensitive): ?>
                            <div class="sensitive-gate">
                                <div class="bg-danger bg-opacity-25 text-white rounded-circle d-flex align-items-center justify-content-center mb-3" style="width: 52px; height: 52px;">
                                    <i class="fa-solid fa-eye-slash fs-4"></i>
                                </div>
                                <h6 class="fw-bold mb-1">Medical Case Documentation</h6>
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
                            <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($item['title']); ?></h5>
                            <p class="small mb-0 text-white-50"><?php echo htmlspecialchars($item['caption']); ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="text-center mt-5 pt-4">
                <p class="text-muted mb-4">Would you like to support our medical relief and elderly care initiatives?</p>
                <div class="d-flex flex-wrap justify-content-center gap-3">
                    <a href="donate.php" class="btn btn-pill btn-pill-accent px-5"><i class="fa-solid fa-heart me-2"></i> Support a Cause</a>
                    <a href="contact.php" class="btn btn-pill btn-pill-primary px-5">Contact to Visit</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Lightbox Modal -->
    <div class="modal fade" id="galleryLightboxModal" tabindex="-1" aria-labelledby="galleryLightboxTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content bg-dark text-white border-0 rounded-4 overflow-hidden">
                <div class="modal-header border-bottom border-secondary border-opacity-25">
                    <h5 class="modal-title fw-bold" id="galleryLightboxTitle"></h5>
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
include 'includes/footer.php';
?>
