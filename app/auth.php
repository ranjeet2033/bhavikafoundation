<?php
declare(strict_types=1);

function current_admin(): ?array
{
    if (empty($_SESSION['admin_user_id'])) {
        return null;
    }

    static $cached = null;
    if (is_array($cached) && (int)$cached['id'] === (int)$_SESSION['admin_user_id']) {
        return $cached;
    }

    $pdo = db();
    $stmt = $pdo->prepare(
        'SELECT u.id, u.full_name, u.email, u.phone, u.status, u.two_factor_enabled, u.two_factor_secret, u.session_timeout_minutes,
                r.id AS role_id, r.slug AS role_slug, r.name AS role_name
         FROM admin_users u
         INNER JOIN roles r ON r.id = u.role_id
         WHERE u.id = ? LIMIT 1'
    );
    $stmt->execute([(int)$_SESSION['admin_user_id']]);
    $user = $stmt->fetch();

    if (!$user || $user['status'] !== 'active') {
        unset($_SESSION['admin_user_id']);
        return null;
    }

    $timeoutMin = max(5, (int)($user['session_timeout_minutes'] ?? 30));
    $sid = session_id();

    if ($sid !== '') {
        $sessStmt = $pdo->prepare('SELECT * FROM user_sessions WHERE session_id = ? AND user_id = ? LIMIT 1');
        $sessStmt->execute([$sid, (int)$user['id']]);
        $sessRow = $sessStmt->fetch();

        if ($sessRow) {
            if ($sessRow['revoked_at'] !== null || strtotime($sessRow['expires_at']) <= time()) {
                audit_log('session_expired', 'admin_user', (int)$user['id'], [], (int)$user['id']);
                $_SESSION = [];
                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_destroy();
                }
                return null;
            }
            $newExp = date('Y-m-d H:i:s', time() + ($timeoutMin * 60));
            $pdo->prepare('UPDATE user_sessions SET last_activity = NOW(), expires_at = ? WHERE id = ?')
                ->execute([$newExp, (int)$sessRow['id']]);
        }
    }

    $_SESSION['admin_last_activity'] = time();
    $cached = $user;
    return $cached;
}

function require_admin(array $allowedRoles = []): array
{
    $user = current_admin();
    if (!$user) {
        header('Location: ' . app_url('admin/login.php?timeout=1'));
        exit;
    }
    if (!empty($allowedRoles) && !in_array($user['role_slug'], $allowedRoles, true) && !in_array($user['role_slug'], ['super_admin', 'admin'], true)) {
        audit_log('unauthorized_access_attempt', 'admin_route', $_SERVER['REQUEST_URI'] ?? '', ['role' => $user['role_slug']]);
        http_response_code(403);
        echo '<!DOCTYPE html><html><body style="font-family:sans-serif;padding:40px;"><h2>403 Forbidden</h2><p>You do not have permission to access this module.</p><a href="index.php">Back to Dashboard</a></body></html>';
        exit;
    }
    return $user;
}

function audit_log(string $action, string $entityType, $entityId = null, array $details = [], ?int $userId = null): void
{
    try {
        $uid = $userId ?? (isset($_SESSION['admin_user_id']) ? (int)$_SESSION['admin_user_id'] : null);
        $stmt = db()->prepare(
            'INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details_json, ip_address, user_agent)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $uid,
            substr($action, 0, 100),
            substr($entityType, 0, 80),
            $entityId !== null ? substr((string)$entityId, 0, 80) : null,
            !empty($details) ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
            client_ip(),
            substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
        ]);
    } catch (Throwable $e) {
        // Never break user flow if audit log write fails
    }
}

function finalize_admin_session(array $user): void
{
    $pdo = db();
    $pdo->prepare('UPDATE admin_users SET failed_attempts = 0, locked_until = NULL, last_login_at = NOW() WHERE id = ?')
        ->execute([(int)$user['id']]);

    session_regenerate_id(true);
    $_SESSION['admin_user_id'] = (int)$user['id'];
    $_SESSION['admin_last_activity'] = time();
    unset($_SESSION['pending_2fa_user_id'], $_SESSION['pending_2fa_expires']);

    $sid = session_id();
    $timeoutMin = max(5, (int)($user['session_timeout_minutes'] ?? 30));
    $expiresAt = date('Y-m-d H:i:s', time() + ($timeoutMin * 60));

    $pdo->prepare(
        'INSERT INTO user_sessions (session_id, user_id, ip_address, user_agent, last_activity, expires_at)
         VALUES (?, ?, ?, ?, NOW(), ?)
         ON DUPLICATE KEY UPDATE last_activity = NOW(), expires_at = VALUES(expires_at), revoked_at = NULL'
    )->execute([
        $sid,
        (int)$user['id'],
        client_ip(),
        substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
        $expiresAt,
    ]);

    audit_log('login_success', 'admin_user', (int)$user['id'], ['email' => $user['email']], (int)$user['id']);
}

