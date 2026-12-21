<?php
require_once __DIR__ . '/../Backend/database.php';
require_once __DIR__ . '/../Backend/email_verification.php';

function resolveSafeRedirectTarget($value)
{
    $candidate = trim((string) ($value ?? ''));
    if ($candidate === '') {
        return 'index.php';
    }

    $candidate = str_replace('\\', '/', $candidate);
    if ($candidate === '' || strpos($candidate, '://') !== false || strpos($candidate, '/') === 0 || strpos($candidate, '..') !== false) {
        return 'index.php';
    }

    return $candidate;
}

if (isLoggedIn()) {
    $redirectPath = resolveSafeRedirectTarget($_GET['redirect'] ?? '');
    redirect($redirectPath);
}

$errors = [];
$email = '';
$isLocalAdminUsername = false;
$redirectPath = resolveSafeRedirectTarget($_GET['redirect'] ?? '');
$loginMessage = trim((string) ($_GET['message'] ?? ''));
if ($loginMessage !== '') {
    $errors[] = $loginMessage;
}

// show flash message (if any)
if (!empty($_SESSION['flash_message'])) {
    $errors[] = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'login') {
        $redirectPath = resolveSafeRedirectTarget($_POST['redirect'] ?? $_GET['redirect'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $emailErrorMsg = '';
        $isLocalAdminUsername = preg_match('/^admin(?:-[a-f0-9]{16})?$/i', $email) === 1;
        if ($isLocalAdminUsername) {
            $email = strtolower($email) . '@local.invalid';
        } elseif (!validateEmailProfessional($email, $emailErrorMsg)) {
            $errors[] = $emailErrorMsg;
        }
        if ($password === '') {
            $errors[] = 'Password is required.';
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare('SELECT id, name, email, password, is_verified, role FROM users WHERE email = ?');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                if (empty($user['is_verified']) && strtolower((string) ($user['role'] ?? 'user')) !== 'admin') {
                    $errors[] = 'Please verify your email address using the link we sent before logging in.';
                } else {
                $role = strtolower((string) ($user['role'] ?? 'user')) === 'admin' ? 'admin' : 'user';

                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'role' => $role,
                ];
                redirect($role === 'admin' ? '../Backend/admin.php' : $redirectPath);
                }
            } else {
                // Log failed login attempt for debugging
                $logDir = __DIR__ . '/../Backend';
                $logFile = $logDir . '/login_attempts.log';
                $clientIp = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
                $reason = '';
                if (!$user) {
                    $reason = 'no_user';
                } elseif (!$user || !password_verify($password, $user['password'])) {
                    $reason = 'password_mismatch';
                } else {
                    $reason = 'validation_failed';
                }
                $entry = sprintf("%s\t%s\t%s\t%s\n", date('Y-m-d H:i:s'), $clientIp, $email, $reason);
                @file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);

                $errors[] = 'Invalid email or password.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Nepal tours and Travel</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">
    <nav class="navbar">
        <div class="nav-container">
            <a href="index.php" class="logo">
                <img src="../img/logo.png?v=2" alt="Logo" class="logo-icon">
            </a>
            <ul class="nav-menu">
                <li><a href="index.php#places" class="nav-link">Places</a></li>
            </ul>
        </div>
    </nav>

    <div class="auth-layout">
        <div class="auth-image-panel">
            <img src="../img/2.jpeg" alt="Nepal Tour and Travel">
            <div class="auth-image-copy">
                <div class="auth-image-brand">Nepal Tours</div>
                <p>Travel is the only purchase that enriches you in ways beyond material wealth.</p>
            </div>
        </div>

        <div class="auth-card auth-card-right">
            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="auth-form-panel" id="login-form">
                <div class="auth-head">
                    <h1>Welcome</h1>
                    <p>Login with your email or admin username</p>
                </div>

                <form action="login.php" method="POST" class="auth-form">
                    <input type="hidden" name="action" value="login">
                    <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirectPath) ?>">
                    <div class="input-group">
                        <label>Email or admin username</label>
                        <div class="input-wrapper">
                            <i class="fa-solid fa-envelope"></i>
                            <input type="text" name="email" value="<?= htmlspecialchars($isLocalAdminUsername ? (string) ($_POST['email'] ?? '') : $email) ?>" placeholder="your@email.com or admin-..." autocomplete="username" required>
                        </div>
                    </div>

                    <div class="input-group">
                        <label>Password</label>
                        <div class="input-wrapper">
                            <i class="fa-solid fa-lock"></i>
                            <input type="password" name="password" placeholder="•••••••••••••" required>
                        </div>
                    </div>

                   

                    <button type="submit" class="auth-submit">LOGIN</button>
                </form>

                <p class="auth-footer">Don't have an account? <a href="#" class="auth-toggle-link" onclick="toggleForm('signup'); return false;">Register Now</a></p>
            </div>

            <div class="auth-form-panel" id="signup-form" hidden>
                <div class="auth-head">
                    <h1>Register</h1>
                    <p>Create a new account</p>
                </div>

                <form action="signup.php" method="POST" class="auth-form">
                    <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirectPath, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="input-group">
                        <label>Full Name</label>
                        <div class="input-wrapper">
                            <i class="fa-solid fa-user"></i>
                            <input type="text" name="name" placeholder="Your name" required>
                        </div>
                    </div>

                    <div class="input-group">
                        <label>Email Id</label>
                        <div class="input-wrapper">
                            <i class="fa-solid fa-envelope"></i>
                            <input type="email" name="email" placeholder="your@email.com" required>
                        </div>
                    </div>

                    <div class="input-group">
                        <label>Password</label>
                        <div class="input-wrapper">
                            <i class="fa-solid fa-lock"></i>
                            <input type="password" name="password" placeholder="•••••••••••••" required>
                        </div>
                    </div>

                    <div class="input-group">
                        <label>Confirm Password</label>
                        <div class="input-wrapper">
                            <i class="fa-solid fa-lock"></i>
                            <input type="password" name="confirm_password" placeholder="•••••••••••••" required>
                        </div>
                    </div>

                    <button type="submit" class="auth-submit">REGISTER</button>
                </form>

                <?php
                $googleOAuthConfigured = getenv('GOOGLE_CLIENT_ID') && getenv('GOOGLE_CLIENT_SECRET')
                    && stripos((string) getenv('GOOGLE_CLIENT_ID'), 'your-google-client') === false
                    && stripos((string) getenv('GOOGLE_CLIENT_SECRET'), 'your-google-client') === false;
                if ($googleOAuthConfigured):
                ?>
                    <div class="auth-divider"><span>or</span></div>
                    <a class="google-btn" href="../Backend/google_login.php?mode=signup&amp;redirect=<?= rawurlencode($redirectPath) ?>">
                        <i class="fa-brands fa-google" aria-hidden="true"></i> Sign up with Google
                    </a>
                <?php endif; ?>
                <p class="auth-footer">Already have an account? <a href="#" class="auth-toggle-link" onclick="toggleForm('login'); return false;">Login Now</a></p>
            </div>
        </div>
    </div>

    <script>
        function toggleForm(type) {
            const loginForm = document.getElementById('login-form');
            const signupForm = document.getElementById('signup-form');

            if (type === 'signup') {
                loginForm.hidden = true;
                signupForm.hidden = false;
            } else {
                loginForm.hidden = false;
                signupForm.hidden = true;
            }
        }
    </script>
</body>
</html>
