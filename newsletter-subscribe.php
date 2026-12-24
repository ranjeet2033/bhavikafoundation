<?php
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$isAjax = (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
    || str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');

if (!verify_csrf()) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'message' => 'Security token expired. Please refresh and try again.']);
        exit;
    }
    flash_set('danger', 'Security verification failed. Please try again.');
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
    exit;
}

$email = strtolower(clean_str($_POST['email'] ?? '', 150));
if (!valid_email($email)) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'message' => 'Please enter a valid email address.']);
        exit;
    }
    flash_set('danger', 'Please enter a valid email address.');
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
    exit;
}

try {
    $stmt = db()->prepare(
        'INSERT INTO newsletter_subscribers (email, status) VALUES (?, "active")
         ON DUPLICATE KEY UPDATE status = "active"'
    );
    $stmt->execute([$email]);
    $msg = 'Thank you for subscribing to Bhavika Welfare Foundation updates.';
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => true, 'message' => $msg]);
        exit;
    }
    flash_set('success', $msg);
} catch (Throwable $e) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'message' => 'Unable to subscribe right now.']);
        exit;
    }
    flash_set('danger', 'Unable to subscribe right now.');
}

header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
exit;
