<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';

if (current_admin()) {
    header('Location: index.php');
    exit;
}

$error = null;
$info = isset($_GET['reset']) ? 'Password updated. You can now sign in.' : (isset($_GET['timeout']) ? 'Please sign in to continue.' : null);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Security token expired. Please reload and try again.';
    } else {
        $email = clean_str($_POST['email'] ?? '', 150);
        $password = (string)($_POST['password'] ?? '');
        $res = attempt_admin_login($email, $password);
        if ($res['ok']) {
            if (!empty($res['requires_2fa'])) {
                header('Location: verify-2fa.php');
                exit;
            }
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
    <title>Admin Login | Bhavika Welfare Foundation</title>
    <link rel="icon" type="image/jpeg" href="../images/logo.jpg">
    <link rel="apple-touch-icon" href="../images/logo.jpg">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body.login-bg {
            background: radial-gradient(circle at 15% 20%, rgba(34, 197, 94, 0.18), transparent 40%),
                        radial-gradient(circle at 85% 80%, rgba(22, 163, 74, 0.20), transparent 45%),
                        linear-gradient(135deg, #061A10 0%, #0D331E 50%, #14532D 100%);
            min-height: 100vh;
            font-family: system-ui, -apple-system, 'Segoe UI', sans-serif;
        }
        .login-shell {
            max-width: 900px;
            width: 100%;
            border-radius: 1.35rem;
            overflow: hidden;
            box-shadow: 0 28px 60px rgba(0, 0, 0, 0.42);
            border: 1px solid rgba(255, 255, 255, 0.12);
        }
        .login-brand-pane {
            background: linear-gradient(160deg, #071E12 0%, #0F3B22 60%, #14532D 100%);
            color: #fff;
            position: relative;
        }
        .login-brand-pane::after {
            content: '';
            position: absolute;
            right: -60px;
            bottom: -60px;
            width: 210px;
            height: 210px;
            border-radius: 50%;
            background: rgba(34, 197, 94, 0.12);
            pointer-events: none;
        }
        .login-feature-item {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.83rem;
            color: rgba(255, 255, 255, 0.86);
            margin-bottom: 0.65rem;
        }
        .login-feature-icon {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            background: rgba(34, 197, 94, 0.18);
            color: #4ADE80;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.78rem;
            flex-shrink: 0;
        }
        .login-form-pane {
            background: #ffffff;
        }
        .login-input-group .input-group-text {
            background: #f8fafc;
            border-color: #cbd5e1;
            color: #64748b;
        }
        .login-input-group .form-control {
            border-color: #cbd5e1;
            padding: 0.58rem 0.8rem;
            font-size: 0.9rem;
        }
        .login-input-group .form-control:focus {
            border-color: #16a34a;
            box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.16);
        }
        .btn-login-submit {
            background: linear-gradient(135deg, #14532D 0%, #16A34A 100%);
            border: none;
            color: #fff;
            padding: 0.65rem 1.25rem;
            font-weight: 700;
            letter-spacing: 0.2px;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .btn-login-submit:hover {
            color: #fff;
            transform: translateY(-1px);
            box-shadow: 0 10px 22px rgba(20, 83, 45, 0.28);
        }
    </style>
</head>
<body class="login-bg d-flex align-items-center justify-content-center p-3 p-sm-4">
    <div class="login-shell bg-white">
        <div class="row g-0">
            <!-- Left Brand & Security Pane -->
            <div class="col-lg-5 login-brand-pane p-4 p-md-5 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <img src="../images/logo.jpg" alt="Bhavika Welfare Foundation" style="height: 54px; width: 54px; object-fit: cover; border-radius: 12px; background: #fff; padding: 3px;">
                        <div class="lh-sm">
                            <div class="fw-bold" style="font-size: 1.05rem;">Bhavika Welfare</div>
                            <div class="text-white-50" style="font-size: 0.72rem; letter-spacing: 0.04em;">SECTION 8 FOUNDATION</div>
                        </div>
                    </div>
                    <span class="badge rounded-pill px-3 py-1 mb-3" style="background: rgba(34,197,94,0.18); color: #86EFAC; font-size: 0.72rem; letter-spacing: 0.05em;">
                        HEALING LIVES, BUILDING HOPE
                    </span>
                    <h2 class="h5 fw-bold text-white mb-2">ERP &amp; Operations Portal</h2>
                    <p class="small text-white-50 mb-4">Unified governance, HR credentials, CSR projects, donor receipts &amp; compliance management.</p>

                    <div class="d-none d-lg-block">
                        <div class="login-feature-item"><span class="login-feature-icon"><i class="fa-solid fa-shield-halved"></i></span><span>Role-based access &amp; 2FA protection</span></div>
                        <div class="login-feature-item"><span class="login-feature-icon"><i class="fa-solid fa-qrcode"></i></span><span>QR-verified letters, IDs &amp; certificates</span></div>
                        <div class="login-feature-item"><span class="login-feature-icon"><i class="fa-solid fa-hand-holding-heart"></i></span><span>CSR projects, donors &amp; 80G receipts</span></div>
                        <div class="login-feature-item mb-0"><span class="login-feature-icon"><i class="fa-solid fa-folder-open"></i></span><span>Encrypted company compliance vault</span></div>
                    </div>
                </div>

                <div class="pt-4 mt-4 border-top border-light border-opacity-10 d-none d-lg-block">
                    <div class="small text-white-50" style="font-size: 0.74rem;">
                        <i class="fa-solid fa-location-dot text-success me-1"></i> Haldwani, Uttarakhand, India
                    </div>
                </div>
            </div>

            <!-- Right Sign-In Form Pane -->
            <div class="col-lg-7 login-form-pane p-4 p-md-5 d-flex flex-column justify-content-center">
                <div class="mb-4">
                    <div class="d-inline-flex align-items-center gap-2 px-2 py-1 rounded-pill bg-success-subtle text-success small fw-semibold mb-2" style="font-size: 0.74rem;">
                        <i class="fa-solid fa-lock"></i> Encrypted Admin Session
                    </div>
                    <h1 class="h4 fw-bold text-dark mb-1">Welcome Back</h1>
                    <p class="small text-muted mb-0">Sign in with your authorized foundation account to continue.</p>
                </div>

                <?php if ($info): ?>
                    <div class="alert alert-info small rounded-3 d-flex align-items-center gap-2 py-2">
                        <i class="fa-solid fa-circle-info"></i>
                        <span><?php echo e($info); ?></span>
                    </div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger small rounded-3 d-flex align-items-center gap-2 py-2">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                        <span><?php echo e($error); ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" action="login.php">
                    <?php echo csrf_field(); ?>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark" for="loginEmail">Email Address</label>
                        <div class="input-group login-input-group">
                            <span class="input-group-text"><i class="fa-regular fa-envelope"></i></span>
                            <input type="email" id="loginEmail" name="email" class="form-control" required autofocus placeholder="name@bhavikafoundation.in">
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label small fw-bold text-dark mb-0" for="loginPassword">Password</label>
                            <a href="forgot-password.php" class="small text-success fw-semibold text-decoration-none">Forgot password?</a>
                        </div>
                        <div class="input-group login-input-group">
                            <span class="input-group-text"><i class="fa-solid fa-key"></i></span>
                            <input type="password" id="loginPassword" name="password" class="form-control" required placeholder="Enter your password">
                            <button type="button" class="btn btn-outline-secondary toggle-password" data-target="loginPassword" aria-label="Show password" aria-pressed="false" title="Show / Hide Password" style="border-color:#cbd5e1;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16" class="icon-eye">
                                    <path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8M1.173 8a13 13 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5s3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5s-3.879-1.168-5.168-2.457A13 13 0 0 1 1.172 8z"/>
                                    <path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5M4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0"/>
                                </svg>
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16" class="icon-eye-slash d-none">
                                    <path d="M13.359 11.238C15.06 9.72 16 8 16 8s-3-5.5-8-5.5a7 7 0 0 0-2.79.588l.77.771A6 6 0 0 1 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755q-.247.248-.517.486z"/>
                                    <path d="M11.297 9.176a3.5 3.5 0 0 0-4.474-4.474l.823.823a2.5 2.5 0 0 1 2.829 2.829zm-2.943 1.299.822.822a3.5 3.5 0 0 1-4.474-4.474l.823.823a2.5 2.5 0 0 0 2.829 2.829"/>
                                    <path d="M3.35 5.47q-.27.24-.518.487A13 13 0 0 0 1.172 8l.195.288c.335.48.83 1.12 1.465 1.755C4.121 11.332 5.881 12.5 8 12.5c.716 0 1.39-.133 2.02-.36l.77.772A7 7 0 0 1 8 13.5C3 13.5 0 8 0 8s.939-1.721 2.641-3.238l.708.709zm10.296 8.884-12-12 .708-.708 12 12z"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-login-submit w-100 rounded-pill mt-2">
                        <i class="fa-solid fa-right-to-bracket me-2"></i>Sign In to Portal
                    </button>
                </form>

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4 pt-3 border-top small">
                    <a href="../index.php" class="text-muted text-decoration-none"><i class="fa-solid fa-arrow-left me-1"></i>Back to Public Website</a>
                    <a href="../verify/" target="_blank" class="text-success fw-semibold text-decoration-none"><i class="fa-solid fa-qrcode me-1"></i>Verify Document</a>
                </div>
            </div>
        </div>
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
