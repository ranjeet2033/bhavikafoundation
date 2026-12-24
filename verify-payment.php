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
    echo json_encode(['success' => false, 'message' => 'Security verification failed.']);
    exit;
}

$paymentId = clean_str($data['razorpay_payment_id'] ?? '', 100);
$orderId = clean_str($data['razorpay_order_id'] ?? ($data['local_order_id'] ?? ''), 100);
$signature = clean_str($data['razorpay_signature'] ?? '', 150);

if ($paymentId === '' || $orderId === '') {
    echo json_encode(['success' => false, 'message' => 'Payment ID or Order ID missing']);
    exit;
}

$pdo = db();

// Duplicate payment prevention: check if payment_id was already recorded on another order
$dupStmt = $pdo->prepare('SELECT id, razorpay_order_id FROM donations WHERE razorpay_payment_id = ? LIMIT 1');
$dupStmt->execute([$paymentId]);
if ($dup = $dupStmt->fetch()) {
    if ($dup['razorpay_order_id'] !== $orderId) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Duplicate payment reference rejected.']);
        exit;
    }
}

$stmt = $pdo->prepare(
    'SELECT d.*, dn.full_name AS donor_name
     FROM donations d
     INNER JOIN donors dn ON dn.id = d.donor_id
     WHERE d.razorpay_order_id = ? LIMIT 1'
);
$stmt->execute([$orderId]);
$donation = $stmt->fetch();

if (!$donation) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Matching donation order not found.']);
    exit;
}

// Idempotent return if already verified/paid
if ($donation['status'] === 'paid') {
    echo json_encode([
        'success' => true,
        'message' => 'Payment already verified.',
        'receipt_no' => $donation['receipt_no'],
        'transaction_id' => $donation['transaction_id'],
        'qr_token' => $donation['qr_token'],
        'payment_id' => $donation['razorpay_payment_id'] ?: $paymentId,
        'order_id' => $orderId,
        'donor_name' => $donation['donor_name'],
        'amount' => ((int)$donation['amount_paise']) / 100,
        'date' => date('d M Y, h:i A', strtotime((string)($donation['paid_at'] ?: $donation['created_at']))),
    ]);
    exit;
}

$isLiveConfigured = RAZORPAY_KEY_SECRET !== '' && RAZORPAY_KEY_SECRET !== 'YourRazorpaySecretKeyHere';
$verified = false;

if ($isLiveConfigured) {
    if ($signature !== '') {
        $expectedSignature = hash_hmac('sha256', $orderId . '|' . $paymentId, RAZORPAY_KEY_SECRET);
        $verified = hash_equals($expectedSignature, $signature);
    }
} elseif (($_ENV['APP_ENV'] ?? 'local') !== 'production' && str_starts_with($orderId, 'order_demo_')) {
    $verified = true;
}

if (!$verified) {
    $pdo->prepare('UPDATE donations SET status = "failed" WHERE id = ?')->execute([(int)$donation['id']]);
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Payment signature verification failed']);
    exit;
}

$pdo->beginTransaction();
$pdo->prepare(
    'UPDATE donations SET razorpay_payment_id = ?, razorpay_signature = ?, status = "paid", paid_at = NOW() WHERE id = ? AND status != "paid"'
)->execute([$paymentId, $signature ?: null, (int)$donation['id']]);

$amtRupees = ((int)$donation['amount_paise']) / 100;
if (!empty($donation['project_id'])) {
    $pdo->prepare('UPDATE csr_projects SET funding_received = funding_received + ? WHERE id = ?')
        ->execute([$amtRupees, (int)$donation['project_id']]);
}
if (!empty($donation['campaign_id'])) {
    $pdo->prepare('UPDATE fundraising_campaigns SET raised_amount = raised_amount + ? WHERE id = ?')
        ->execute([$amtRupees, (int)$donation['campaign_id']]);
}
$pdo->commit();

echo json_encode([
    'success' => true,
    'message' => 'Payment verified successfully',
    'receipt_no' => $donation['receipt_no'],
    'transaction_id' => $donation['transaction_id'],
    'qr_token' => $donation['qr_token'],
    'payment_id' => $paymentId,
    'order_id' => $orderId,
    'donor_name' => $donation['donor_name'],
    'amount' => $amtRupees,
    'date' => date('d M Y, h:i A'),
]);
