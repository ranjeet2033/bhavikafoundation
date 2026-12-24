<?php
declare(strict_types=1);

header('Content-Type: application/json');
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$rawInput = file_get_contents('php://input');
$data = json_decode((string)$rawInput, true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON payload']);
    exit;
}

if (!verify_csrf($data['_csrf'] ?? null)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Security verification failed. Refresh the page and retry.']);
    exit;
}

if (empty($data['consent'])) {
    echo json_encode(['success' => false, 'message' => 'Please accept the donor consent confirmation.']);
    exit;
}

$amountInRupees = isset($data['amount']) ? (float)$data['amount'] : 0.0;
$name = clean_str($data['name'] ?? '', 120);
$email = strtolower(clean_str($data['email'] ?? '', 150));
$phone = clean_str($data['phone'] ?? '', 30);
$pan = strtoupper(clean_str($data['pan'] ?? '', 10));
$purpose = clean_str($data['purpose'] ?? 'General Welfare Fund', 160);
$message = clean_str($data['message'] ?? '', 500);
$projectId = isset($data['project_id']) && ctype_digit((string)$data['project_id']) && (int)$data['project_id'] > 0
    ? (int)$data['project_id'] : null;
$campaignId = isset($data['campaign_id']) && ctype_digit((string)$data['campaign_id']) && (int)$data['campaign_id'] > 0
    ? (int)$data['campaign_id'] : null;

if ($amountInRupees < 10 || $amountInRupees > 10000000) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid donation amount (minimum ₹10).']);
    exit;
}
if ($name === '' || !valid_email($email) || !valid_phone($phone)) {
    echo json_encode(['success' => false, 'message' => 'Please provide valid donor name, email, and phone number.']);
    exit;
}
if ($pan !== '' && !valid_pan($pan)) {
    echo json_encode(['success' => false, 'message' => 'Invalid PAN format. Expected format: ABCDE1234F.']);
    exit;
}

$amountInPaise = (int)round($amountInRupees * 100);
$receiptId = 'rcpt_' . time() . '_' . random_int(100, 999);
$isLiveConfigured = RAZORPAY_KEY_SECRET !== '' && RAZORPAY_KEY_SECRET !== 'YourRazorpaySecretKeyHere';

$orderId = null;
$isFallback = false;

if ($isLiveConfigured) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://api.razorpay.com/v1/orders');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_USERPWD, RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'amount' => $amountInPaise,
        'currency' => CURRENCY,
        'receipt' => $receiptId,
        'notes' => [
            'donor_name' => $name,
            'donor_email' => $email,
            'purpose' => $purpose,
            'organization' => ORG_NAME,
        ],
    ]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 12);

    $response = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200 && is_string($response)) {
        $orderData = json_decode($response, true);
        if (!empty($orderData['id'])) {
            $orderId = (string)$orderData['id'];
        }
    }
    if ($orderId === null) {
        http_response_code(502);
        echo json_encode(['success' => false, 'message' => 'Unable to initialize Razorpay order.']);
        exit;
    }
} else {
    if (($_ENV['APP_ENV'] ?? 'local') === 'production') {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Payment gateway is not yet configured for live transactions.']);
        exit;
    }
    $orderId = 'order_demo_' . bin2hex(random_bytes(6));
    $isFallback = true;
}

try {
    $pdo = db();
    $pdo->beginTransaction();

    $donorStmt = $pdo->prepare('SELECT id FROM donors WHERE email = ? AND phone = ? LIMIT 1');
    $donorStmt->execute([$email, $phone]);
    $donorId = $donorStmt->fetchColumn();

    if (!$donorId) {
        $insDonor = $pdo->prepare(
            'INSERT INTO donors (donor_type, full_name, email, phone, pan_masked) VALUES ("individual", ?, ?, ?, ?)'
        );
        $insDonor->execute([$name, $email, $phone, mask_pan($pan)]);
        $donorId = (int)$pdo->lastInsertId();
    }

    $receiptNo = 'BWF/RCPT/' . date('Y') . '/' . strtoupper(bin2hex(random_bytes(3)));
    $txnId = 'BWF-TXN-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    $qrToken = generate_qr_token(16);
    $is80g = (IS_80G_REGISTERED && REG_80G_NUMBER !== '') ? 1 : 0;

    $insDonation = $pdo->prepare(
        'INSERT INTO donations (donor_id, project_id, campaign_id, receipt_no, transaction_id, payment_gateway, razorpay_order_id, amount_paise, purpose, donor_message, consent_accepted, is_80g_eligible, currency, status, qr_token)
         VALUES (?, ?, ?, ?, ?, "razorpay", ?, ?, ?, ?, 1, ?, ?, "created", ?)'
    );
    $insDonation->execute([$donorId, $projectId, $campaignId, $receiptNo, $txnId, $orderId, $amountInPaise, $purpose, $message ?: null, $is80g, CURRENCY, $qrToken]);

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'order_id' => $orderId,
        'transaction_id' => $txnId,
        'key_id' => RAZORPAY_KEY_ID,
        'amount' => $amountInPaise,
        'currency' => CURRENCY,
        'is_fallback' => $isFallback,
    ]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not save donation order.']);
}
