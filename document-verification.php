<?php
$pageTitle = "Document Verification | Bhavika Welfare Foundation";
$pageDescription = "Official QR & Reference Verification Portal for Bhavika Welfare Foundation ID Cards, Offer Letters, Appointment Letters, Experience Certificates, Relieving Letters, and Authorized Certificates.";
$activePage = "document-verification";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/components.php';

$query = clean_str($_GET['t'] ?? ($_GET['ref'] ?? ''), 100);
$resultData = null;
$lookupExecuted = false;
$rateLimited = false;

if ($query !== '') {
    $lookupExecuted = true;
    $pdo = db();
    $ip = client_ip();
    $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);

    // Rate limit: max 60 verification lookups per IP per 5 minutes
    $rateStmt = $pdo->prepare('SELECT COUNT(*) FROM qr_verification_logs WHERE verifier_ip = ? AND verified_at >= (NOW() - INTERVAL 5 MINUTE)');
    $rateStmt->execute([$ip]);
    if ((int)$rateStmt->fetchColumn() >= 60) {
        $rateLimited = true;
    } else {
        $mapStatus = static function (string $rawStatus, ?string $expiryDate = null): array {
            if ($rawStatus === 'revoked') {
                return ['REVOKED', 'danger', 'revoked'];
            }
            if ($rawStatus === 'inactive' || $rawStatus === 'draft') {
                return ['INACTIVE', 'secondary', 'revoked'];
            }
            if ($rawStatus === 'expired' || ($expiryDate && strtotime($expiryDate) < strtotime('today'))) {
                return ['EXPIRED', 'warning', 'expired'];
            }
            if ($rawStatus === 'active' || $rawStatus === 'issued' || $rawStatus === 'paid') {
                return ['VALID', 'success', 'valid'];
            }
            return ['INVALID', 'danger', 'not_found'];
        };

        // 1. Director ID & Employee ID Cards
        $stmt = $pdo->prepare('SELECT * FROM id_cards WHERE qr_token = ? OR card_number = ? LIMIT 1');
        $stmt->execute([$query, $query]);
        if ($card = $stmt->fetch()) {
            $holderName = 'Authorized Member';
            $designation = '';
            $docType = $card['holder_type'] === 'director' ? 'Director ID' : 'Employee ID';
            if ($card['holder_type'] === 'director') {
                $h = $pdo->prepare('SELECT full_name, designation FROM directors WHERE id = ? LIMIT 1');
                $h->execute([(int)$card['holder_id']]);
                if ($r = $h->fetch()) {
                    $holderName = $r['full_name'];
                    $designation = $r['designation'];
                }
            } else {
                $h = $pdo->prepare('SELECT full_name, designation FROM employees WHERE id = ? LIMIT 1');
                $h->execute([(int)$card['holder_id']]);
                if ($r = $h->fetch()) {
                    $holderName = $r['full_name'];
                    $designation = $r['designation'];
                }
            }
            [$badgeLabel, $badgeColor, $logRes] = $mapStatus($card['status'], $card['expiry_date']);
            $pdo->prepare('INSERT INTO qr_verification_logs (entity_type, entity_id, qr_token, verifier_ip, user_agent, result) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$card['holder_type'] . '_id', null, $query, $ip, $ua, $logRes]);

            $resultData = [
                'status' => $badgeLabel,
                'color' => $badgeColor,
                'type' => $docType,
                'doc_number' => $card['card_number'],
                'person_name' => $holderName,
                'designation' => $designation,
                'issue_date' => date('d M Y', strtotime($card['issue_date'])),
            ];
        }

        // 2. Offer Letters
        if (!$resultData) {
            $stmt = $pdo->prepare('SELECT ol.*, e.full_name FROM offer_letters ol INNER JOIN employees e ON e.id=ol.employee_id WHERE ol.qr_token = ? OR ol.letter_no = ? LIMIT 1');
            $stmt->execute([$query, $query]);
            if ($ol = $stmt->fetch()) {
                [$badgeLabel, $badgeColor, $logRes] = $mapStatus($ol['status']);
                $pdo->prepare('INSERT INTO qr_verification_logs (entity_type, entity_id, qr_token, verifier_ip, user_agent, result) VALUES ("offer_letter", NULL, ?, ?, ?, ?)')
                    ->execute([$query, $ip, $ua, $logRes]);

                $resultData = [
                    'status' => $badgeLabel,
                    'color' => $badgeColor,
                    'type' => 'Offer Letter',
                    'doc_number' => $ol['letter_no'],
                    'person_name' => $ol['full_name'],
                    'designation' => $ol['designation'],
                    'issue_date' => date('d M Y', strtotime($ol['issued_at'])),
                ];
            }
        }

        // 3. Appointment Letters
        if (!$resultData) {
            $stmt = $pdo->prepare('SELECT al.*, e.full_name FROM appointment_letters al INNER JOIN employees e ON e.id=al.employee_id WHERE al.qr_token = ? OR al.letter_no = ? LIMIT 1');
            $stmt->execute([$query, $query]);
            if ($al = $stmt->fetch()) {
                [$badgeLabel, $badgeColor, $logRes] = $mapStatus($al['status']);
                $pdo->prepare('INSERT INTO qr_verification_logs (entity_type, entity_id, qr_token, verifier_ip, user_agent, result) VALUES ("appointment_letter", NULL, ?, ?, ?, ?)')
                    ->execute([$query, $ip, $ua, $logRes]);

                $resultData = [
                    'status' => $badgeLabel,
                    'color' => $badgeColor,
                    'type' => 'Appointment Letter',
                    'doc_number' => $al['letter_no'],
                    'person_name' => $al['full_name'],
                    'designation' => $al['designation'],
                    'issue_date' => date('d M Y', strtotime($al['issued_at'])),
                ];
            }
        }

        // 4. Experience Certificates
        if (!$resultData) {
            $stmt = $pdo->prepare('SELECT ec.*, e.full_name FROM experience_certificates ec INNER JOIN employees e ON e.id=ec.employee_id WHERE ec.qr_token = ? OR ec.certificate_no = ? LIMIT 1');
            $stmt->execute([$query, $query]);
            if ($ec = $stmt->fetch()) {
                [$badgeLabel, $badgeColor, $logRes] = $mapStatus($ec['status']);
                $pdo->prepare('INSERT INTO qr_verification_logs (entity_type, entity_id, qr_token, verifier_ip, user_agent, result) VALUES ("experience_certificate", NULL, ?, ?, ?, ?)')
                    ->execute([$query, $ip, $ua, $logRes]);

                $resultData = [
                    'status' => $badgeLabel,
                    'color' => $badgeColor,
                    'type' => 'Experience Certificate',
                    'doc_number' => $ec['certificate_no'],
                    'person_name' => $ec['full_name'],
                    'designation' => $ec['designation'],
                    'issue_date' => date('d M Y', strtotime($ec['issued_at'])),
                ];
            }
        }

        // 5. Relieving Letters
        if (!$resultData) {
            $stmt = $pdo->prepare('SELECT rl.*, e.full_name FROM relieving_letters rl INNER JOIN employees e ON e.id=rl.employee_id WHERE rl.qr_token = ? OR rl.letter_no = ? LIMIT 1');
            $stmt->execute([$query, $query]);
            if ($rl = $stmt->fetch()) {
                [$badgeLabel, $badgeColor, $logRes] = $mapStatus($rl['status']);
                $pdo->prepare('INSERT INTO qr_verification_logs (entity_type, entity_id, qr_token, verifier_ip, user_agent, result) VALUES ("relieving_letter", NULL, ?, ?, ?, ?)')
                    ->execute([$query, $ip, $ua, $logRes]);

                $resultData = [
                    'status' => $badgeLabel,
                    'color' => $badgeColor,
                    'type' => 'Relieving Letter',
                    'doc_number' => $rl['letter_no'],
                    'person_name' => $rl['full_name'],
                    'designation' => $rl['designation'],
                    'issue_date' => date('d M Y', strtotime($rl['issued_at'])),
                ];
            }
        }

        // 6. Other Authorized Certificates
        if (!$resultData) {
            $stmt = $pdo->prepare('SELECT * FROM authorized_certificates WHERE qr_token = ? OR certificate_no = ? LIMIT 1');
            $stmt->execute([$query, $query]);
            if ($ac = $stmt->fetch()) {
                [$badgeLabel, $badgeColor, $logRes] = $mapStatus($ac['status'], $ac['expiry_date']);
                $pdo->prepare('INSERT INTO qr_verification_logs (entity_type, entity_id, qr_token, verifier_ip, user_agent, result) VALUES ("authorized_certificate", NULL, ?, ?, ?, ?)')
                    ->execute([$query, $ip, $ua, $logRes]);

                $resultData = [
                    'status' => $badgeLabel,
                    'color' => $badgeColor,
                    'type' => $ac['certificate_type'],
                    'doc_number' => $ac['certificate_no'],
                    'person_name' => $ac['recipient_name'],
                    'designation' => $ac['designation_or_role'] ?: 'Authorized Recipient',
                    'issue_date' => date('d M Y', strtotime($ac['issue_date'])),
                ];
            }
        }

        // 7. Board Resolutions
        if (!$resultData) {
            $stmt = $pdo->prepare('SELECT br.*, d.full_name AS dir_name FROM board_resolutions br LEFT JOIN directors d ON d.id=br.director_id WHERE br.qr_token = ? OR br.resolution_no = ? LIMIT 1');
            $stmt->execute([$query, $query]);
            if ($br = $stmt->fetch()) {
                [$badgeLabel, $badgeColor, $logRes] = $mapStatus($br['status']);
                $pdo->prepare('INSERT INTO qr_verification_logs (entity_type, entity_id, qr_token, verifier_ip, user_agent, result) VALUES ("board_resolution", NULL, ?, ?, ?, ?)')
                    ->execute([$query, $ip, $ua, $logRes]);

                $resultData = [
                    'status' => $badgeLabel,
                    'color' => $badgeColor,
                    'type' => 'Board Resolution',
                    'doc_number' => $br['resolution_no'],
                    'person_name' => $br['dir_name'] ?: 'Board of Directors',
                    'designation' => $br['title'],
                    'issue_date' => date('d M Y', strtotime($br['resolution_date'])),
                ];
            }
        }

        // 8. Public Company Documents
        if (!$resultData) {
            $stmt = $pdo->prepare(
                'SELECT d.*, COALESCE(c.allow_public, 1) AS allow_public
                 FROM company_documents d LEFT JOIN document_categories c ON c.id=d.category_id
                 WHERE (d.qr_token = ? OR d.doc_uid = ?) AND d.visibility = "public" AND d.is_approved = 1 AND COALESCE(c.allow_public, 1) = 1 LIMIT 1'
            );
            $stmt->execute([$query, $query]);
            if ($doc = $stmt->fetch()) {
                [$badgeLabel, $badgeColor, $logRes] = $mapStatus($doc['status'], $doc['expiry_date']);
                $pdo->prepare('INSERT INTO qr_verification_logs (entity_type, entity_id, qr_token, verifier_ip, user_agent, result) VALUES ("company_document", NULL, ?, ?, ?, ?)')
                    ->execute([$query, $ip, $ua, $logRes]);

                $resultData = [
                    'status' => $badgeLabel,
                    'color' => $badgeColor,
                    'type' => 'Company Document (' . $doc['category'] . ')',
                    'doc_number' => $doc['doc_uid'] ?: ($doc['doc_number'] ?: 'Verified Filing'),
                    'person_name' => 'Bhavika Welfare Foundation',
                    'designation' => $doc['title'],
                    'issue_date' => $doc['issue_date'] ? date('d M Y', strtotime($doc['issue_date'])) : 'N/A',
                ];
            }
        }

        // 9. Official Donation Receipts
        if (!$resultData) {
            $stmt = $pdo->prepare('SELECT d.*, dn.full_name AS donor_name FROM donations d INNER JOIN donors dn ON dn.id=d.donor_id WHERE d.qr_token = ? OR d.receipt_no = ? LIMIT 1');
            $stmt->execute([$query, $query]);
            if ($don = $stmt->fetch()) {
                [$badgeLabel, $badgeColor, $logRes] = $mapStatus($don['status']);
                $pdo->prepare('INSERT INTO qr_verification_logs (entity_type, entity_id, qr_token, verifier_ip, user_agent, result) VALUES ("donation_receipt", NULL, ?, ?, ?, ?)')
                    ->execute([$query, $ip, $ua, $logRes]);

                $resultData = [
                    'status' => $badgeLabel,
                    'color' => $badgeColor,
                    'type' => 'Official Donation Receipt',
                    'doc_number' => $don['receipt_no'],
                    'person_name' => $don['donor_name'],
                    'designation' => 'INR ' . number_format(((int)$don['amount_paise'])/100, 2),
                    'issue_date' => date('d M Y', strtotime($don['paid_at'] ?: $don['created_at'])),
                ];
            }
        }

        if (!$resultData) {
            $pdo->prepare('INSERT INTO qr_verification_logs (entity_type, entity_id, qr_token, verifier_ip, user_agent, result) VALUES ("unknown", NULL, ?, ?, ?, "not_found")')
                ->execute([$query, $ip, $ua]);
            $resultData = ['status' => 'INVALID', 'color' => 'danger'];
        }
    }
}
?>

