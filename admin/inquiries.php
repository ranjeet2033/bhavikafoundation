<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
$adminUser = require_permission('inquiries');
$adminActive = 'inquiries';
$adminHeading = 'Inquiries, Volunteers, CSR & Newsletter';
require_once __DIR__ . '/includes/layout_top.php';

$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $type = $_POST['type'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $status = clean_str($_POST['status'] ?? '', 30);
    if ($type === 'contact' && in_array($status, ['new','in_progress','resolved'], true)) {
        $pdo->prepare('UPDATE contact_inquiries SET status = ? WHERE id = ?')->execute([$status, $id]);
        flash_set('success', 'Inquiry status updated.');
    } elseif ($type === 'volunteer' && in_array($status, ['pending','approved','rejected'], true)) {
        $pdo->prepare('UPDATE volunteer_applications SET status = ? WHERE id = ?')->execute([$status, $id]);
        flash_set('success', 'Volunteer status updated.');
    } elseif ($type === 'csr' && in_array($status, ['new','reviewing','partnered','closed'], true)) {
        $pdo->prepare('UPDATE csr_inquiries SET status = ? WHERE id = ?')->execute([$status, $id]);
        flash_set('success', 'CSR inquiry updated.');
    }
    header('Location: inquiries.php');
    exit;
}

$contacts = $pdo->query('SELECT * FROM contact_inquiries ORDER BY id DESC')->fetchAll();
$volunteers = $pdo->query('SELECT * FROM volunteer_applications ORDER BY id DESC')->fetchAll();
$csr = $pdo->query('SELECT * FROM csr_inquiries ORDER BY id DESC')->fetchAll();
$newsletters = $pdo->query('SELECT * FROM newsletter_subscribers ORDER BY id DESC')->fetchAll();
?>

<div class="card border-0 shadow-sm rounded-3 p-3 mb-4">
    <h2 class="h6 fw-bold mb-3">Contact Inquiries (<?php echo count($contacts); ?>)</h2>
    <?php if (empty($contacts)): ?>
        <p class="small text-muted mb-0">No contact messages yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm align-middle">
                <thead><tr><th>Date</th><th>Name &amp; Contact</th><th>Subject &amp; Message</th><th>Status</th></tr></thead>
                <tbody>
                    <?php foreach ($contacts as $c): ?>
                        <tr>
                            <td class="small text-nowrap"><?php echo e(date('d M Y', strtotime($c['created_at']))); ?></td>
                            <td class="small"><strong><?php echo e($c['first_name'] . ' ' . $c['last_name']); ?></strong><br><?php echo e($c['email']); ?><br><?php echo e($c['phone']); ?></td>
                            <td class="small"><strong><?php echo e($c['subject']); ?></strong><br><?php echo e($c['message']); ?></td>
                            <td>
                                <form method="POST" class="d-flex gap-1">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="type" value="contact">
                                    <input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>">
                                    <select name="status" class="form-select form-select-sm" style="width:120px;">
                                        <?php foreach (['new','in_progress','resolved'] as $st): ?>
                                            <option value="<?php echo e($st); ?>" <?php echo $c['status']===$st?'selected':''; ?>><?php echo e($st); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button class="btn btn-sm btn-outline-success py-0" type="submit">Save</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-3 p-3 h-100">
            <h2 class="h6 fw-bold mb-3">Volunteer Applications (<?php echo count($volunteers); ?>)</h2>
            <?php if (empty($volunteers)): ?>
                <p class="small text-muted mb-0">No volunteer applications yet.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>Applicant</th><th>Interest &amp; Availability</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php foreach ($volunteers as $v): ?>
                                <tr>
                                    <td class="small"><strong><?php echo e($v['first_name'] . ' ' . $v['last_name']); ?></strong><br><?php echo e($v['phone']); ?></td>
                                    <td class="small"><?php echo e($v['interest_area']); ?><br><span class="text-muted"><?php echo e($v['availability']); ?></span></td>
                                    <td>
                                        <form method="POST" class="d-flex gap-1">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="type" value="volunteer">
                                            <input type="hidden" name="id" value="<?php echo (int)$v['id']; ?>">
                                            <select name="status" class="form-select form-select-sm" style="width:105px;">
                                                <?php foreach (['pending','approved','rejected'] as $st): ?>
                                                    <option value="<?php echo e($st); ?>" <?php echo $v['status']===$st?'selected':''; ?>><?php echo e($st); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button class="btn btn-sm btn-outline-success py-0" type="submit">Save</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-3 p-3 h-100">
            <h2 class="h6 fw-bold mb-3">CSR Partnership Inquiries (<?php echo count($csr); ?>)</h2>
            <?php if (empty($csr)): ?>
                <p class="small text-muted mb-0">No CSR inquiries yet.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>Company</th><th>Focus &amp; Budget</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php foreach ($csr as $ci): ?>
                                <tr>
                                    <td class="small"><strong><?php echo e($ci['company_name']); ?></strong><br><?php echo e($ci['contact_person']); ?> (<?php echo e($ci['phone']); ?>)</td>
                                    <td class="small"><?php echo e($ci['focus_area']); ?><br><span class="text-muted"><?php echo e($ci['estimated_budget'] ?: 'N/A'); ?></span></td>
                                    <td>
                                        <form method="POST" class="d-flex gap-1">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="type" value="csr">
                                            <input type="hidden" name="id" value="<?php echo (int)$ci['id']; ?>">
                                            <select name="status" class="form-select form-select-sm" style="width:105px;">
                                                <?php foreach (['new','reviewing','partnered','closed'] as $st): ?>
                                                    <option value="<?php echo e($st); ?>" <?php echo $ci['status']===$st?'selected':''; ?>><?php echo e($st); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button class="btn btn-sm btn-outline-success py-0" type="submit">Save</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3 p-3">
    <h2 class="h6 fw-bold mb-2">Newsletter Subscribers (<?php echo count($newsletters); ?>)</h2>
    <?php if (empty($newsletters)): ?>
        <p class="small text-muted mb-0">No subscribers yet.</p>
    <?php else: ?>
        <div class="d-flex flex-wrap gap-2">
            <?php foreach ($newsletters as $ns): ?>
                <span class="badge bg-light text-dark border"><?php echo e($ns['email']); ?></span>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
