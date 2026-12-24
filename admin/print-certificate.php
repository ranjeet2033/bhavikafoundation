<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
require_permission('verification');

$id = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = db()->prepare('SELECT * FROM authorized_certificates WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$ac = $stmt->fetch();
if (!$ac) {
    exit('Certificate not found.');
}

$verifyUrl = app_url('verify/?t=' . urlencode($ac['qr_token']));
$qrUri = qr_svg_data_uri($verifyUrl);
$logoUri = local_image_data_uri('images/logo.jpg');
$tokenShort = strtoupper(substr((string)$ac['qr_token'], 0, 12));
$statusBg = $ac['status'] === 'active' ? '#16A34A' : '#DC2626';

ob_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo e($ac['certificate_no']); ?></title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, Helvetica, sans-serif; color: #0F172A; margin: 0; padding: 24px 16px; background: #0B1912; }
        .toolbar { text-align: center; margin-bottom: 18px; }
        .btn-act { display: inline-block; padding: 9px 20px; border-radius: 999px; text-decoration: none; font-size: 13px; font-weight: bold; border: none; cursor: pointer; margin: 0 5px; }
        .outer-frame { max-width: 800px; margin: 0 auto; background: #FFFFFF; border: 3px solid #14532D; border-radius: 14px; overflow: hidden; box-shadow: 0 20px 44px rgba(0,0,0,0.45); }
        .tech-banner { background: #071E12; background-image: linear-gradient(135deg, #071E12 0%, #14532D 100%); color: #FFFFFF; padding: 18px 28px; border-bottom: 4px solid #22C55E; }
        .banner-table { width: 100%; border-collapse: collapse; }
        .banner-table td { vertical-align: middle; padding: 0; }
        .status-pill { display: inline-block; padding: 4px 12px; border-radius: 999px; font-size: 9.5px; font-weight: bold; letter-spacing: 1px; color: #FFFFFF; background: <?php echo $statusBg; ?>; }
        .inner-body { padding: 30px 34px 24px 34px; border: 1px solid #DCFCE7; margin: 12px; border-radius: 10px; background: #FFFFFF; text-align: center; }
        .doc-kicker { display: inline-block; font-size: 9px; font-weight: bold; letter-spacing: 1.4px; color: #15803D; background: #DCFCE7; padding: 4px 12px; border-radius: 999px; margin-bottom: 8px; }
        .doc-title { font-size: 22px; font-weight: bold; color: #071E12; letter-spacing: 1.4px; text-transform: uppercase; margin: 0 0 18px 0; }
        .recipient-box { background: #F8FAFC; border: 1px solid #CBD5E1; border-top: 4px solid #22C55E; border-radius: 10px; padding: 18px 20px; margin: 16px auto; }
        .remarks-box { background: #ECFDF5; border: 1px solid #BBF7D0; border-radius: 8px; padding: 12px 16px; font-size: 12.5px; line-height: 1.65; color: #064E3B; margin: 16px 0; text-align: left; }
        .mono { font-family: DejaVu Sans Mono, Consolas, monospace; }
        .footer-bar { background: #071E12; color: #CBD5E1; padding: 10px 28px; font-size: 9.5px; }
        @media print { body { background: #FFFFFF; padding: 0; } .toolbar { display: none; } .outer-frame { box-shadow: none; } }
    </style>
</head>
<body>
<?php if (!isset($_GET['pdf'])): ?>
    <div class="toolbar">
        <button onclick="window.print()" class="btn-act" style="background:#22C55E;color:#052E16;">Print Certificate</button>
        <a href="print-certificate.php?id=<?php echo (int)$ac['id']; ?>&pdf=1" class="btn-act" style="background:#0F3D24;color:#fff;border:1px solid #22C55E;">Download PDF</a>
        <a href="../verify/?t=<?php echo urlencode($ac['qr_token']); ?>" target="_blank" class="btn-act" style="background:transparent;color:#86EFAC;border:1px solid #334155;">Open Live Verification</a>
    </div>
<?php endif; ?>

<div class="outer-frame">
    <div class="tech-banner">
        <table class="banner-table">
            <tr>
                <td style="width:52px;text-align:left;">
                    <?php if ($logoUri): ?><img src="<?php echo $logoUri; ?>" alt="Logo" style="height:46px;width:46px;background:#fff;padding:2px;border-radius:8px;object-fit:cover;"><?php endif; ?>
                </td>
                <td style="padding-left:12px;text-align:left;">
                    <div style="font-size:16px;font-weight:bold;letter-spacing:0.7px;">BHAVIKA WELFARE FOUNDATION</div>
                    <div style="font-size:9.5px;color:#86EFAC;letter-spacing:1px;">SECTION 8 NON-PROFIT &bull; DIGITAL CREDENTIAL REGISTRY</div>
                </td>
                <td style="text-align:right;">
                    <span class="status-pill"><?php echo strtoupper(e($ac['status'])); ?></span>
                    <div class="mono" style="font-size:9.5px;color:#CBD5E1;margin-top:4px;"><?php echo e($ac['certificate_no']); ?></div>
                </td>
            </tr>
        </table>
    </div>

    <div class="inner-body">
        <div class="doc-kicker">CRYPTOGRAPHICALLY VERIFIED CREDENTIAL</div>
        <h1 class="doc-title"><?php echo e($ac['certificate_type']); ?></h1>

        <div class="recipient-box">
            <div style="font-size:11px;color:#64748B;text-transform:uppercase;letter-spacing:0.8px;font-weight:bold;">This Certificate is Proudly Presented To</div>
            <div style="font-size:22px;font-weight:bold;color:#071E12;margin:6px 0;"><?php echo e($ac['recipient_name']); ?></div>
            <?php if (!empty($ac['designation_or_role'])): ?>
                <div style="font-size:13px;font-weight:bold;color:#15803D;"><?php echo e($ac['designation_or_role']); ?></div>
            <?php endif; ?>
            <div class="mono" style="font-size:10.5px;color:#475569;margin-top:6px;">
                Issued: <?php echo e(date('d M Y', strtotime($ac['issue_date']))); ?>
                <?php if (!empty($ac['expiry_date'])): ?> &bull; Valid Until: <?php echo e(date('d M Y', strtotime($ac['expiry_date']))); ?><?php endif; ?>
            </div>
        </div>

        <?php if (!empty($ac['remarks'])): ?>
            <div class="remarks-box">
                <strong>Citation &amp; Remarks:</strong><br>
                <?php echo nl2br(e($ac['remarks'])); ?>
            </div>
        <?php endif; ?>

        <table style="width:100%;border-top:1px solid #E2E8F0;padding-top:16px;margin-top:22px;text-align:left;">
            <tr>
                <td style="vertical-align:bottom;font-size:12px;">
                    <strong>For Bhavika Welfare Foundation</strong><br><br><br>
                    <strong style="color:#071E12;font-size:13px;"><?php echo e($ac['authorized_signatory']); ?></strong><br>
                    <span style="color:#64748b;font-size:10.5px;">Authorized Signatory &bull; bhavikafoundation.in</span>
                </td>
                <td style="text-align:right;width:165px;vertical-align:bottom;">
                    <?php if ($qrUri !== ''): ?>
                        <div style="display:inline-block;padding:6px;border:2px solid #22C55E;border-radius:8px;background:#F8FAFC;">
                            <img src="<?php echo $qrUri; ?>" alt="QR" style="width:88px;height:88px;display:block;">
                        </div>
                    <?php endif; ?>
                    <div class="mono" style="font-size:8.5px;color:#475569;margin-top:4px;">TOKEN #<?php echo e($tokenShort); ?><br>bhavikafoundation.in/verify/</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="footer-bar">
        <table style="width:100%;border-collapse:collapse;">
            <tr>
                <td style="text-align:left;color:#4ADE80;font-weight:bold;">HEALING LIVES, BUILDING HOPE</td>
                <td style="text-align:right;">CIN: <?php echo e(get_setting('cin_number', 'U88900UT2026NPL021986')); ?> &bull; Haldwani, Uttarakhand</td>
            </tr>
        </table>
    </div>
</div>
</body>
</html>
<?php
$html = ob_get_clean();
if (isset($_GET['pdf'])) {
    $fname = preg_replace('/[^A-Za-z0-9_-]+/', '_', $ac['certificate_no']) . '.pdf';
    stream_pdf_from_html($html, $fname);
}
echo $html;