<?php render_page_header('Official Verification Registry', 'Document &amp; ID <span class="text-gradient">Verification</span>', 'Verify official Bhavika Welfare Foundation Director IDs, Employee IDs, Employment Letters, Certificates, and Compliance Records.'); ?>

    <section class="section-padding bg-canvas">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <div class="card-corporate p-4 p-md-5 mb-4 border-top border-4 border-success">
                        <div class="text-center mb-4">
                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill px-3 py-2 mb-2">
                                <i class="fa-solid fa-shield-halved me-1"></i> Cryptographic QR &amp; Reference Registry
                            </span>
                            <h2 class="h4 fw-bold mb-2">Verify Official Document</h2>
                            <p class="text-muted small mb-0 mx-auto" style="max-width:560px;">
                                Scan any official Bhavika Welfare Foundation QR code or enter the Document Number / Verification Token below to check real-time authenticity against our database.
                            </p>
                        </div>

                        <form method="GET" action="<?php echo e(app_url('verify/')); ?>" class="d-flex flex-column flex-sm-row gap-2 mb-4">
                            <div class="input-group input-group-lg">
                                <span class="input-group-text bg-white text-success"><i class="fa-solid fa-qrcode"></i></span>
                                <input type="text" name="t" class="form-control" placeholder="Enter Verification Token or Ref No (e.g. BWF-DIR-2026-8704)" value="<?php echo e($query); ?>" required maxlength="100">
                            </div>
                            <button type="submit" class="btn btn-pill btn-pill-primary px-4 text-nowrap">
                                <i class="fa-solid fa-magnifying-glass me-1"></i> Verify Now
                            </button>
                        </form>

                        <div class="d-flex flex-wrap justify-content-center gap-2 pt-3 border-top">
                            <?php foreach (['Director ID', 'Employee ID', 'Offer Letter', 'Appointment Letter', 'Experience Cert', 'Relieving Letter', 'Board Resolution', 'Donation Receipt'] as $sup): ?>
                                <span class="badge bg-light text-secondary border rounded-pill fw-normal px-3 py-1"><?php echo e($sup); ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <?php if ($rateLimited): ?>
                        <div class="alert alert-warning rounded-4 p-4 text-center shadow-sm">
                            <i class="fa-solid fa-triangle-exclamation fs-3 mb-2 d-block"></i>
                            <h3 class="h5 fw-bold mb-1">Rate Limit Reached</h3>
                            <p class="small mb-0">Too many verification requests from your network. Please wait a few minutes and try again.</p>
                        </div>
                    <?php elseif ($lookupExecuted && $resultData): ?>
                        <?php if ($resultData['status'] === 'INVALID'): ?>
                            <div class="card-corporate p-4 p-md-5 border-top border-4 border-danger text-center">
                                <div class="text-danger mb-2"><i class="fa-solid fa-circle-xmark fa-3x"></i></div>
                                <span class="badge bg-danger rounded-pill px-4 py-2 mb-3 fs-6">STATUS: INVALID</span>
                                <h3 class="h4 fw-bold text-danger mb-2">Verification Failed</h3>
                                <p class="text-muted small mb-3">No matching record was found in the Bhavika Welfare Foundation registry for <code><?php echo e($query); ?></code>.</p>
                                <a href="<?php echo e(app_url('verify/')); ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-4">Try Another Lookup</a>
                            </div>
                        <?php else: ?>
                            <?php
                            $stIcon = match ($resultData['status']) {
                                'VALID' => 'fa-circle-check',
                                'EXPIRED' => 'fa-clock',
                                'REVOKED' => 'fa-ban',
                                default => 'fa-circle-minus',
                            };
                            ?>
                            <div class="card-corporate p-4 p-md-5 border-top border-4 border-<?php echo e($resultData['color']); ?>">
                                <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 pb-3 border-bottom gap-2">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="rounded-circle bg-<?php echo e($resultData['color']); ?> bg-opacity-10 text-<?php echo e($resultData['color']); ?> p-3">
                                            <i class="fa-solid <?php echo $stIcon; ?> fa-2x"></i>
                                        </span>
                                        <div>
                                            <span class="small text-muted text-uppercase fw-bold d-block">Official Verification Result</span>
                                            <h3 class="h4 fw-bold mb-0 text-<?php echo e($resultData['color']); ?>">
                                                <?php echo e($resultData['type']); ?>
                                            </h3>
                                        </div>
                                    </div>
                                    <span class="badge bg-<?php echo e($resultData['color']); ?> rounded-pill px-4 py-2 fs-6">
                                        <?php echo e($resultData['status']); ?>
                                    </span>
                                </div>

                                <div class="row g-3 mb-4">
                                    <div class="col-sm-6">
                                        <div class="p-3 bg-light rounded-3 border h-100">
                                            <div class="small text-muted text-uppercase fw-bold mb-1" style="font-size:0.7rem;letter-spacing:0.06em;">Document Type</div>
                                            <div class="fw-bold text-dark"><?php echo e($resultData['type']); ?></div>
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="p-3 bg-light rounded-3 border h-100">
                                            <div class="small text-muted text-uppercase fw-bold mb-1" style="font-size:0.7rem;letter-spacing:0.06em;">Document Number</div>
                                            <div class="fw-bold text-dark font-monospace"><?php echo e($resultData['doc_number']); ?></div>
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="p-3 bg-light rounded-3 border h-100">
                                            <div class="small text-muted text-uppercase fw-bold mb-1" style="font-size:0.7rem;letter-spacing:0.06em;">Authorized Person</div>
                                            <div class="fw-bold text-dark"><?php echo e($resultData['person_name']); ?></div>
                                        </div>
                                    </div>
                                    <?php if (!empty($resultData['designation'])): ?>
                                        <div class="col-sm-6">
                                            <div class="p-3 bg-light rounded-3 border h-100">
                                                <div class="small text-muted text-uppercase fw-bold mb-1" style="font-size:0.7rem;letter-spacing:0.06em;">Role / Title</div>
                                                <div class="fw-bold text-dark"><?php echo e($resultData['designation']); ?></div>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                    <div class="col-sm-6">
                                        <div class="p-3 bg-light rounded-3 border h-100">
                                            <div class="small text-muted text-uppercase fw-bold mb-1" style="font-size:0.7rem;letter-spacing:0.06em;">Issue Date</div>
                                            <div class="fw-bold text-dark"><?php echo e($resultData['issue_date']); ?></div>
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="p-3 bg-<?php echo e($resultData['color']); ?> bg-opacity-10 rounded-3 border border-<?php echo e($resultData['color']); ?> border-opacity-25 h-100">
                                            <div class="small text-muted text-uppercase fw-bold mb-1" style="font-size:0.7rem;letter-spacing:0.06em;">Verification Status</div>
                                            <div class="fw-bold text-<?php echo e($resultData['color']); ?>"><i class="fa-solid <?php echo $stIcon; ?> me-1"></i><?php echo e($resultData['status']); ?></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3 border-top small text-muted">
                                    <span><i class="fa-regular fa-clock me-1"></i> Verified on <?php echo date('d M Y, h:i A'); ?> IST &bull; Bhavika Welfare Foundation</span>
                                    <div class="d-flex gap-2">
                                        <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-dark rounded-pill px-3"><i class="fa-solid fa-print me-1"></i> Print Proof</button>
                                        <a href="<?php echo e(app_url('verify/')); ?>" class="btn btn-sm btn-outline-success rounded-pill px-3">Verify Another</a>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="row g-3 mt-1">
                            <div class="col-md-4">
                                <div class="card-corporate p-4 h-100 text-center">
                                    <div class="rounded-circle bg-success bg-opacity-10 text-success d-inline-flex align-items-center justify-content-center mb-3" style="width:48px;height:48px;"><i class="fa-solid fa-qrcode fs-5"></i></div>
                                    <h3 class="h6 fw-bold mb-1">1. Scan or Enter Ref</h3>
                                    <p class="small text-muted mb-0">Scan the printed QR code or enter the official ID / Letter / Certificate number.</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card-corporate p-4 h-100 text-center">
                                    <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-inline-flex align-items-center justify-content-center mb-3" style="width:48px;height:48px;"><i class="fa-solid fa-database fs-5"></i></div>
                                    <h3 class="h6 fw-bold mb-1">2. Live Registry Check</h3>
                                    <p class="small text-muted mb-0">Token is verified in real time against our Section 8 compliance database.</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card-corporate p-4 h-100 text-center">
                                    <div class="rounded-circle bg-warning bg-opacity-10 text-warning d-inline-flex align-items-center justify-content-center mb-3" style="width:48px;height:48px;"><i class="fa-solid fa-shield-check fs-5"></i></div>
                                    <h3 class="h6 fw-bold mb-1">3. Instant Proof</h3>
                                    <p class="small text-muted mb-0">Displays VALID, EXPIRED, INACTIVE, REVOKED, or INVALID status with print proof.</p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
