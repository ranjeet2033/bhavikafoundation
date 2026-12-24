<?php
declare(strict_types=1);

header('Content-Type: application/json');
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed']);
    exit;
}

$rawBody = (string)file_get_contents('php://input');
$sig = (string)($_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '');
$webhookSecret = RAZORPAY_WEBHOOK_SECRET;

if ($webhookSecret === '' || $webhookSecret === 'YourRazorpayWebhookSecretHere') {
    if (($_ENV['APP_ENV'] ?? 'local') === 'production') {
        http_response_code(500);
        echo json_encode(['ok' => false, 'message' => 'Webhook secret not configured']);
        exit;
    }
}

$expected = hash_hmac('sha256', $rawBody, $webhookSecret);
if ($sig === '' || !hash_equals($expected, $sig)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Invalid webhook signature']);
    exit;
}

$payload = json_decode($rawBody, true);
if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Invalid JSON']);
    exit;
}

$eventId = clean_str($_SERVER['HTTP_X_RAZORPAY_EVENT_ID'] ?? ($payload['event_id'] ?? hash('sha256', $rawBody)), 120);
$eventType = clean_str($payload['event'] ?? 'unknown', 80);
$entity = $payload['payload']['payment']['entity'] ?? [];
$orderId = clean_str($entity['order_id'] ?? '', 100);
$paymentId = clean_str($entity['id'] ?? '', 100);

$pdo = db();

// Prevent duplicate webhook processing
$chk = $pdo->prepare('SELECT id FROM donation_webhooks WHERE event_id = ? LIMIT 1');
$chk->execute([$eventId]);
if ($chk->fetch()) {
    echo json_encode(['ok' => true, 'duplicate' => true]);
    exit;
}

$pdo->beginTransaction();
$pdo->prepare(
    'INSERT INTO donation_webhooks (event_id, event_type, razorpay_order_id, razorpay_payment_id, signature_valid, payload_json)
     VALUES (?, ?, ?, ?, 1, ?)'
)->execute([$eventId, $eventType, $orderId ?: null, $paymentId ?: null, $rawBody]);

if ($orderId !== '' && $paymentId !== '') {
    $dStmt = $pdo->prepare('SELECT * FROM donations WHERE razorpay_order_id = ? LIMIT 1');
    $dStmt->execute([$orderId]);
    if ($don = $dStmt->fetch()) {
        if ($eventType === 'payment.captured' && $don['status'] !== 'paid') {
            $pdo->prepare('UPDATE donations SET razorpay_payment_id = ?, status = "paid", paid_at = NOW() WHERE id = ?')
                ->execute([$paymentId, (int)$don['id']]);
            $amt = ((int)$don['amount_paise']) / 100;
            if (!empty($don['project_id'])) {
                $pdo->prepare('UPDATE csr_projects SET funding_received = funding_received + ? WHERE id = ?')->execute([$amt, (int)$don['project_id']]);
            }
            if (!empty($don['campaign_id'])) {
                $pdo->prepare('UPDATE fundraising_campaigns SET raised_amount = raised_amount + ? WHERE id = ?')->execute([$amt, (int)$don['campaign_id']]);
            }
        } elseif ($eventType === 'payment.failed' && $don['status'] === 'created') {
            $pdo->prepare('UPDATE donations SET status = "failed" WHERE id = ?')->execute([(int)$don['id']]);
        }
    }
}
$pdo->commit();

echo json_encode(['ok' => true]);
