<?php
require_once __DIR__ . '/../Backend/database.php';
require_once __DIR__ . '/../Backend/email_verification.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$allowedRedirectPages = ['index.php', 'packages.php', 'trekking.php', 'photography.php', 'yoga.php', 'about.php', 'travel_plan.php'];
$requestedRedirect = str_replace('\\', '/', trim((string) ($_GET['redirect'] ?? $_POST['redirect'] ?? '')));
$redirectPath = 'index.php';
if ($requestedRedirect !== '' && strpos($requestedRedirect, '://') === false && strpos($requestedRedirect, '..') === false && $requestedRedirect[0] !== '/') {
    $parsedRedirect = parse_url($requestedRedirect);
    $redirectPage = is_array($parsedRedirect) ? ($parsedRedirect['path'] ?? '') : '';
    if (in_array($redirectPage, $allowedRedirectPages, true)) {
        $redirectPath = $requestedRedirect;
    }
}

$errors = [];
$success = '';
$name = '';
$email = '';
$googleOAuthConfigured = getenv('GOOGLE_CLIENT_ID') && getenv('GOOGLE_CLIENT_SECRET')
    && stripos((string) getenv('GOOGLE_CLIENT_ID'), 'your-google-client') === false
    && stripos((string) getenv('GOOGLE_CLIENT_SECRET'), 'your-google-client') === false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($name === '') {
        $errors[] = 'Name is required.';
    }
    $emailErrorMsg = '';
    if (!validateEmailProfessional($email, $emailErrorMsg)) {
        $errors[] = $emailErrorMsg;
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Password must contain at least one uppercase letter.';
    }
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = 'Password must contain at least one lowercase letter.';
    }
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must contain at least one number.';
    }
    if (!preg_match('/[^a-zA-Z0-9]/', $password)) {
        $errors[] = 'Password must contain at least one special character.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT id, is_verified FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $existingUser = $stmt->fetch();

        if ($existingUser && !empty($existingUser['is_verified'])) {
            $errors[] = 'Email is already registered. Please log in instead.';
        } else {
            if ($existingUser) {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('UPDATE users SET name = ?, password = ?, is_verified = 1, verification_token = NULL WHERE id = ? AND is_verified = 0');
                $stmt->execute([$name, $passwordHash, $existingUser['id']]);
                $userId = (int) $existingUser['id'];
            } else {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('INSERT INTO users (name, email, password, is_verified, verification_token, created_at) VALUES (?, ?, ?, 1, NULL, NOW())');
                $stmt->execute([$name, $email, $passwordHash]);
                $userId = (int) $pdo->lastInsertId();
            }

            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => $userId,
                'name' => $name,
                'email' => $email,
                'role' => 'user',
            ];
            redirect($redirectPath);
        }
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up | Nepal Tour and Travel</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">
    <div class="auth-layout">
        <div class="auth-image-panel">
            <img src="../img/2.jpeg" alt="Travelista Tours">
            <div class="auth-image-copy">
                <div class="auth-image-brand">Nepal Tour and Travel</div>
                <p>Travel is the only purchase that enriches you in ways beyond material wealth.</p>
            </div>
        </div>

        <div class="auth-card auth-card-right">
            <div class="auth-head">
                <h1>Register</h1>
                <p>Create your account</p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <form action="signup.php" method="post" class="auth-form">
                <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirectPath, ENT_QUOTES, 'UTF-8') ?>">
                <div class="input-group">
                    <label>Name</label>
                    <div class="input-wrapper">
                        <i class="fa-solid fa-user"></i>
                        <input type="text" name="name" value="<?= htmlspecialchars($name) ?>" required>
                    </div>
                </div>
                <div class="input-group">
                    <label>Email Id</label>
                    <div class="input-wrapper">
                        <i class="fa-solid fa-envelope"></i>
                        <input type="email" name="email" value="<?= htmlspecialchars($email) ?>" required>
                    </div>
                </div>
                <div class="input-group">
                    <label>Password</label>
                    <div class="input-wrapper">
                        <i class="fa-solid fa-lock"></i>
                        <input type="password" name="password" required>
                    </div>
                </div>
                <div class="input-group">
                    <label>Confirm Password</label>
                    <div class="input-wrapper">
                        <i class="fa-solid fa-lock"></i>
                        <input type="password" name="confirm_password" required>
                    </div>
                </div>
                <button type="submit" class="auth-submit">SIGN UP</button>
            </form>

            <?php if ($googleOAuthConfigured): ?>
                <div class="auth-divider"><span>or</span></div>
                <a class="google-btn" href="../Backend/google_login.php?mode=signup">
                    <i class="fa-brands fa-google" aria-hidden="true"></i> Sign up with Google
                </a>
            <?php endif; ?>

            <p class="auth-footer">Already have an account? <a href="login.php">Login Now</a></p>
        </div>
    </div>
</body>
</html>
