<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
require_permission('id_cards');

$id = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = db()->prepare('SELECT * FROM id_cards WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$card = $stmt->fetch();
if (!$card) {
    exit('ID Card not found.');
}

$isDirector = ($card['holder_type'] === 'director');
$holder = [
    'name' => 'Member',
    'role' => '',
    'dept' => 'Administration',
    'code' => '',
    'code_label' => $isDirector ? 'DIRECTOR ID' : 'EMPLOYEE ID',
    'joining' => '',
    'blood' => '',
    'photo_uri' => local_image_data_uri('images/logo.jpg'),
];

if ($isDirector) {
    $q = db()->prepare('SELECT full_name, designation, director_code, appointment_date, photo_path FROM directors WHERE id = ? LIMIT 1');
    $q->execute([(int)$card['holder_id']]);
    if ($r = $q->fetch()) {
        $holder['name'] = $r['full_name'];
        $holder['role'] = $r['designation'];
        $holder['dept'] = 'Board of Directors';
        $holder['code'] = $r['director_code'];
        $holder['joining'] = $r['appointment_date'] ? date('d M Y', strtotime($r['appointment_date'])) : '';
        if (!empty($r['photo_path'])) {
            $uri = local_image_data_uri($r['photo_path']);
            if ($uri !== '') {
                $holder['photo_uri'] = $uri;
            }
        }
    }
} else {
    $q = db()->prepare('SELECT e.full_name, e.designation, e.emp_code, e.joining_date, e.blood_group, e.photo_path, d.name AS dept_name FROM employees e LEFT JOIN departments d ON d.id=e.department_id WHERE e.id = ? LIMIT 1');
    $q->execute([(int)$card['holder_id']]);
    if ($r = $q->fetch()) {
        $holder['name'] = $r['full_name'];
        $holder['role'] = $r['designation'];
        $holder['dept'] = $r['dept_name'] ?: 'Operations';
        $holder['code'] = $r['emp_code'];
        $holder['joining'] = date('d M Y', strtotime($r['joining_date']));
        $holder['blood'] = (string)$r['blood_group'];
        if (!empty($r['photo_path'])) {
            $uri = local_image_data_uri($r['photo_path']);
            if ($uri !== '') {
                $holder['photo_uri'] = $uri;
            }
        }
    }
}

$verifyUrl = app_url('verify/?t=' . urlencode($card['qr_token']));
$qrUri = qr_svg_data_uri($verifyUrl);
$logoUri = local_image_data_uri('images/logo.jpg');
$statusUpper = strtoupper((string)$card['status']);
$statusBg = $card['status'] === 'active' ? '#16A34A' : '#DC2626';
$issueDateFmt = !empty($card['issue_date']) ? date('d M Y', strtotime($card['issue_date'])) : date('d M Y');
$expiryDateFmt = !empty($card['expiry_date']) ? date('d M Y', strtotime($card['expiry_date'])) : 'Lifetime / Active';
$tokenShort = strtoupper(substr((string)$card['qr_token'], 0, 12));
$cinNumber = get_setting('cin_number', 'U88900UT2026NPL021986');

$accentHex = $isDirector ? '#F59E0B' : '#22C55E';
$accentSoft = $isDirector ? '#FEF3C7' : '#DCFCE7';
$accentText = $isDirector ? '#92400E' : '#15803D';

// Inline SVG smart chip + contactless NFC icon data URIs (works in both Browser & DomPDF)
$chipSvg = 'data:image/svg+xml;base64,' . base64_encode(
    '<svg xmlns="http://www.w3.org/2000/svg" width="36" height="26" viewBox="0 0 36 26">'
    . '<rect x="1" y="1" width="34" height="24" rx="4.5" fill="#FBBF24" stroke="#B45309" stroke-width="1.2"/>'
    . '<line x1="12" y1="1" x2="12" y2="25" stroke="#92400E" stroke-width="1"/>'
    . '<line x1="24" y1="1" x2="24" y2="25" stroke="#92400E" stroke-width="1"/>'
    . '<line x1="1" y1="9" x2="12" y2="9" stroke="#92400E" stroke-width="1"/>'
    . '<line x1="24" y1="9" x2="35" y2="9" stroke="#92400E" stroke-width="1"/>'
    . '<line x1="1" y1="17" x2="12" y2="17" stroke="#92400E" stroke-width="1"/>'
    . '<line x1="24" y1="17" x2="35" y2="17" stroke="#92400E" stroke-width="1"/>'
    . '<rect x="14" y="8" width="8" height="10" rx="1.5" fill="none" stroke="#92400E" stroke-width="1"/>'
    . '</svg>'
);
$nfcSvg = 'data:image/svg+xml;base64,' . base64_encode(
    '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="2" stroke-linecap="round">'
    . '<path d="M6 8.5a6.5 6.5 0 0 1 0 7"/><path d="M10 6a10 10 0 0 1 0 12"/><path d="M14 3.5a13.5 13.5 0 0 1 0 17"/>'
    . '</svg>'
);

ob_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Smart ID Card - <?php echo e($card['card_number']); ?></title>
    <style>
        * { box-sizing: border-box; }
        body {
            background: #07130D;
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            margin: 0;
            padding: 26px 14px;
            text-align: center;
            color: #0F172A;
        }
        .toolbar {
            display: inline-block;
            background: rgba(15, 36, 25, 0.9);
            border: 1px solid #1E4631;
            padding: 8px 14px;
            border-radius: 999px;
            margin-bottom: 24px;
        }
        .btn-action {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 999px;
            font-size: 12.5px;
            font-weight: bold;
            text-decoration: none;
            border: none;
            cursor: pointer;
            margin: 0 4px;
        }
        .btn-print { background: #22C55E; color: #052E16; }
        .btn-pdf { background: #14532D; color: #FFFFFF; border: 1px solid #22C55E; }
        .btn-verify { background: transparent; color: #86EFAC; border: 1px solid #334155; }
        .btn-back { background: transparent; color: #CBD5E1; }

        .wrap {
            width: 100%;
            max-width: 760px;
            margin: 0 auto;
        }
        .card-box {
            width: 334px;
            background: #FFFFFF;
            border-radius: 18px;
            overflow: hidden;
            border: 2px solid #1B4332;
            display: inline-block;
            vertical-align: top;
            margin: 10px;
            text-align: left;
            box-shadow: 0 20px 44px rgba(0, 0, 0, 0.5);
        }
        /* Front Header */
        .tech-head {
            background: #061A10;
            background-image: linear-gradient(135deg, #061A10 0%, #14532D 100%);
            color: #FFFFFF;
            padding: 14px 16px 12px 16px;
            border-bottom: 3.5px solid <?php echo $accentHex; ?>;
        }
        .head-table { width: 100%; border-collapse: collapse; }
        .head-table td { vertical-align: middle; padding: 0; }
        .org-title {
            font-size: 11px;
            font-weight: bold;
            letter-spacing: 0.7px;
            color: #FFFFFF;
        }
        .org-sub {
            font-size: 7.5px;
            letter-spacing: 1px;
            color: #86EFAC;
            margin-top: 2px;
        }
        .status-pill {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 999px;
            font-size: 7.5px;
            font-weight: bold;
            letter-spacing: 0.8px;
            color: #FFFFFF;
            background: <?php echo $statusBg; ?>;
        }

        /* Front Body */
        .front-body {
            padding: 14px 16px 12px 16px;
            background: #FFFFFF;
            text-align: center;
        }
        .chip-row {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }
        .chip-row td { vertical-align: middle; padding: 0; }
        .id-tag {
            font-size: 8.5px;
            font-weight: bold;
            letter-spacing: 0.9px;
            color: <?php echo $accentText; ?>;
            background: <?php echo $accentSoft; ?>;
            border: 1px solid <?php echo $accentHex; ?>;
            padding: 3px 9px;
            border-radius: 999px;
            display: inline-block;
        }
        .avatar-ring {
            display: inline-block;
            padding: 3px;
            border-radius: 50%;
            border: 3px solid <?php echo $accentHex; ?>;
            background: #FFFFFF;
            margin: 2px 0 8px 0;
        }
        .avatar-img {
            width: 92px;
            height: 92px;
            border-radius: 50%;
            object-fit: cover;
            object-position: top center;
            display: block;
            background: #F8FAFC;
        }
        .holder-name {
            font-size: 16px;
            font-weight: bold;
            color: #0F172A;
            margin: 2px 0 4px 0;
        }
        .holder-role {
            display: inline-block;
            font-size: 10px;
            font-weight: bold;
            color: #14532D;
            background: #F0FDF4;
            border: 1px solid #BBF7D0;
            padding: 3px 12px;
            border-radius: 999px;
            margin-bottom: 10px;
        }

        /* Spec Grid */
        .spec-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 4px;
            text-align: left;
        }
        .spec-cell {
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-left: 2.5px solid <?php echo $accentHex; ?>;
            border-radius: 6px;
            padding: 5px 8px;
            width: 50%;
            vertical-align: top;
        }
        .spec-label {
            font-size: 7px;
            font-weight: bold;
            color: #64748B;
            letter-spacing: 0.7px;
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        .spec-val {
            font-size: 9.8px;
            font-weight: bold;
            color: #0F172A;
        }
        .mono {
            font-family: DejaVu Sans Mono, Consolas, monospace;
            font-size: 9px;
        }
        .auth-strip {
            margin-top: 8px;
            padding-top: 6px;
            border-top: 1px dashed #CBD5E1;
            font-size: 7.5px;
            color: #64748B;
            text-align: right;
        }

        /* Footer */
        .tech-foot {
            background: #061A10;
            color: #E2E8F0;
            padding: 8px 14px;
            font-size: 8px;
            font-weight: bold;
            letter-spacing: 1px;
        }
        .foot-table { width: 100%; border-collapse: collapse; }
        .foot-table td { padding: 0; }

        /* Back Side */
        .mag-strip {
            background: #0F172A;
            height: 26px;
            width: 100%;
            border-bottom: 2px solid <?php echo $accentHex; ?>;
        }
        .back-body {
            padding: 13px 16px 12px 16px;
            text-align: center;
            background: #FFFFFF;
        }
        .qr-frame {
            display: inline-block;
            padding: 10px;
            border: 2px solid #16A34A;
            border-radius: 14px;
            background: #FFFFFF;
            margin: 6px 0;
        }
        .verify-pill {
            display: inline-block;
            background: #061A10;
            color: #4ADE80;
            font-size: 8px;
            font-weight: bold;
            letter-spacing: 1px;
            padding: 4px 12px;
            border-radius: 999px;
            margin-bottom: 4px;
        }
        .legal-box {
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-left: 3px solid #14532D;
            border-radius: 8px;
            padding: 8px 10px;
            text-align: left;
            font-size: 8.3px;
            color: #334155;
            line-height: 1.45;
            margin-top: 8px;
        }
        .token-bar {
            margin-top: 8px;
            font-size: 8px;
            color: #64748B;
            font-family: DejaVu Sans Mono, Consolas, monospace;
        }

        @media print {
            body { background: #FFFFFF; padding: 8px; }
            .toolbar { display: none; }
            .card-box { box-shadow: none; border: 1.5px solid #14532D; }
        }
    </style>
</head>
<body>
<?php if (!isset($_GET['pdf'])): ?>
    <div class="toolbar">
        <a href="id-cards.php" class="btn-action btn-back">&larr; ID Cards</a>
        <button onclick="window.print()" class="btn-action btn-print">Print Smart ID Card</button>
        <a href="print-id-card.php?id=<?php echo (int)$card['id']; ?>&pdf=1" class="btn-action btn-pdf">Download PDF</a>
        <a href="../verify/?t=<?php echo urlencode($card['qr_token']); ?>" target="_blank" class="btn-action btn-verify">Open Live Verification</a>
    </div>
<?php endif; ?>

<div class="wrap">
    <!-- FRONT SIDE -->
    <div class="card-box">
        <div class="tech-head">
            <table class="head-table">
                <tr>
                    <td style="width:40px;">
                        <?php if ($logoUri): ?>
                            <img src="<?php echo $logoUri; ?>" alt="Logo" style="height:34px;width:34px;background:#fff;padding:2px;border-radius:8px;object-fit:cover;">
                        <?php endif; ?>
                    </td>
                    <td style="padding-left:8px;text-align:left;">
                        <div class="org-title">BHAVIKA WELFARE FOUNDATION</div>
                        <div class="org-sub">SECTION 8 NON-PROFIT &bull; SMART CREDENTIAL</div>
                    </td>
                    <td style="text-align:right;width:62px;">
                        <span class="status-pill"><?php echo e($statusUpper); ?></span>
                    </td>
                </tr>
            </table>
        </div>

        <div class="front-body">
            <table class="chip-row">
                <tr>
                    <td style="text-align:left;">
                        <img src="<?php echo $chipSvg; ?>" alt="Chip" style="height:22px;vertical-align:middle;">
                        <img src="<?php echo $nfcSvg; ?>" alt="NFC" style="height:16px;vertical-align:middle;margin-left:4px;">
                    </td>
                    <td style="text-align:right;">
                        <span class="id-tag"><?php echo e($holder['code']); ?></span>
                    </td>
                </tr>
            </table>

            <div class="avatar-ring">
                <img src="<?php echo $holder['photo_uri']; ?>" alt="<?php echo e($holder['name']); ?>" class="avatar-img">
            </div>

            <div class="holder-name"><?php echo e($holder['name']); ?></div>
            <div class="holder-role"><?php echo e($holder['role']); ?></div>

            <table class="spec-grid">
                <tr>
                    <td class="spec-cell">
                        <div class="spec-label">CARD NUMBER</div>
                        <div class="spec-val mono"><?php echo e($card['card_number']); ?></div>
                    </td>
                    <td class="spec-cell">
                        <div class="spec-label">DEPARTMENT</div>
                        <div class="spec-val"><?php echo e($holder['dept']); ?></div>
                    </td>
                </tr>
                <tr>
                    <td class="spec-cell">
                        <div class="spec-label"><?php echo e($holder['code_label']); ?></div>
                        <div class="spec-val mono"><?php echo e($holder['code']); ?></div>
                    </td>
                    <td class="spec-cell">
                        <div class="spec-label"><?php echo $isDirector ? 'APPOINTED ON' : 'JOINING DATE'; ?></div>
                        <div class="spec-val"><?php echo e($holder['joining'] ?: $issueDateFmt); ?></div>
                    </td>
                </tr>
                <tr>
                    <td class="spec-cell">
                        <div class="spec-label">ISSUED ON</div>
                        <div class="spec-val"><?php echo e($issueDateFmt); ?></div>
                    </td>
                    <td class="spec-cell">
                        <div class="spec-label"><?php echo $holder['blood'] !== '' ? 'BLOOD GROUP' : 'VALIDITY'; ?></div>
                        <div class="spec-val"><?php echo e($holder['blood'] !== '' ? $holder['blood'] : $expiryDateFmt); ?></div>
                    </td>
                </tr>
            </table>

            <div class="auth-strip">
                Authorized Signatory &bull; <strong style="color:#0F172A;">Bhavika Welfare Foundation</strong>
            </div>
        </div>

        <div class="tech-foot">
            <table class="foot-table">
                <tr>
                    <td style="text-align:left;color:<?php echo $accentHex; ?>;"><?php echo $isDirector ? 'DIRECTOR EXECUTIVE ID' : 'STAFF SMART ID'; ?></td>
                    <td style="text-align:right;color:#CBD5E1;font-weight:normal;">bhavikafoundation.in</td>
                </tr>
            </table>
        </div>
    </div>

    <!-- BACK SIDE -->
    <div class="card-box">
        <div class="tech-head" style="padding:10px 16px;">
            <table class="head-table">
                <tr>
                    <td style="text-align:left;">
                        <div class="org-title" style="font-size:10.5px;">CRYPTOGRAPHIC VERIFICATION</div>
                        <div class="org-sub">TAMPER-EVIDENT QR REGISTRY</div>
                    </td>
                    <td style="text-align:right;">
                        <span class="mono" style="font-size:8.5px;color:#4ADE80;">#<?php echo e($tokenShort); ?></span>
                    </td>
                </tr>
            </table>
        </div>
        <div class="mag-strip"></div>

        <div class="back-body">
            <div class="verify-pill">SCAN TO VERIFY LIVE STATUS</div><br>
            <?php if ($qrUri !== ''): ?>
                <div class="qr-frame">
                    <img src="<?php echo $qrUri; ?>" alt="QR Code" style="width:136px;height:136px;display:block;">
                </div>
            <?php endif; ?>

            <div style="font-size:9.5px;color:#475569;margin-top:2px;">
                Official Verification Portal:<br>
                <strong style="color:#14532D;">https://bhavikafoundation.in/verify/</strong>
            </div>

            <div class="legal-box">
                <strong>Bhavika Welfare Foundation</strong> (Section 8 Company)<br>
                CIN: <span class="mono"><?php echo e($cinNumber); ?></span><br>
                Regd. Office: Near Kali Chour Temple, Kathgodam Road, Haldwani, Uttarakhand, India.<br>
                <em>This smart credential remains the property of Bhavika Welfare Foundation. If found, please return or verify online.</em>
            </div>

            <div class="token-bar">
                CARD: <?php echo e($card['card_number']); ?> &bull; VERIFIED BY BWF-AUTH
            </div>
        </div>

        <div class="tech-foot">
            <table class="foot-table">
                <tr>
                    <td style="text-align:left;color:#4ADE80;">HEALING LIVES, BUILDING HOPE</td>
                    <td style="text-align:right;color:#CBD5E1;font-weight:normal;">24x7 QR CHECK</td>
                </tr>
            </table>
        </div>
    </div>
</div>
</body>
</html>
<?php
$html = ob_get_clean();
if (isset($_GET['pdf'])) {
    $fname = preg_replace('/[^A-Za-z0-9_-]+/', '_', $card['card_number']) . '.pdf';
    stream_pdf_from_html($html, $fname, 'A4', 'landscape');
}
echo $html;
