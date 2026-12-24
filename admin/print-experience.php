<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
require_permission('experience_certificates');

$id = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = db()->prepare(
    'SELECT ec.*, e.full_name, e.emp_code
     FROM experience_certificates ec
     INNER JOIN employees e ON e.id = ec.employee_id
     WHERE ec.id = ? LIMIT 1'
);
$stmt->execute([$id]);
$ec = $stmt->fetch();
if (!$ec) {
    exit('Experience certificate not found.');
}

$verifyUrl = app_url('verify/?t=' . urlencode($ec['qr_token']));
$qrUri = qr_svg_data_uri($verifyUrl);
$logoUri = local_image_data_uri('images/logo.jpg');

// Calculate human-readable tenure
$tenureStr = 'Verified Service';
try {
    $d1 = new DateTime((string)$ec['joining_date']);
    $d2 = new DateTime((string)$ec['end_date']);
    $diff = $d1->diff($d2);
    $parts = [];
    if ($diff->y > 0) $parts[] = $diff->y . ' Year' . ($diff->y > 1 ? 's' : '');
    if ($diff->m > 0) $parts[] = $diff->m . ' Month' . ($diff->m > 1 ? 's' : '');
    if (empty($parts)) $parts[] = max(1, $diff->days) . ' Day' . ($diff->days > 1 ? 's' : '');
    $tenureStr = implode(', ', $parts);
} catch (Throwable $e) {
    $tenureStr = 'Verified Service';
}

$tokenShort = strtoupper(substr((string)$ec['qr_token'], 0, 12));
$isRevoked = ($ec['status'] === 'revoked');
$statusLabel = strtoupper((string)$ec['status']);
$statusBg = $isRevoked ? '#DC2626' : '#16A34A';

