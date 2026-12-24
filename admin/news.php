<?php
$adminActive = 'news';
$adminHeading = 'News & Updates Management';
require_once __DIR__ . '/includes/layout_top.php';

$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $title = clean_str($_POST['title'] ?? '', 200);
        $cat = clean_str($_POST['category'] ?? 'Updates', 80);
        $loc = clean_str($_POST['location'] ?? 'Haldwani, Uttarakhand', 120);
        $date = clean_str($_POST['event_date'] ?? date('Y-m-d'), 20);
        $summary = clean_str($_POST['summary'] ?? '', 1000);
        $cover = clean_str($_POST['cover_image'] ?? 'images/Bhavika_office.jpg', 255);
        $status = clean_str($_POST['status'] ?? 'published', 20);

        if ($title !== '' && $summary !== '') {
            $slug = slugify($title) . '-' . random_int(10, 99);
            $pdo->prepare(
                'INSERT INTO news_updates (title, slug, category, location, event_date, summary, cover_image, status, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$title, $slug, $cat, $loc, $date, $summary, $cover, $status, (int)$adminUser['id']]);
            audit_log('news_created', 'news_update', $slug, ['title' => $title]);
            flash_set('success', 'News update created.');
        }
    } elseif ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE news_updates SET status = IF(status="published","draft","published") WHERE id = ?')->execute([$id]);
        flash_set('success', 'Status toggled.');
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM news_updates WHERE id = ?')->execute([$id]);
        flash_set('success', 'News item deleted.');
    }
    header('Location: news.php');
    exit;
}

$newsList = $pdo->query('SELECT * FROM news_updates ORDER BY event_date DESC, id DESC')->fetchAll();
?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-3 p-3">
            <h2 class="h6 fw-bold mb-3">Publish News Update</h2>
            <form method="POST">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="create">
                <div class="mb-2"><label class="form-label small fw-bold">Headline *</label><input type="text" name="title" class="form-control form-control-sm" required></div>
                <div class="mb-2"><label class="form-label small fw-bold">Category</label><input type="text" name="category" class="form-control form-control-sm" value="Community Welfare"></div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label small fw-bold">Location</label><input type="text" name="location" class="form-control form-control-sm" value="Haldwani"></div>
                    <div class="col-6"><label class="form-label small fw-bold">Date</label><input type="date" name="event_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>"></div>
                </div>
                <div class="mb-2"><label class="form-label small fw-bold">Cover Image Path</label><input type="text" name="cover_image" class="form-control form-control-sm" value="images/foundation_team_group.jpg"></div>
                <div class="mb-2"><label class="form-label small fw-bold">Summary *</label><textarea name="summary" rows="3" class="form-control form-control-sm" required></textarea></div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Status</label>
                    <select name="status" class="form-select form-select-sm"><option value="published">Published</option><option value="draft">Draft</option></select>
                </div>
                <button type="submit" class="btn btn-success btn-sm w-100 fw-bold">Save News</button>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-3 p-3">
            <h2 class="h6 fw-bold mb-3">All News Updates</h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead><tr><th>Date</th><th>Title</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($newsList as $n): ?>
                            <tr>
                                <td class="small"><?php echo e($n['event_date']); ?></td>
                                <td class="small"><strong><?php echo e($n['title']); ?></strong><br><span class="text-muted"><?php echo e($n['category']); ?></span></td>
                                <td><span class="badge bg-<?php echo $n['status']==='published'?'success':'secondary'; ?>"><?php echo e($n['status']); ?></span></td>
                                <td class="d-flex gap-1">
                                    <form method="POST">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="id" value="<?php echo (int)$n['id']; ?>">
                                        <button class="btn btn-sm btn-outline-primary" type="submit">Toggle</button>
                                    </form>
                                    <form method="POST" onsubmit="return confirm('Delete this news item?');">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo (int)$n['id']; ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
