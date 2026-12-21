<?php
require_once __DIR__ . '/../Backend/database.php';

$user = getCurrentUser();
$setupUserId = (int) ($_SESSION['google_password_setup_required'] ?? 0);
if (!$user || $setupUserId < 1 || (int) ($user['id'] ?? 0) !== $setupUserId) {
    redirect('index.php');
}

if (empty($_SESSION['google_password_setup_csrf'])) {
    $_SESSION['google_password_setup_csrf'] = bin2hex(random_bytes(32));
}

$errors = [];
$saved = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = (string) ($_POST['csrf'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if (!hash_equals($_SESSION['google_password_setup_csrf'], $csrf)) {
        $errors[] = 'This request expired. Reload the page and try again.';
    } elseif (strlen($password) < 8 ||
        !preg_match('/[A-Z]/', $password) ||
        !preg_match('/[a-z]/', $password) ||
        !preg_match('/[0-9]/', $password) ||
        !preg_match('/[^a-zA-Z0-9]/', $password)) {
        $errors[] = 'Use at least 8 characters, including uppercase, lowercase, a number, and a symbol.';
    } elseif (!hash_equals($password, $confirmPassword)) {
        $errors[] = 'The passwords do not match.';
    } else {
        try {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $statement = $pdo->prepare(
                'UPDATE users SET password = ?, is_verified = 1, verification_token = NULL WHERE id = ? AND google_id IS NOT NULL'
            );
            $statement->execute([$passwordHash, $setupUserId]);
            if ($statement->rowCount() !== 1) {
                throw new RuntimeException('The Google account password could not be updated.');
            }

            unset($_SESSION['google_password_setup_required'], $_SESSION['google_password_setup_csrf']);
            $saved = true;
        } catch (Throwable $exception) {
            error_log('Unable to set password for Google-registered account: ' . $exception->getMessage());
            $errors[] = 'Your password could not be saved. Please try again.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Set Your Password | Nepal Tour and Travel</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">
    <main class="auth-card auth-card-right" style="max-width: 520px; margin: 8vh auto; padding: 32px;">
        <?php if ($saved): ?>
            <h1>Password saved</h1>
            <p>Your account is ready. You are signed in now and can use your email and this password the next time you log in.</p>
            <a class="auth-submit" href="<?= htmlspecialchars((string) ($_SESSION['google_signup_redirect'] ?? 'index.php'), ENT_QUOTES, 'UTF-8') ?>">Continue</a>
            <?php unset($_SESSION['google_signup_redirect']); ?>
        <?php else: ?>
            <h1>Finish registration</h1>
            <p>Set a password for <?= htmlspecialchars((string) ($user['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?> so you can log in with your email next time.</p>
            <?php if ($errors): ?>
                <div class="alert alert-error"><ul><?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>
            <form method="post" class="auth-form">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['google_password_setup_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                <div class="input-group">
                    <label for="password">Password</label>
                    <input id="password" type="password" name="password" autocomplete="new-password" required>
                </div>
                <div class="input-group">
                    <label for="confirm-password">Confirm password</label>
                    <input id="confirm-password" type="password" name="confirm_password" autocomplete="new-password" required>
                </div>
                <button class="auth-submit" type="submit">Save password</button>
            </form>
        <?php endif; ?>
    </main>
</body>
</html>
