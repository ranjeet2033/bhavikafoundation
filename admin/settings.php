<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
$adminUser = require_permission('settings_security');

$pdo = db();
$isSuper = in_array($adminUser['role_slug'], ['super_admin', 'admin'], true);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'save_settings' && $isSuper) {
        $keys = ['org_tagline', 'ticker_text', 'org_address', 'org_phone', 'org_alt_phone', 'org_email', 'cin_number', 'registration_no', 'section8_licence_no', 'darpan_id', 'upi_id'];
        $stmt = $pdo->prepare('INSERT INTO site_settings (setting_key, setting_value, updated_by) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)');
        foreach ($keys as $k) {
            $stmt->execute([$k, clean_str($_POST[$k] ?? '', 300), (int)$adminUser['id']]);
        }
        audit_log('settings_updated', 'site_settings');
        flash_set('success', 'Foundation website & statutory settings updated.');
    } elseif ($action === 'change_password') {
        $cur = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $conf = (string)($_POST['confirm_password'] ?? '');
        $uStmt = $pdo->prepare('SELECT password_hash FROM admin_users WHERE id = ? LIMIT 1');
        $uStmt->execute([(int)$adminUser['id']]);
        $hash = (string)$uStmt->fetchColumn();

        if (!password_verify($cur, $hash)) {
            flash_set('danger', 'Current password is incorrect.');
        } elseif (strlen($new) < 10) {
            flash_set('danger', 'New password must be at least 10 characters.');
        } elseif ($new !== $conf) {
            flash_set('danger', 'New password and confirmation do not match.');
        } else {
            $pdo->prepare('UPDATE admin_users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), (int)$adminUser['id']]);
            audit_log('password_changed', 'admin_user', (int)$adminUser['id']);
            flash_set('success', 'Password updated successfully.');
        }
    } elseif ($action === 'setup_2fa') {
        $_SESSION['_pending_totp_setup'] = totp_generate_secret(16);
        flash_set('success', 'Scan the QR code below with Google Authenticator / Authy and enter the 6-digit code to enable 2FA.');
    } elseif ($action === 'enable_2fa') {
        $secret = (string)($_SESSION['_pending_totp_setup'] ?? '');
        $code = clean_str($_POST['code'] ?? '', 10);
        if ($secret !== '' && totp_verify_code($secret, $code)) {
            $pdo->prepare('UPDATE admin_users SET two_factor_enabled = 1, two_factor_secret = ? WHERE id = ?')
                ->execute([$secret, (int)$adminUser['id']]);
            unset($_SESSION['_pending_totp_setup']);
            audit_log('2fa_enabled', 'admin_user', (int)$adminUser['id']);
            flash_set('success', 'Two-Factor Authentication enabled on your account.');
        } else {
            flash_set('danger', 'Invalid 6-digit code. 2FA was not enabled.');
        }
    } elseif ($action === 'disable_2fa') {
        $pdo->prepare('UPDATE admin_users SET two_factor_enabled = 0, two_factor_secret = NULL WHERE id = ?')
            ->execute([(int)$adminUser['id']]);
        audit_log('2fa_disabled', 'admin_user', (int)$adminUser['id']);
        flash_set('success', 'Two-Factor Authentication disabled.');
    } elseif ($action === 'update_timeout') {
        $mins = max(5, min(240, (int)($_POST['timeout_minutes'] ?? 30)));
        $pdo->prepare('UPDATE admin_users SET session_timeout_minutes = ? WHERE id = ?')
            ->execute([$mins, (int)$adminUser['id']]);
        audit_log('session_timeout_updated', 'admin_user', (int)$adminUser['id'], ['minutes' => $mins]);
        flash_set('success', 'Session timeout updated to ' . $mins . ' minutes.');
    } elseif ($action === 'revoke_session') {
        $sid = (int)($_POST['session_row_id'] ?? 0);
        $pdo->prepare('UPDATE user_sessions SET revoked_at = NOW() WHERE id = ? AND user_id = ?')->execute([$sid, (int)$adminUser['id']]);
        audit_log('session_revoked', 'user_session', $sid);
        flash_set('success', 'Session revoked.');
    } elseif ($action === 'revoke_other_sessions') {
        $pdo->prepare('UPDATE user_sessions SET revoked_at = NOW() WHERE user_id = ? AND session_id != ? AND revoked_at IS NULL')
            ->execute([(int)$adminUser['id'], session_id()]);
        audit_log('other_sessions_revoked', 'admin_user', (int)$adminUser['id']);
        flash_set('success', 'All other active sessions have been signed out.');
    }
    header('Location: settings.php');
    exit;
}

