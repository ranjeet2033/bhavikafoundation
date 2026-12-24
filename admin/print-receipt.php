<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
require_permission('donations');

$id = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = db()->prepare(
    'SELECT d.*, dn.full_name, dn.email, dn.phone, dn.pan_masked, p.title AS project_title
     FROM donations d
     INNER JOIN donors dn ON dn.id = d.donor_id
     LEFT JOIN csr_projects p ON p.id = d.project_id
     WHERE d.id = ? LIMIT 1'
);
$stmt->execute([$id]);
$d = $stmt->fetch();
if (!$d) {
    exit('Donation receipt not found.');
}

$verifyUrl = app_url('verify/?t=' . urlencode($d['qr_token']));
$qrUri = qr_svg_data_uri($verifyUrl);
$logoUri = local_image_data_uri('images/logo.jpg');
$show80g = ((int)$d['is_80g_eligible'] === 1) && IS_80G_REGISTERED && REG_80G_NUMBER !== '';

ob_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Donation Receipt - <?php echo e($d['receipt_no']); ?></title>
    <style>
        * { box-sizing: border-box; }
        body { background: #eef3ef; font-family: DejaVu Sans, Arial, sans-serif; color: #1e293b; margin: 0; padding: 24px; }
        .no-print { text-align: center; margin-bottom: 16px; }
        .btn-act { display: inline-block; padding: 8px 18px; border-radius: 999px; text-decoration: none; font-size: 13px; font-weight: bold; border: none; cursor: pointer; margin: 0 4px; }
        .receipt { max-width: 740px; margin: 0 auto; background: #fff; padding: 34px 36px; border-top: 8px solid #14532D; border-bottom: 4px solid #22C55E; box-shadow: 0 12px 30px rgba(15,23,42,0.08); }
        .ref-box { background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; padding: 8px 12px; font-size: 11px; text-align: left; }
        .tbl { width: 100%; border-collapse: collapse; margin: 16px 0; font-size: 12.5px; }
        .tbl th, .tbl td { border: 1px solid #cbd5e1; padding: 8px 12px; text-align: left; }
        .tbl th { background: #f1f5f9; width: 35%; }
        .note80g { background: #f0fdf4; border: 1px solid #bbf7d0; border-left: 4px solid #16A34A; padding: 10px 14px; font-size: 11.5px; margin-top: 14px; line-height: 1.5; }
        @media print { body { background: #fff; padding: 0; } .no-print { display: none; } .receipt { box-shadow: none; } }
    </style>
</head>
<body>
<?php if (!isset($_GET['pdf'])): ?>
    <div class="no-print">
        <button onclick="window.print()" class="btn-act" style="background:#14532D;color:#fff;">Print Receipt</button>
        <a href="print-receipt.php?id=<?php echo (int)$d['id']; ?>&pdf=1" class="btn-act" style="background:#16a34a;color:#fff;">Download PDF</a>
        <?php if (!empty($d['qr_token'])): ?>
            <a href="../verify/?t=<?php echo urlencode($d['qr_token']); ?>" target="_blank" class="btn-act" style="background:#fff;color:#14532D;border:1px solid #14532D;">Open Live Verification</a>
        <?php endif; ?>
    </div>
<?php endif; ?>
<div class="receipt">
    <table style="width:100%;border-collapse:collapse;border-bottom:2px solid #e2e8f0;margin-bottom:18px;">
        <tr>
            <td style="width:65px;padding-bottom:12px;"><?php if ($logoUri): ?><img src="<?php echo $logoUri; ?>" style="height:56px;border-radius:6px;" alt="Logo"><?php endif; ?></td>
            <td style="padding-left:10px;padding-bottom:12px;">
                <div style="font-size:17px;font-weight:bold;color:#14532D;">BHAVIKA WELFARE FOUNDATION</div>
                <div style="font-size:10px;color:#15803D;font-weight:bold;">HEALING LIVES, BUILDING HOPE</div>
                <div style="font-size:10px;color:#64748b;">Section 8 Company &bull; CIN: <?php echo e(get_setting('cin_number', 'U88900UT2026NPL021986')); ?></div>
                <div style="font-size:10px;color:#64748b;"><?php echo e(get_setting('org_address', ORG_ADDRESS)); ?></div>
            </td>
            <td style="width:205px;padding-bottom:12px;">
                <div class="ref-box">
                    <div><strong>Receipt:</strong> <?php echo e($d['receipt_no']); ?></div>
                    <div><strong>Status:</strong> <span style="color:<?php echo $d['status']==='paid'?'#15803D':'#B91C1C'; ?>;font-weight:bold;"><?php echo strtoupper(e($d['status'])); ?></span></div>
                </div>
            </td>
        </tr>
    </table>

    <h2 style="text-align:center;font-size:15px;text-transform:uppercase;letter-spacing:1px;color:#14532D;margin:0 0 16px 0;">Official Donation Receipt</h2>
    <table class="tbl">
        <tr><th>Donor Name</th><td><strong><?php echo e($d['full_name']); ?></strong></td></tr>
        <tr><th>Email / Mobile</th><td><?php echo e($d['email'] . ' | ' . $d['phone']); ?></td></tr>
        <?php if (!empty($d['pan_masked'])): ?><tr><th>PAN</th><td><?php echo e($d['pan_masked']); ?></td></tr><?php endif; ?>
        <tr><th>Donation Amount</th><td style="font-weight:bold;color:#14532D;font-size:14px;">INR <?php echo number_format(((int)$d['amount_paise']) / 100, 2); ?></td></tr>
        <tr><th>Donation Date</th><td><?php echo e($d['paid_at'] ? date('d M Y, h:i A', strtotime($d['paid_at'])) : date('d M Y', strtotime($d['created_at']))); ?></td></tr>
        <tr><th>Payment Reference</th><td><?php echo e(strtoupper($d['payment_gateway'])); ?> | <?php echo e($d['razorpay_payment_id'] ?: ($d['transaction_id'] ?: $d['razorpay_order_id'])); ?></td></tr>
        <tr><th>Donation Purpose</th><td><?php echo e($d['purpose'] ?: ($d['project_title'] ?: 'General Welfare Fund')); ?></td></tr>
    </table>

    <?php if ($show80g): ?>
        <div class="note80g">
            <strong>Section 80G Compliance Notice:</strong> This donation is eligible for deduction under Section 80G of the Income Tax Act, 1961 subject to statutory limits. 80G Reg. No.: <strong><?php echo e(REG_80G_NUMBER); ?></strong><?php echo REG_12AB_NUMBER !== '' ? ' | 12AB Reg. No.: <strong>' . e(REG_12AB_NUMBER) . '</strong>' : ''; ?>.
        </div>
    <?php else: ?>
        <div class="note80g" style="background:#f8fafc;border-color:#cbd5e1;border-left-color:#64748b;">
            <strong>Acknowledgment Notice:</strong> Issued by Bhavika Welfare Foundation (Section 8 Company). Tax deduction under Section 80G applies only where an active 80G registration certificate is in force.
        </div>
    <?php endif; ?>

    <table style="width:100%;margin-top:26px;border-top:1px solid #cbd5e1;padding-top:12px;">
        <tr>
            <td style="font-size:11px;color:#64748b;vertical-align:bottom;">
                Thank you for supporting our mission.<br>
                <strong style="color:#14532D;">HEALING LIVES, BUILDING HOPE</strong><br>
                https://bhavikafoundation.in
            </td>
            <td style="text-align:right;width:140px;">
                <?php if ($qrUri !== ''): ?><img src="<?php echo $qrUri; ?>" alt="QR" style="width:88px;height:88px;border:1px solid #cbd5e1;padding:3px;border-radius:4px;"><?php endif; ?>
                <div style="font-size:8.5px;color:#64748b;margin-top:2px;">Scan to Verify Receipt</div>
            </td>
        </tr>
    </table>
</div>
</body>
</html>
<?php
$html = ob_get_clean();
if (isset($_GET['pdf'])) {
    $fname = preg_replace('/[^A-Za-z0-9_-]+/', '_', $d['receipt_no']) . '.pdf';
    stream_pdf_from_html($html, $fname);
}
echo $html;
