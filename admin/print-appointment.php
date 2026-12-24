<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
require_permission('appointment_letters');

$id = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = db()->prepare(
    'SELECT al.*, e.full_name, e.emp_code
     FROM appointment_letters al
     INNER JOIN employees e ON e.id = al.employee_id
     WHERE al.id = ? LIMIT 1'
);
$stmt->execute([$id]);
$al = $stmt->fetch();
if (!$al) {
    exit('Appointment letter not found.');
}

$verifyUrl = app_url('verify/?t=' . urlencode($al['qr_token']));
$qrUri = qr_svg_data_uri($verifyUrl);
$logoUri = local_image_data_uri('images/logo.jpg');
$annualCtc = (float)$al['salary_ctc'];
$monthlyCtc = $annualCtc > 0 ? ($annualCtc / 12) : 0;
$tokenShort = strtoupper(substr((string)$al['qr_token'], 0, 12));
$isRevoked = ($al['status'] === 'revoked');
$statusBg = $isRevoked ? '#DC2626' : '#16A34A';

ob_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Appointment Letter - <?php echo e($al['letter_no']); ?></title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, Helvetica, sans-serif; color: #0F172A; margin: 0; padding: 24px 16px; background: #0B1912; }
        .toolbar { text-align: center; margin-bottom: 18px; }
        .btn-act { display: inline-block; padding: 9px 20px; border-radius: 999px; text-decoration: none; font-size: 13px; font-weight: bold; border: none; cursor: pointer; margin: 0 5px; }
        .outer-frame { max-width: 800px; margin: 0 auto; background: #FFFFFF; border: 2px solid #14532D; border-radius: 14px; overflow: hidden; box-shadow: 0 20px 44px rgba(0,0,0,0.45); }
        .tech-banner { background: #071E12; background-image: linear-gradient(135deg, #071E12 0%, #14532D 100%); color: #FFFFFF; padding: 18px 28px; border-bottom: 4px solid #22C55E; }
        .banner-table { width: 100%; border-collapse: collapse; }
        .banner-table td { vertical-align: middle; padding: 0; }
        .status-pill { display: inline-block; padding: 4px 12px; border-radius: 999px; font-size: 9.5px; font-weight: bold; letter-spacing: 1px; color: #FFFFFF; background: <?php echo $statusBg; ?>; }
        .inner-body { padding: 26px 32px 22px 32px; background: #FFFFFF; }
        .doc-kicker { display: inline-block; font-size: 9px; font-weight: bold; letter-spacing: 1.4px; color: #15803D; background: #DCFCE7; padding: 4px 12px; border-radius: 999px; margin-bottom: 6px; }
        .doc-title { font-size: 20px; font-weight: bold; color: #071E12; letter-spacing: 1.2px; text-transform: uppercase; margin: 0; }
        .recipient-box { background: #F8FAFC; border: 1px solid #CBD5E1; border-left: 4px solid #22C55E; border-radius: 8px; padding: 12px 16px; margin: 14px 0; }
        .spec-grid { width: 100%; border-collapse: separate; border-spacing: 6px; margin: 12px 0; }
        .spec-cell { background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; padding: 8px 12px; width: 50%; }
        .spec-label { font-size: 8.5px; font-weight: bold; color: #64748B; letter-spacing: 0.8px; text-transform: uppercase; margin-bottom: 2px; }
        .spec-val { font-size: 12px; font-weight: bold; color: #0F172A; }
        .terms-box { background: #ECFDF5; border: 1px solid #BBF7D0; border-radius: 8px; padding: 12px 16px; font-size: 12px; line-height: 1.6; color: #064E3B; margin: 14px 0; }
        .revoked-box { background: #FEF2F2; border: 2px solid #DC2626; color: #B91C1C; padding: 8px 14px; border-radius: 6px; font-size: 12px; font-weight: bold; margin-bottom: 14px; text-align: center; }
        .mono { font-family: DejaVu Sans Mono, Consolas, monospace; }
        .footer-bar { background: #071E12; color: #CBD5E1; padding: 10px 28px; font-size: 9.5px; }
        @media print { body { background: #FFFFFF; padding: 0; } .toolbar { display: none; } .outer-frame { box-shadow: none; } }
    </style>
</head>
<body>
<?php if (!isset($_GET['pdf'])): ?>
    <div class="toolbar">
        <button onclick="window.print()" class="btn-act" style="background:#22C55E;color:#052E16;">Print Appointment Letter</button>
        <a href="print-appointment.php?id=<?php echo (int)$al['id']; ?>&pdf=1" class="btn-act" style="background:#0F3D24;color:#fff;border:1px solid #22C55E;">Download PDF</a>
        <a href="../verify/?t=<?php echo urlencode($al['qr_token']); ?>" target="_blank" class="btn-act" style="background:transparent;color:#86EFAC;border:1px solid #334155;">Open Live Verification</a>
    </div>
<?php endif; ?>

<div class="outer-frame">
    <div class="tech-banner">
        <table class="banner-table">
            <tr>
                <td style="width:52px;">
                    <?php if ($logoUri): ?><img src="<?php echo $logoUri; ?>" alt="Logo" style="height:46px;width:46px;background:#fff;padding:2px;border-radius:8px;object-fit:cover;"><?php endif; ?>
                </td>
                <td style="padding-left:12px;">
                    <div style="font-size:16px;font-weight:bold;letter-spacing:0.7px;">BHAVIKA WELFARE FOUNDATION</div>
                    <div style="font-size:9.5px;color:#86EFAC;letter-spacing:1px;">SECTION 8 NON-PROFIT &bull; OFFICIAL APPOINTMENT REGISTRY</div>
                </td>
                <td style="text-align:right;">
                    <span class="status-pill"><?php echo strtoupper(e($al['status'])); ?></span>
                    <div class="mono" style="font-size:9.5px;color:#CBD5E1;margin-top:4px;"><?php echo e($al['letter_no']); ?></div>
                </td>
            </tr>
        </table>
    </div>

    <div class="inner-body">
        <?php if ($isRevoked): ?>
            <div class="revoked-box">NOTICE: THIS APPOINTMENT LETTER IS REVOKED <?php echo $al['revoke_reason'] ? '(' . e($al['revoke_reason']) . ')' : ''; ?></div>
        <?php endif; ?>

        <div style="text-align:center;margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid #E2E8F0;">
            <div class="doc-kicker">CRYPTOGRAPHICALLY VERIFIED APPOINTMENT</div>
            <h1 class="doc-title">Official Letter of Appointment</h1>
        </div>

        <div class="recipient-box">
            <div style="font-size:10.5px;color:#64748B;text-transform:uppercase;letter-spacing:0.7px;font-weight:bold;">Appointed Personnel</div>
            <div style="font-size:18px;font-weight:bold;color:#0F172A;margin:2px 0;"><?php echo e($al['full_name']); ?></div>
            <div class="mono" style="font-size:11px;color:#15803D;font-weight:bold;">Employee ID: <?php echo e($al['emp_code']); ?> &bull; Issued: <?php echo e(date('d M Y', strtotime($al['issued_at']))); ?></div>
        </div>

        <p style="font-size:12.5px;line-height:1.65;color:#334155;">
            Further to your acceptance, <strong>Bhavika Welfare Foundation</strong> confirms your appointment as <strong><?php echo e($al['designation']); ?></strong> in the <strong><?php echo e($al['department_name'] ?: 'Operations'); ?></strong> department at <strong><?php echo e($al['work_location']); ?></strong> effective <strong><?php echo e(date('d M Y', strtotime($al['joining_date']))); ?></strong>.
        </p>

        <table class="spec-grid">
            <tr>
                <td class="spec-cell"><div class="spec-label">DESIGNATION</div><div class="spec-val"><?php echo e($al['designation']); ?></div></td>
                <td class="spec-cell"><div class="spec-label">DEPARTMENT</div><div class="spec-val"><?php echo e($al['department_name'] ?: 'Operations'); ?></div></td>
            </tr>
            <tr>
                <td class="spec-cell"><div class="spec-label">EFFECTIVE JOINING</div><div class="spec-val"><?php echo e(date('d M Y', strtotime($al['joining_date']))); ?></div></td>
                <td class="spec-cell"><div class="spec-label">PROBATION PERIOD</div><div class="spec-val"><?php echo (int)$al['probation_months']; ?> Month(s)</div></td>
            </tr>
            <tr>
                <td class="spec-cell"><div class="spec-label">ANNUAL CTC</div><div class="spec-val" style="color:#15803D;">INR <?php echo number_format($annualCtc, 2); ?></div></td>
                <td class="spec-cell"><div class="spec-label">MONTHLY EQUIVALENT</div><div class="spec-val">~INR <?php echo number_format($monthlyCtc, 2); ?> / month</div></td>
            </tr>
        </table>

        <div class="terms-box">
            <strong>Appointment Terms &amp; Conditions:</strong><br>
            <?php echo nl2br(e($al['terms_text'])); ?>
        </div>

        <table style="width:100%;border-top:1px solid #E2E8F0;padding-top:14px;margin-top:18px;">
            <tr>
                <td style="vertical-align:bottom;font-size:12px;">
                    <strong>For Bhavika Welfare Foundation</strong><br><br><br>
                    <strong style="color:#071E12;">Authorized Signatory</strong><br>
                    <span style="color:#64748b;font-size:10.5px;">HR &amp; Administration &bull; bhavikafoundation.in</span>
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
    $fname = preg_replace('/[^A-Za-z0-9_-]+/', '_', $al['letter_no']) . '.pdf';
    stream_pdf_from_html($html, $fname);
}
echo $html;
