<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';

if (current_admin()) {
    header('Location: index.php');
    exit;
}
if (empty($_SESSION['pending_2fa_user_id'])) {
    header('Location: login.php');
    exit;
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Security token expired.';
    } else {
        $code = clean_str($_POST['code'] ?? '', 10);
        $res = complete_2fa_login($code);
        if ($res['ok']) {
            header('Location: index.php');
            exit;
        }
        $error = $res['error'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Two-Factor Authentication | Bhavika Welfare Foundation</title>
    <link rel="icon" type="image/jpeg" href="../images/logo.jpg">
    <link rel="apple-touch-icon" href="../images/logo.jpg">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body style="background: linear-gradient(135deg, #0A2E1A 0%, #14532D 100%); min-height: 100vh;" class="d-flex align-items-center justify-content-center p-3">
    <div class="card border-0 shadow-lg rounded-4 p-4 p-md-5" style="max-width: 420px; width: 100%;">
        <div class="text-center mb-4">
            <h1 class="h4 fw-bold text-dark mb-1">Two-Factor Verification</h1>
            <p class="small text-muted mb-0">Enter the 6-digit code from your authenticator app.</p>
        </div>
        <?php if ($error): ?>
            <div class="alert alert-danger small rounded-3"><?php echo e($error); ?></div>
        <?php endif; ?>
        <form method="POST" action="verify-2fa.php">
            <?php echo csrf_field(); ?>
            <div class="mb-4">
                <label class="form-label small fw-bold">6-Digit Code</label>
                <input type="text" name="code" class="form-control form-control-lg text-center fw-bold" maxlength="6" pattern="[0-9]{6}" required autofocus placeholder="000000">
            </div>
            <button type="submit" class="btn btn-success w-100 py-2 fw-bold rounded-pill">Verify &amp; Continue</button>
        </form>
        <div class="text-center mt-3">
            <a href="login.php" class="small text-muted text-decoration-none">Back to Login</a>
        </div>
    </div>
</body>
</html>
