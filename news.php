<?php
$pageTitle = "News & Updates | Bhavika Welfare Foundation";
$pageDescription = "Latest verified updates, community outreach milestones, and announcements from Bhavika Welfare Foundation.";
$activePage = "news";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/components.php';

$newsList = db()->query("SELECT * FROM news_updates WHERE status = 'published' ORDER BY event_date DESC, id DESC")->fetchAll();
?>

<?php render_page_header('Latest Announcements', 'News &amp; <span class="text-gradient">Updates</span>', 'Follow verified milestones, field drives, and community announcements from Bhavika Welfare Foundation.'); ?>

    <section class="section-padding bg-canvas">
        <div class="container">
            <div class="row g-4">
                <?php if (empty($newsList)): ?>
                    <div class="col-12">
                        <div class="card-corporate p-5 text-center">
                            <p class="text-muted mb-0">No news updates published yet.</p>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($newsList as $idx => $item): ?>
                        <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="<?php echo (($idx % 3) + 1) * 100; ?>">
                            <div class="card-corporate h-100 overflow-hidden d-flex flex-column">
                                <div class="position-relative">
                                    <img src="<?php echo e($item['cover_image'] ?: 'images/Bhavika_office.jpg'); ?>" class="w-100 object-fit-cover" style="height: 220px; object-position: top center;" alt="<?php echo e($item['title']); ?>" loading="lazy">
                                    <span class="badge bg-success position-absolute top-0 end-0 m-3 px-3 py-2 rounded-pill fw-bold"><?php echo e($item['category']); ?></span>
                                </div>
                                <div class="p-4 d-flex flex-column flex-grow-1 justify-content-between">
                                    <div>
                                        <div class="d-flex align-items-center gap-3 text-muted small mb-2">
                                            <span><i class="fa-regular fa-calendar text-success me-1"></i> <?php echo e(date('d M Y', strtotime($item['event_date']))); ?></span>
                                            <span><i class="fa-solid fa-location-dot text-success me-1"></i> <?php echo e($item['location']); ?></span>
                                        </div>
                                        <h3 class="fw-bold h5 mb-2"><?php echo e($item['title']); ?></h3>
                                        <p class="text-muted small lh-lg mb-3"><?php echo e($item['summary']); ?></p>
                                    </div>
                                    <a href="contact.php" class="btn btn-sm btn-pill btn-pill-outline align-self-start">Contact Office</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

<?php render_cta_band(); ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
