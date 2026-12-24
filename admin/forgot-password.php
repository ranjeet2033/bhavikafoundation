<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';

$message = null;
$devResetLink = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $email = strtolower(clean_str($_POST['email'] ?? '', 150));
    if (valid_email($email)) {
        $stmt = db()->prepare('SELECT id, email FROM admin_users WHERE email = ? AND status = "active" LIMIT 1');
        $stmt->execute([$email]);
        if ($user = $stmt->fetch()) {
            $rawToken = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $rawToken);
            $expires = date('Y-m-d H:i:s', time() + 900);
            db()->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)')->execute([
                (int)$user['id'],
                $tokenHash,
                $expires,
            ]);
            audit_log('password_reset_requested', 'admin_user', (int)$user['id'], ['email' => $email], (int)$user['id']);
            if (($_ENV['APP_ENV'] ?? 'local') !== 'production') {
                $devResetLink = app_url('admin/reset-password.php?token=' . urlencode($rawToken));
            }
        }
    }
    $message = 'If an active account matches that email, a password reset link has been generated (valid for 15 minutes).';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | Bhavika Welfare Foundation</title>
    <link rel="icon" type="image/jpeg" href="../images/logo.jpg">
    <link rel="apple-touch-icon" href="../images/logo.jpg">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body style="background: linear-gradient(135deg, #0A2E1A 0%, #14532D 100%); min-height: 100vh;" class="d-flex align-items-center justify-content-center p-3">
    <div class="card border-0 shadow-lg rounded-4 p-4 p-md-5" style="max-width: 440px; width: 100%;">
        <h1 class="h4 fw-bold text-center mb-2">Forgot Password</h1>
        <p class="small text-muted text-center mb-4">Enter your admin account email to generate a secure reset token.</p>
        <?php if ($message): ?>
            <div class="alert alert-success small rounded-3">
                <?php echo e($message); ?>
                <?php if ($devResetLink): ?>
                    <hr class="my-2">
                    <div><strong>Local Reset Link:</strong><br><a href="<?php echo e($devResetLink); ?>" class="text-break"><?php echo e($devResetLink); ?></a></div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <form method="POST">
            <?php echo csrf_field(); ?>
            <div class="mb-3">
                <label class="form-label small fw-bold">Registered Email</label>
                <input type="email" name="email" class="form-control" required autofocus>
            </div>
            <button type="submit" class="btn btn-success w-100 py-2 fw-bold rounded-pill">Request Reset Link</button>
        </form>
        <div class="text-center mt-3">
            <a href="login.php" class="small text-muted text-decoration-none">&larr; Back to Login</a>
        </div>
    </div>
</body>
</html>
