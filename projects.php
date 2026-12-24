<?php
$pageTitle = "Projects & Activities | Bhavika Welfare Foundation";
$pageDescription = "Explore active and planned CSR and community welfare projects by Bhavika Welfare Foundation.";
$activePage = "projects";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/components.php';

$focusFilter = clean_str($_GET['focus'] ?? 'all', 60);
$pdo = db();
if ($focusFilter !== 'all' && $focusFilter !== '') {
    $stmt = $pdo->prepare('SELECT * FROM csr_projects WHERE focus_area = ? ORDER BY id DESC');
    $stmt->execute([$focusFilter]);
    $projects = $stmt->fetchAll();
} else {
    $projects = $pdo->query('SELECT * FROM csr_projects ORDER BY id DESC')->fetchAll();
}
$focusAreas = ['all' => 'All Projects', 'Healthcare' => 'Healthcare', 'Education' => 'Education', 'Women Empowerment' => 'Women Empowerment', 'Community Development' => 'Community Development'];
?>

<?php render_page_header('Groundwork & Execution', 'Projects &amp; <span class="text-gradient">Activities</span>', 'Verified community projects and CSR initiatives managed transparently through Bhavika Welfare Foundation.'); ?>

    <section class="section-padding bg-canvas">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-center gap-2 mb-5">
                <?php foreach ($focusAreas as $key => $label): ?>
                    <a href="projects.php?focus=<?php echo urlencode($key); ?>"
                       class="btn btn-sm rounded-pill px-4 py-2 fw-semibold <?php echo ($focusFilter === $key) ? 'btn-success text-white' : 'btn-outline-success bg-white'; ?>">
                        <?php echo e($label); ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="row g-4">
                <?php if (empty($projects)): ?>
                    <div class="col-12">
                        <div class="card-corporate p-5 text-center">
                            <p class="text-muted mb-0">No projects found in this category yet.</p>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($projects as $p): ?>
                        <div class="col-md-6 col-lg-4" data-aos="fade-up">
                            <div class="card-corporate h-100 overflow-hidden d-flex flex-column">
                                <img src="<?php echo e($p['cover_image'] ?: 'images/Bhavika_office.jpg'); ?>" class="w-100 object-fit-cover" style="height: 220px; object-position: top center;" alt="<?php echo e($p['title']); ?>" loading="lazy">
                                <div class="p-4 d-flex flex-column flex-grow-1 justify-content-between">
                                    <div>
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="badge bg-success bg-opacity-10 text-success rounded-pill"><?php echo e($p['focus_area']); ?></span>
                                            <span class="badge bg-light text-dark border text-uppercase" style="font-size:0.7rem;"><?php echo e($p['status']); ?></span>
                                        </div>
                                        <small class="text-muted d-block mb-1"><?php echo e($p['project_code']); ?></small>
                                        <h3 class="h5 fw-bold mb-2"><?php echo e($p['title']); ?></h3>
                                        <p class="text-muted small mb-3"><?php echo e($p['summary']); ?></p>
                                    </div>
                                    <div class="border-top pt-3 small text-muted d-flex justify-content-between">
                                        <span><i class="fa-solid fa-location-dot text-success me-1"></i> <?php echo e($p['location']); ?></span>
                                        <?php if (!empty($p['start_date'])): ?>
                                            <span><?php echo e(date('M Y', strtotime($p['start_date']))); ?></span>
                                        <?php endif; ?>
                                    </div>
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