function attempt_admin_login(string $email, string $password): array
{
    $email = strtolower(trim($email));
    $ip = client_ip();

    $rateStmt = db()->prepare(
        'SELECT COUNT(*) FROM login_attempts WHERE ip_address = ? AND success = 0 AND attempted_at >= (NOW() - INTERVAL 15 MINUTE)'
    );
    $rateStmt->execute([$ip]);
    if ((int)$rateStmt->fetchColumn() >= 10) {
        return ['ok' => false, 'error' => 'Too many failed login attempts. Please wait 15 minutes.'];
    }

    $stmt = db()->prepare('SELECT * FROM admin_users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && $user['locked_until'] && strtotime($user['locked_until']) > time()) {
        return ['ok' => false, 'error' => 'Account temporarily locked due to failed attempts. Try again later.'];
    }

    $valid = $user && $user['status'] === 'active' && password_verify($password, $user['password_hash']);

    db()->prepare('INSERT INTO login_attempts (email, ip_address, success) VALUES (?, ?, ?)')->execute([
        $email,
        $ip,
        $valid ? 1 : 0,
    ]);

    if (!$valid) {
        if ($user) {
            $attempts = (int)$user['failed_attempts'] + 1;
            $lockedUntil = $attempts >= 5 ? date('Y-m-d H:i:s', time() + 900) : null;
            db()->prepare('UPDATE admin_users SET failed_attempts = ?, locked_until = ? WHERE id = ?')->execute([
                $attempts,
                $lockedUntil,
                (int)$user['id'],
            ]);
        }
        audit_log('login_failed', 'admin_user', $user['id'] ?? null, ['email' => $email], null);
        return ['ok' => false, 'error' => 'Invalid email or password.'];
    }

    if ((int)$user['two_factor_enabled'] === 1 && !empty($user['two_factor_secret'])) {
        session_regenerate_id(true);
        $_SESSION['pending_2fa_user_id'] = (int)$user['id'];
        $_SESSION['pending_2fa_expires'] = time() + 300;
        return ['ok' => true, 'requires_2fa' => true];
    }

    finalize_admin_session($user);
    return ['ok' => true, 'requires_2fa' => false];
}

function complete_2fa_login(string $code): array
{
    $uid = (int)($_SESSION['pending_2fa_user_id'] ?? 0);
    $exp = (int)($_SESSION['pending_2fa_expires'] ?? 0);
    if ($uid <= 0 || $exp < time()) {
        unset($_SESSION['pending_2fa_user_id'], $_SESSION['pending_2fa_expires']);
        return ['ok' => false, 'error' => '2FA session expired. Please sign in again.'];
    }

    $stmt = db()->prepare('SELECT * FROM admin_users WHERE id = ? AND status = "active" LIMIT 1');
    $stmt->execute([$uid]);
    $user = $stmt->fetch();
    if (!$user || !totp_verify_code((string)$user['two_factor_secret'], $code)) {
        audit_log('2fa_failed', 'admin_user', $uid, [], $uid);
        return ['ok' => false, 'error' => 'Invalid 6-digit authentication code.'];
    }

    finalize_admin_session($user);
    audit_log('2fa_verified', 'admin_user', $uid, [], $uid);
    return ['ok' => true];
}

function logout_admin(): void
{
    $uid = isset($_SESSION['admin_user_id']) ? (int)$_SESSION['admin_user_id'] : null;
    $sid = session_id();
    if ($sid !== '') {
        try {
            db()->prepare('UPDATE user_sessions SET revoked_at = NOW() WHERE session_id = ?')->execute([$sid]);
        } catch (Throwable $e) {
        }
    }
    if ($uid) {
        audit_log('logout', 'admin_user', $uid, [], $uid);
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