$pendingSecret = (string)($_SESSION['_pending_totp_setup'] ?? '');
$pendingQr = $pendingSecret !== '' ? qr_svg_data_uri(totp_provisioning_uri($adminUser['email'], $pendingSecret)) : '';

$sessionsStmt = $pdo->prepare('SELECT * FROM user_sessions WHERE user_id = ? ORDER BY last_activity DESC LIMIT 12');
$sessionsStmt->execute([(int)$adminUser['id']]);
$sessions = $sessionsStmt->fetchAll();

$activeSessionCount = 0;
foreach ($sessions as $sr) {
    if (empty($sr['revoked_at']) && strtotime($sr['expires_at']) > time()) {
        $activeSessionCount++;
    }
}

$adminActive = 'settings';
$adminHeading = 'Settings, 2FA & Session Security';
require_once __DIR__ . '/includes/layout_top.php';
?>

<!-- Security Status Strip -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0d6efd;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Signed In As</div><div class="fs-6 fw-bold text-dark lh-sm"><?php echo e($adminUser['role_name']); ?></div></div>
                <span class="erp-kpi-icon bg-primary-subtle text-primary"><i class="fa-solid fa-user-shield"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:<?php echo (int)$adminUser['two_factor_enabled']===1?'#198754':'#f59e0b'; ?>;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Two-Factor Auth</div><div class="fs-4 fw-bold text-<?php echo (int)$adminUser['two_factor_enabled']===1?'success':'warning'; ?> lh-1"><?php echo (int)$adminUser['two_factor_enabled']===1?'Enabled':'Off'; ?></div></div>
                <span class="erp-kpi-icon bg-<?php echo (int)$adminUser['two_factor_enabled']===1?'success':'warning'; ?>-subtle text-<?php echo (int)$adminUser['two_factor_enabled']===1?'success':'warning'; ?>"><i class="fa-solid fa-shield-halved"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#0dcaf0;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Idle Timeout</div><div class="fs-3 fw-bold text-dark lh-1"><?php echo (int)$adminUser['session_timeout_minutes']; ?>m</div></div>
                <span class="erp-kpi-icon bg-info-subtle text-info"><i class="fa-regular fa-clock"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card erp-kpi shadow-sm rounded-4 p-3 h-100 bg-white" style="border-top-color:#198754;">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="small text-muted fw-semibold mb-1">Active Sessions</div><div class="fs-3 fw-bold text-success lh-1"><?php echo $activeSessionCount; ?></div></div>
                <span class="erp-kpi-icon bg-success-subtle text-success"><i class="fa-solid fa-laptop"></i></span>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4">
            <h2 class="h6 fw-bold mb-3"><i class="fa-solid fa-key text-success me-1"></i> Change Password</h2>
            <form method="POST">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="change_password">
                <div class="mb-2">
                    <label class="form-label small fw-bold" for="curPass">Current Password *</label>
                    <div class="input-group input-group-sm">
                        <input type="password" id="curPass" name="current_password" class="form-control" required>
                        <button type="button" class="btn btn-outline-secondary toggle-pass" data-target="curPass"><i class="fa-regular fa-eye"></i></button>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-bold" for="newPass">New Password (min 10 chars) *</label>
                    <div class="input-group input-group-sm">
                        <input type="password" id="newPass" name="new_password" class="form-control" required minlength="10">
                        <button type="button" class="btn btn-outline-secondary toggle-pass" data-target="newPass"><i class="fa-regular fa-eye"></i></button>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold" for="confPass">Confirm New Password *</label>
                    <div class="input-group input-group-sm">
                        <input type="password" id="confPass" name="confirm_password" class="form-control" required minlength="10">
                        <button type="button" class="btn btn-outline-secondary toggle-pass" data-target="confPass"><i class="fa-regular fa-eye"></i></button>
                    </div>
                </div>
                <button class="btn btn-dark btn-sm fw-bold rounded-pill px-4" type="submit">Update Password</button>
            </form>
        </div>

        <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4">
            <h2 class="h6 fw-bold mb-3"><i class="fa-solid fa-shield-halved text-success me-1"></i> Two-Factor Authentication (TOTP)</h2>
            <?php if ((int)$adminUser['two_factor_enabled'] === 1): ?>
                <div class="alert alert-success small py-2 rounded-3">2FA is currently <strong>ENABLED</strong> on your account.</div>
                <form method="POST" onsubmit="return confirm('Disable 2FA?');">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="disable_2fa">
                    <button class="btn btn-sm btn-outline-danger rounded-pill px-3" type="submit">Disable 2FA</button>
                </form>
            <?php elseif ($pendingSecret !== ''): ?>
                <div class="text-center mb-3">
                    <?php if ($pendingQr !== ''): ?>
                        <img src="<?php echo e($pendingQr); ?>" alt="2FA QR" style="width:160px;height:160px;" class="mb-2 border rounded p-1 bg-white">
                    <?php endif; ?>
                    <div class="small text-muted">Manual Secret: <code><?php echo e($pendingSecret); ?></code></div>
                </div>
                <form method="POST" class="d-flex gap-2">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="enable_2fa">
                    <input type="text" name="code" class="form-control form-control-sm" placeholder="Enter 6-digit code" pattern="[0-9]{6}" required>
                    <button class="btn btn-sm btn-success text-nowrap rounded-pill px-3" type="submit">Verify &amp; Enable</button>
                </form>
            <?php else: ?>
                <p class="small text-muted">Protect your account with an authenticator app (Google Authenticator / Authy).</p>
                <form method="POST">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="setup_2fa">
                    <button class="btn btn-sm btn-success rounded-pill px-4 fw-semibold" type="submit">Setup 2FA Now</button>
                </form>
            <?php endif; ?>
        </div>

        <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4">
            <h2 class="h6 fw-bold mb-2"><i class="fa-regular fa-clock text-success me-1"></i> Session Idle Timeout</h2>
            <p class="small text-muted mb-2">Automatically sign out inactive sessions (5–240 minutes).</p>
            <form method="POST" class="d-flex gap-2 align-items-center">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="update_timeout">
                <input type="number" name="timeout_minutes" class="form-control form-control-sm" style="width:100px;" min="5" max="240" value="<?php echo (int)$adminUser['session_timeout_minutes']; ?>">
                <span class="small text-muted">minutes</span>
                <button class="btn btn-sm btn-outline-success rounded-pill px-3" type="submit">Save</button>
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <?php if ($isSuper): ?>
            <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4">
                <h2 class="h6 fw-bold mb-3"><i class="fa-solid fa-sliders text-success me-1"></i> Foundation Website &amp; Statutory Settings</h2>
                <form method="POST">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="save_settings">
                    <div class="mb-2"><label class="form-label small fw-bold">Tagline</label><input type="text" name="org_tagline" class="form-control form-control-sm" value="<?php echo e(get_setting('org_tagline', ORG_TAGLINE)); ?>"></div>
                    <div class="mb-2"><label class="form-label small fw-bold">Top Bar Ticker</label><input type="text" name="ticker_text" class="form-control form-control-sm" value="<?php echo e(get_setting('ticker_text')); ?>"></div>
                    <div class="mb-2"><label class="form-label small fw-bold">Registered Address</label><input type="text" name="org_address" class="form-control form-control-sm" value="<?php echo e(get_setting('org_address', ORG_ADDRESS)); ?>"></div>
                    <div class="row g-2 mb-2">
                        <div class="col-md-4"><label class="form-label small fw-bold">Primary Phone</label><input type="text" name="org_phone" class="form-control form-control-sm" value="<?php echo e(get_setting('org_phone', ORG_PHONE)); ?>"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Alt Phone</label><input type="text" name="org_alt_phone" class="form-control form-control-sm" value="<?php echo e(get_setting('org_alt_phone', ORG_ALT_PHONE)); ?>"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Official Email</label><input type="email" name="org_email" class="form-control form-control-sm" value="<?php echo e(get_setting('org_email', ORG_EMAIL)); ?>"></div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6"><label class="form-label small fw-bold">CIN Number</label><input type="text" name="cin_number" class="form-control form-control-sm" value="<?php echo e(get_setting('cin_number', 'U88900UT2026NPL021986')); ?>"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">Registration No.</label><input type="text" name="registration_no" class="form-control form-control-sm" value="<?php echo e(get_setting('registration_no', '021986')); ?>"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Sec 8 Licence</label><input type="text" name="section8_licence_no" class="form-control form-control-sm" value="<?php echo e(get_setting('section8_licence_no', '189318')); ?>"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">NGO Darpan ID</label><input type="text" name="darpan_id" class="form-control form-control-sm" value="<?php echo e(get_setting('darpan_id', 'UK/2026/1165289')); ?>"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">UPI ID (Donate)</label><input type="text" name="upi_id" class="form-control form-control-sm" value="<?php echo e(get_setting('upi_id', '')); ?>" placeholder="optional@upi"></div>
                    </div>
                    <button class="btn btn-success btn-sm fw-bold rounded-pill px-4" type="submit">Save Settings</button>
                </form>
            </div>
        <?php endif; ?>

        <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h2 class="h6 fw-bold mb-0"><i class="fa-solid fa-laptop text-success me-1"></i> Active &amp; Recent Sessions</h2>
                <form method="POST" onsubmit="return confirm('Sign out all other active sessions?');">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="revoke_other_sessions">
                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3 py-0">Revoke Other Sessions</button>
                </form>
            </div>
            <?php if (empty($sessions)): ?>
                <p class="small text-muted mb-0">No active sessions recorded.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light small"><tr><th>IP</th><th>Last Activity</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                        <tbody>
                            <?php foreach ($sessions as $s): ?>
                                <?php $isCurrent = $s['session_id'] === session_id(); ?>
                                <tr>
                                    <td class="small font-monospace"><?php echo e($s['ip_address']); ?><?php echo $isCurrent ? ' <span class="badge bg-success font-sans-serif">Current</span>' : ''; ?></td>
                                    <td class="small text-nowrap"><?php echo e(date('d M H:i', strtotime($s['last_activity']))); ?></td>
                                    <td class="small"><?php echo $s['revoked_at'] ? '<span class="badge bg-danger">Revoked</span>' : (strtotime($s['expires_at']) <= time() ? '<span class="badge bg-secondary">Expired</span>' : '<span class="badge bg-success">Active</span>'); ?></td>
                                    <td class="text-end">
                                        <?php if (!$s['revoked_at'] && !$isCurrent): ?>
                                            <form method="POST" class="d-inline">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="action" value="revoke_session">
                                                <input type="hidden" name="session_row_id" value="<?php echo (int)$s['id']; ?>">
                                                <button class="btn btn-sm btn-outline-danger py-0 px-2" type="submit">Revoke</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.toggle-pass').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var inp = document.getElementById(btn.getAttribute('data-target'));
        if (!inp) return;
        inp.type = inp.type === 'password' ? 'text' : 'password';
    });
});
</script>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
