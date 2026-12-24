<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';

$rawToken = clean_str($_GET['token'] ?? ($_POST['token'] ?? ''), 128);
$tokenHash = $rawToken !== '' ? hash('sha256', $rawToken) : '';
$resetRow = null;

if ($tokenHash !== '') {
    $stmt = db()->prepare(
        'SELECT pr.*, u.email FROM password_resets pr
         INNER JOIN admin_users u ON u.id = pr.user_id
         WHERE pr.token_hash = ? AND pr.used_at IS NULL AND pr.expires_at > NOW() LIMIT 1'
    );
    $stmt->execute([$tokenHash]);
    $resetRow = $stmt->fetch() ?: null;
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Security token expired.';
    } elseif (!$resetRow) {
        $error = 'Reset link is invalid or expired.';
    } else {
        $p1 = (string)($_POST['password'] ?? '');
        $p2 = (string)($_POST['password_confirm'] ?? '');
        if (strlen($p1) < 10) {
            $error = 'Password must be at least 10 characters.';
        } elseif ($p1 !== $p2) {
            $error = 'Passwords do not match.';
        } else {
            $pdo = db();
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE admin_users SET password_hash = ?, failed_attempts = 0, locked_until = NULL WHERE id = ?')
                ->execute([password_hash($p1, PASSWORD_DEFAULT), (int)$resetRow['user_id']]);
            $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?')
                ->execute([(int)$resetRow['id']]);
            $pdo->prepare('UPDATE user_sessions SET revoked_at = NOW() WHERE user_id = ?')
                ->execute([(int)$resetRow['user_id']]);
            $pdo->commit();
            audit_log('password_reset_completed', 'admin_user', (int)$resetRow['user_id'], [], (int)$resetRow['user_id']);
            header('Location: login.php?reset=1');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | Bhavika Welfare Foundation</title>
    <link rel="icon" type="image/jpeg" href="../images/logo.jpg">
    <link rel="apple-touch-icon" href="../images/logo.jpg">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body style="background: linear-gradient(135deg, #0A2E1A 0%, #14532D 100%); min-height: 100vh;" class="d-flex align-items-center justify-content-center p-3">
    <div class="card border-0 shadow-lg rounded-4 p-4 p-md-5" style="max-width: 440px; width: 100%;">
        <h1 class="h4 fw-bold text-center mb-2">Set New Password</h1>
        <?php if ($error): ?>
            <div class="alert alert-danger small rounded-3"><?php echo e($error); ?></div>
        <?php endif; ?>

        <?php if (!$resetRow): ?>
            <div class="alert alert-warning small rounded-3">This password reset link is invalid or has expired.</div>
            <a href="forgot-password.php" class="btn btn-outline-success w-100 rounded-pill">Request New Link</a>
        <?php else: ?>
            <p class="small text-muted text-center mb-4">Resetting password for <strong><?php echo e($resetRow['email']); ?></strong></p>
            <form method="POST">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="token" value="<?php echo e($rawToken); ?>">
                <div class="mb-3">
                    <label class="form-label small fw-bold" for="resetPassword">New Password (min 10 characters)</label>
                    <div class="input-group">
                        <input type="password" id="resetPassword" name="password" class="form-control" required minlength="10">
                        <button type="button" class="btn btn-outline-secondary toggle-password" data-target="resetPassword" aria-label="Show password" aria-pressed="false" title="Show / Hide Password">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16" class="icon-eye"><path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8M1.173 8a13 13 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5s3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5s-3.879-1.168-5.168-2.457A13 13 0 0 1 1.172 8z"/><path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5M4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0"/></svg>
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16" class="icon-eye-slash d-none"><path d="M13.359 11.238C15.06 9.72 16 8 16 8s-3-5.5-8-5.5a7 7 0 0 0-2.79.588l.77.771A6 6 0 0 1 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755q-.247.248-.517.486z"/><path d="M11.297 9.176a3.5 3.5 0 0 0-4.474-4.474l.823.823a2.5 2.5 0 0 1 2.829 2.829zm-2.943 1.299.822.822a3.5 3.5 0 0 1-4.474-4.474l.823.823a2.5 2.5 0 0 0 2.829 2.829"/><path d="M3.35 5.47q-.27.24-.518.487A13 13 0 0 0 1.172 8l.195.288c.335.48.83 1.12 1.465 1.755C4.121 11.332 5.881 12.5 8 12.5c.716 0 1.39-.133 2.02-.36l.77.772A7 7 0 0 1 8 13.5C3 13.5 0 8 0 8s.939-1.721 2.641-3.238l.708.709zm10.296 8.884-12-12 .708-.708 12 12z"/></svg>
                        </button>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label small fw-bold" for="resetPasswordConfirm">Confirm Password</label>
                    <div class="input-group">
                        <input type="password" id="resetPasswordConfirm" name="password_confirm" class="form-control" required minlength="10">
                        <button type="button" class="btn btn-outline-secondary toggle-password" data-target="resetPasswordConfirm" aria-label="Show password" aria-pressed="false" title="Show / Hide Password">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16" class="icon-eye"><path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8M1.173 8a13 13 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5s3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5s-3.879-1.168-5.168-2.457A13 13 0 0 1 1.172 8z"/><path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5M4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0"/></svg>
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16" class="icon-eye-slash d-none"><path d="M13.359 11.238C15.06 9.72 16 8 16 8s-3-5.5-8-5.5a7 7 0 0 0-2.79.588l.77.771A6 6 0 0 1 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755q-.247.248-.517.486z"/><path d="M11.297 9.176a3.5 3.5 0 0 0-4.474-4.474l.823.823a2.5 2.5 0 0 1 2.829 2.829zm-2.943 1.299.822.822a3.5 3.5 0 0 1-4.474-4.474l.823.823a2.5 2.5 0 0 0 2.829 2.829"/><path d="M3.35 5.47q-.27.24-.518.487A13 13 0 0 0 1.172 8l.195.288c.335.48.83 1.12 1.465 1.755C4.121 11.332 5.881 12.5 8 12.5c.716 0 1.39-.133 2.02-.36l.77.772A7 7 0 0 1 8 13.5C3 13.5 0 8 0 8s.939-1.721 2.641-3.238l.708.709zm10.296 8.884-12-12 .708-.708 12 12z"/></svg>
                        </button>
                    </div>
                </div>
                <button type="submit" class="btn btn-success w-100 py-2 fw-bold rounded-pill">Reset Password</button>
            </form>
        <?php endif; ?>
    </div>
    <script>
    document.querySelectorAll('.toggle-password').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.getAttribute('data-target'));
            if (!input) return;
            var showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            btn.setAttribute('aria-pressed', showing ? 'false' : 'true');
            btn.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
            btn.querySelector('.icon-eye').classList.toggle('d-none', !showing);
            btn.querySelector('.icon-eye-slash').classList.toggle('d-none', showing);
        });
    });
    </script>
</body>
</html>
