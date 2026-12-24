<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

$id = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = db()->prepare('SELECT cp.*, p.title AS project_title, p.project_code FROM csr_proposals cp LEFT JOIN csr_projects p ON p.id=cp.project_id WHERE cp.id = ? LIMIT 1');
$stmt->execute([$id]);
$prop = $stmt->fetch();

if (!$prop) {
    http_response_code(404);
    exit('Proposal not found.');
}

if ((int)$prop['is_public'] !== 1 && !current_admin()) {
    http_response_code(403);
    exit('Access denied.');
}

// If an uploaded PDF exists in storage/documents, stream it safely
if (!empty($prop['file_path'])) {
    $full = BWF_ROOT . '/' . ltrim((string)$prop['file_path'], '/\\');
    $base = realpath(BWF_ROOT . '/storage/documents');
    $real = realpath($full);
    if ($base && $real && str_starts_with($real, $base . DIRECTORY_SEPARATOR) && is_file($real)) {
        $fname = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string)$prop['proposal_code'] . '_' . $prop['version_label']) . '.pdf';
        header('Content-Type: application/pdf');
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: attachment; filename="' . $fname . '"');
        header('Content-Length: ' . filesize($real));
        readfile($real);
        exit;
    }
}

// Otherwise generate PDF from the proposal template
$logoUri = local_image_data_uri('images/logo.jpg');
ob_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <style>
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #1e293b; margin: 0; padding: 28px; }
        .sheet { border-top: 8px solid #14532D; border-bottom: 4px solid #22C55E; padding-top: 16px; }
        .hdr { width: 100%; border-collapse: collapse; border-bottom: 2px solid #e2e8f0; margin-bottom: 18px; }
        .hdr td { vertical-align: middle; padding-bottom: 12px; }
        .tbl { width: 100%; border-collapse: collapse; margin: 14px 0; font-size: 12px; }
        .tbl th, .tbl td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: left; }
        .tbl th { background: #f1f5f9; width: 32%; }
        .box { background: #f8fafc; border-left: 4px solid #14532D; padding: 12px 14px; margin: 14px 0; font-size: 12px; line-height: 1.6; }
    </style>
</head>
<body>
    <div class="sheet">
        <table class="hdr">
            <tr>
                <td style="width:62px;"><?php if ($logoUri): ?><img src="<?php echo $logoUri; ?>" style="height:52px;border-radius:6px;" alt="Logo"><?php endif; ?></td>
                <td style="padding-left:10px;">
                    <div style="font-size:17px;font-weight:bold;color:#14532D;">BHAVIKA WELFARE FOUNDATION</div>
                    <div style="font-size:10px;color:#15803D;font-weight:bold;">HEALING LIVES, BUILDING HOPE</div>
                    <div style="font-size:9.5px;color:#64748b;">Section 8 Company &bull; CIN: <?php echo e(get_setting('cin_number', 'U88900UT2026NPL021986')); ?></div>
                </td>
                <td style="text-align:right;font-size:10.5px;">
                    <div><strong>Ref:</strong> <?php echo e($prop['proposal_code']); ?></div>
                    <div><strong>Version:</strong> <?php echo e($prop['version_label']); ?></div>
                </td>
            </tr>
        </table>

        <h2 style="color:#14532D;margin:0 0 12px 0;"><?php echo e($prop['title']); ?></h2>

        <table class="tbl">
            <tr><th>Linked CSR Project</th><td><?php echo e($prop['project_title'] ? ($prop['project_code'] . ' — ' . $prop['project_title']) : 'General Foundation CSR Initiative'); ?></td></tr>
            <tr><th>Funding Requirement</th><td><strong style="color:#15803D;">INR <?php echo number_format((float)$prop['funding_requirement'], 2); ?></strong></td></tr>
            <tr><th>Registered Address</th><td><?php echo e(get_setting('org_address', ORG_ADDRESS)); ?></td></tr>
        </table>

        <?php if (!empty($prop['budget_details'])): ?>
            <div class="box">
                <strong>Budget Breakdown:</strong><br>
                <?php echo nl2br(e($prop['budget_details'])); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($prop['template_content'])): ?>
            <div class="box" style="border-left-color:#22C55E;">
                <strong>Proposal Overview &amp; Implementation Plan:</strong><br>
                <?php echo nl2br(e($prop['template_content'])); ?>
            </div>
        <?php endif; ?>

        <div style="margin-top:26px;border-top:1px solid #cbd5e1;padding-top:10px;font-size:10px;color:#64748b;">
            Bhavika Welfare Foundation &bull; https://bhavikafoundation.in &bull; Contact: <?php echo e(ORG_EMAIL); ?>
        </div>
    </div>
</body>
</html>
<?php
$html = ob_get_clean();
stream_pdf_from_html($html, $prop['proposal_code'] . '_' . $prop['version_label'] . '.pdf');