ob_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Experience Certificate - <?php echo e($ec['certificate_no']); ?></title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            color: #0F172A;
            margin: 0;
            padding: 24px 16px;
            background: #0B1912;
        }
        .toolbar { text-align: center; margin-bottom: 18px; }
        .btn-act {
            display: inline-block;
            padding: 9px 20px;
            border-radius: 999px;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
            border: none;
            cursor: pointer;
            margin: 0 5px;
        }
        .outer-frame {
            max-width: 820px;
            margin: 0 auto;
            background: #FFFFFF;
            border: 3px solid #14532D;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 20px 44px rgba(0,0,0,0.45);
        }
        .tech-banner {
            background: #071E12;
            background-image: linear-gradient(135deg, #071E12 0%, #14532D 100%);
            color: #FFFFFF;
            padding: 18px 28px;
            border-bottom: 4px solid #22C55E;
        }
        .banner-table { width: 100%; border-collapse: collapse; }
        .banner-table td { vertical-align: middle; padding: 0; }
        .status-pill {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 999px;
            font-size: 9.5px;
            font-weight: bold;
            letter-spacing: 1px;
            color: #FFFFFF;
            background: <?php echo $statusBg; ?>;
        }
        .inner-body {
            padding: 28px 34px 24px 34px;
            border: 1px solid #DCFCE7;
            margin: 12px;
            border-radius: 10px;
            background: #FFFFFF;
        }
        .cert-title-wrap {
            text-align: center;
            margin-bottom: 20px;
            padding-bottom: 14px;
            border-bottom: 1px solid #E2E8F0;
        }
        .cert-kicker {
            display: inline-block;
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 1.4px;
            color: #15803D;
            background: #DCFCE7;
            padding: 4px 12px;
            border-radius: 999px;
            margin-bottom: 8px;
        }
        .cert-title {
            font-size: 22px;
            font-weight: bold;
            color: #071E12;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            margin: 0;
        }
        .recipient-box {
            background: #F8FAFC;
            border: 1px solid #CBD5E1;
            border-left: 4px solid #22C55E;
            border-radius: 8px;
            padding: 14px 18px;
            margin: 16px 0;
        }
        .spec-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px;
            margin: 14px 0;
        }
        .spec-cell {
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 6px;
            padding: 8px 12px;
            width: 50%;
        }
        .spec-label {
            font-size: 8.5px;
            font-weight: bold;
            color: #64748B;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        .spec-val {
            font-size: 12px;
            font-weight: bold;
            color: #0F172A;
        }
        .remarks-box {
            background: #ECFDF5;
            border: 1px solid #BBF7D0;
            border-radius: 8px;
            padding: 12px 16px;
            font-size: 12.5px;
            line-height: 1.65;
            color: #064E3B;
            margin: 16px 0;
        }
        .revoked-box {
            background: #FEF2F2;
            border: 2px solid #DC2626;
            color: #B91C1C;
            padding: 8px 14px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 14px;
            text-align: center;
        }
        .mono { font-family: DejaVu Sans Mono, Consolas, monospace; }
        .footer-bar {
            background: #071E12;
            color: #CBD5E1;
            padding: 10px 28px;
            font-size: 9.5px;
        }
        @media print {
            body { background: #FFFFFF; padding: 0; }
            .toolbar { display: none; }
            .outer-frame { box-shadow: none; }
        }
    </style>
</head>
<body>
<?php if (!isset($_GET['pdf'])): ?>
    <div class="toolbar">
        <button onclick="window.print()" class="btn-act" style="background:#22C55E;color:#052E16;">Print Certificate</button>
        <a href="print-experience.php?id=<?php echo (int)$ec['id']; ?>&pdf=1" class="btn-act" style="background:#0F3D24;color:#fff;border:1px solid #22C55E;">Download PDF</a>
        <a href="../verify/?t=<?php echo urlencode($ec['qr_token']); ?>" target="_blank" class="btn-act" style="background:transparent;color:#86EFAC;border:1px solid #334155;">Open Live Verification</a>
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
                    <div style="font-size:9.5px;color:#86EFAC;letter-spacing:1px;">SECTION 8 NON-PROFIT &bull; DIGITAL CREDENTIAL REGISTRY</div>
                </td>
                <td style="text-align:right;">
                    <span class="status-pill"><?php echo e($statusLabel); ?></span>
                    <div class="mono" style="font-size:9.5px;color:#CBD5E1;margin-top:4px;"><?php echo e($ec['certificate_no']); ?></div>
                </td>
            </tr>
        </table>
    </div>

    <div class="inner-body">
        <?php if ($isRevoked): ?>
            <div class="revoked-box">NOTICE: THIS CERTIFICATE IS REVOKED <?php echo $ec['revoke_reason'] ? '(' . e($ec['revoke_reason']) . ')' : ''; ?></div>
        <?php endif; ?>

        <div class="cert-title-wrap">
            <div class="cert-kicker">CRYPTOGRAPHICALLY VERIFIED SERVICE RECORD</div>
            <h1 class="cert-title">Certificate of Experience</h1>
        </div>

        <p style="font-size:12px;font-weight:bold;letter-spacing:0.6px;color:#475569;margin-bottom:8px;">TO WHOMSOEVER IT MAY CONCERN</p>

        <div class="recipient-box">
            <div style="font-size:11px;color:#64748B;text-transform:uppercase;letter-spacing:0.7px;font-weight:bold;">Awarded To</div>
            <div style="font-size:19px;font-weight:bold;color:#0F172A;margin:2px 0;"><?php echo e($ec['full_name']); ?></div>
            <div class="mono" style="font-size:11px;color:#15803D;font-weight:bold;">Employee ID: <?php echo e($ec['emp_code']); ?></div>
        </div>

        <p style="font-size:12.5px;line-height:1.7;color:#334155;">
            This is to certify that <strong><?php echo e($ec['full_name']); ?></strong> was employed with <strong>Bhavika Welfare Foundation</strong> as <strong><?php echo e($ec['designation']); ?></strong> in the <strong><?php echo e($ec['department_name'] ?: 'Operations'); ?></strong> department from <strong><?php echo e(date('d M Y', strtotime($ec['joining_date']))); ?></strong> to <strong><?php echo e(date('d M Y', strtotime($ec['end_date']))); ?></strong>.
        </p>

        <table class="spec-grid">
            <tr>
                <td class="spec-cell">
                    <div class="spec-label">ROLE / DESIGNATION</div>
                    <div class="spec-val"><?php echo e($ec['designation']); ?></div>
                </td>
                <td class="spec-cell">
                    <div class="spec-label">DEPARTMENT</div>
                    <div class="spec-val"><?php echo e($ec['department_name'] ?: 'Operations'); ?></div>
                </td>
            </tr>
            <tr>
                <td class="spec-cell">
                    <div class="spec-label">SERVICE PERIOD</div>
                    <div class="spec-val"><?php echo e(date('d M Y', strtotime($ec['joining_date'])) . ' – ' . date('d M Y', strtotime($ec['end_date']))); ?></div>
                </td>
                <td class="spec-cell">
                    <div class="spec-label">TOTAL TENURE</div>
                    <div class="spec-val" style="color:#15803D;"><?php echo e($tenureStr); ?></div>
                </td>
            </tr>
        </table>

        <div class="remarks-box">
            <strong>Conduct &amp; Performance Endorsement:</strong><br>
            <?php echo nl2br(e($ec['remarks'])); ?>
        </div>

        <p style="font-size:12px;color:#475569;margin-bottom:20px;">We appreciate their contributions during their tenure and wish them continued success in all future endeavors.</p>

        <table style="width:100%;border-top:1px solid #E2E8F0;padding-top:14px;">
            <tr>
                <td style="vertical-align:bottom;font-size:12px;">
                    <strong>For Bhavika Welfare Foundation</strong><br><br><br>
                    <strong style="color:#071E12;font-size:13px;"><?php echo e($ec['authorized_signatory']); ?></strong><br>
                    <span style="color:#64748B;font-size:10.5px;">Authorized Signatory &bull; Issued <?php echo e(date('d M Y', strtotime($ec['issued_at']))); ?></span>
                </td>
                <td style="text-align:right;width:170px;vertical-align:bottom;">
                    <?php if ($qrUri !== ''): ?>
                        <div style="display:inline-block;padding:6px;border:2px solid #22C55E;border-radius:8px;background:#F8FAFC;">
                            <img src="<?php echo $qrUri; ?>" alt="QR" style="width:92px;height:92px;display:block;">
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
    $fname = preg_replace('/[^A-Za-z0-9_-]+/', '_', $ec['certificate_no']) . '.pdf';
    stream_pdf_from_html($html, $fname);
}
echo $html;
