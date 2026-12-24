<?php
$adminActive = 'gallery';
$adminHeading = 'Gallery Management';
require_once __DIR__ . '/includes/layout_top.php';

$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'upload') {
        $title = clean_str($_POST['title'] ?? '', 160);
        $caption = clean_str($_POST['caption'] ?? '', 255);
        $category = clean_str($_POST['category'] ?? 'events', 20);
        $isSensitive = isset($_POST['is_sensitive']) ? 1 : 0;

        if ($title !== '' && !empty($_FILES['photo']['tmp_name'])) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = (string)$finfo->file($_FILES['photo']['tmp_name']);
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (isset($allowed[$mime]) && $_FILES['photo']['size'] <= 5 * 1024 * 1024) {
                $fname = 'gal_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
                if (move_uploaded_file($_FILES['photo']['tmp_name'], BWF_ROOT . '/images/' . $fname)) {
                    $pdo->prepare(
                        'INSERT INTO gallery_items (title, caption, category, image_path, is_sensitive, display_order, status)
                         VALUES (?, ?, ?, ?, ?, 1, "active")'
                    )->execute([$title, $caption, $category, 'images/' . $fname, $isSensitive]);
                    audit_log('gallery_uploaded', 'gallery_item', $fname, ['title' => $title]);
                    flash_set('success', 'Photo added to gallery.');
                }
            } else {
                flash_set('danger', 'Invalid image format or file too large (max 5 MB).');
            }
        }
    } elseif ($action === 'toggle_status') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE gallery_items SET status = IF(status="active","hidden","active") WHERE id = ?')->execute([$id]);
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM gallery_items WHERE id = ?')->execute([$id]);
        flash_set('success', 'Gallery entry removed.');
    }
    header('Location: gallery.php');
    exit;
}

$items = $pdo->query('SELECT * FROM gallery_items ORDER BY display_order ASC, id DESC')->fetchAll();
?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-3 p-3">
            <h2 class="h6 fw-bold mb-3">Upload New Gallery Photo</h2>
            <form method="POST" enctype="multipart/form-data">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="upload">
                <div class="mb-2"><label class="form-label small fw-bold">Title *</label><input type="text" name="title" class="form-control form-control-sm" required></div>
                <div class="mb-2"><label class="form-label small fw-bold">Caption</label><input type="text" name="caption" class="form-control form-control-sm"></div>
                <div class="mb-2">
                    <label class="form-label small fw-bold">Category</label>
                    <select name="category" class="form-select form-select-sm">
                        <option value="events">Events &amp; Center</option>
                        <option value="elderly">Elderly Care</option>
                        <option value="medical">Medical Relief</option>
                        <option value="programs">Programs</option>
                    </select>
                </div>
                <div class="mb-2"><label class="form-label small fw-bold">Photo (JPG/PNG/WebP, max 5MB) *</label><input type="file" name="photo" class="form-control form-control-sm" accept="image/*" required></div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="is_sensitive" id="isSensitiveCheck">
                    <label class="form-check-label small" for="isSensitiveCheck">Apply medical privacy blur filter</label>
                </div>
                <button type="submit" class="btn btn-success btn-sm w-100 fw-bold">Upload Photo</button>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-3 p-3">
            <h2 class="h6 fw-bold mb-3">Gallery Items (<?php echo count($items); ?>)</h2>
            <div class="row g-3">
                <?php foreach ($items as $it): ?>
                    <div class="col-sm-6 col-md-4">
                        <div class="border rounded-3 overflow-hidden bg-white h-100 d-flex flex-column justify-content-between">
                            <img src="../<?php echo e($it['image_path']); ?>" class="w-100 object-fit-cover" style="height: 130px;" alt="">
                            <div class="p-2">
                                <div class="small fw-bold text-truncate"><?php echo e($it['title']); ?></div>
                                <div class="small text-muted mb-2"><?php echo e($it['category']); ?> | <?php echo e($it['status']); ?><?php echo $it['is_sensitive'] ? ' | Blur' : ''; ?></div>
                                <div class="d-flex gap-1">
                                    <form method="POST">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="id" value="<?php echo (int)$it['id']; ?>">
                                        <button class="btn btn-sm btn-outline-secondary py-0" type="submit">Show/Hide</button>
                                    </form>
                                    <form method="POST" onsubmit="return confirm('Remove from gallery?');">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo (int)$it['id']; ?>">
                                        <button class="btn btn-sm btn-outline-danger py-0" type="submit">Delete</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
