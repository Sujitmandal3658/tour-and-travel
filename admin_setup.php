<?php
require_once __DIR__ . '/database.php';

header('Cache-Control: no-store, private');

$remoteAddress = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($remoteAddress, ['127.0.0.1', '::1'], true)) {
    http_response_code(404);
    exit;
}

if (!isset($_SESSION['admin_setup_csrf'])) {
    $_SESSION['admin_setup_csrf'] = bin2hex(random_bytes(32));
}

$error = '';
$saved = false;
$username = '';
$generatedPassword = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = (string) ($_POST['csrf'] ?? '');

    if (!hash_equals($_SESSION['admin_setup_csrf'], $csrf)) {
        $error = 'This setup request expired. Reload the page and try again.';
    } else {
        $username = strtolower(trim((string) ($_POST['username'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if (preg_match('/^admin(?:-[a-f0-9]{16})?$/', $username) !== 1) {
            $error = 'Use admin or the generated admin username.';
        } elseif (strlen($password) < 14) {
            $error = 'Choose a password with at least 14 characters.';
        } elseif (!hash_equals($password, $confirmPassword)) {
            $error = 'The passwords do not match.';
        } else {
            try {
                $pdo->beginTransaction();
                $account = $pdo->query(
                    "SELECT id FROM users
                     WHERE role = 'admin' OR email = 'admin@nepaltravel.com'
                     ORDER BY CASE WHEN role = 'admin' THEN 0 ELSE 1 END, id
                     LIMIT 1 FOR UPDATE"
                )->fetch();
                $email = $username . '@local.invalid';
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                if ($account) {
                    $statement = $pdo->prepare(
                        "UPDATE users
                         SET name = 'Administrator', email = ?, password = ?, role = 'admin',
                             is_verified = 1, verification_token = NULL
                         WHERE id = ?"
                    );
                    $statement->execute([$email, $passwordHash, $account['id']]);
                } else {
                    $statement = $pdo->prepare(
                        "INSERT INTO users (name, email, password, role, is_verified)
                         VALUES ('Administrator', ?, ?, 'admin', 1)"
                    );
                    $statement->execute([$email, $passwordHash]);
                }

                $pdo->commit();
                unset($_SESSION['user'], $_SESSION['admin_setup_csrf']);
                $saved = true;
                $generatedPassword = $password;
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Unable to update local administrator credentials: ' . $exception->getMessage());
                $error = 'The admin account could not be updated. Check the application error log and try again.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Set Admin Login</title>
    <style>
        body { font: 16px Arial, sans-serif; max-width: 560px; margin: 48px auto; padding: 0 20px; color: #172033; }
        main { border: 1px solid #d8dee9; border-radius: 12px; padding: 28px; }
        label { display: block; margin: 18px 0 6px; font-weight: 700; }
        button { margin-top: 22px; padding: 12px 18px; border: 0; border-radius: 6px; background: #123b86; color: white; font-weight: 700; cursor: pointer; }
        .credential { padding: 12px; background: #f0f4fa; border-radius: 6px; font-family: monospace; overflow-wrap: anywhere; user-select: all; }
        .error { color: #a11616; }
    </style>
</head>
<body>
<main>
    <h1>Set Admin Login</h1>
    <?php if ($saved): ?>
        <p>Your admin credentials have been updated. Copy them now; the password will not be shown again.</p>
        <p>Admin username:</p>
        <p class="credential"><?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?></p>
        <p>Generated password:</p>
        <p class="credential"><?= htmlspecialchars($generatedPassword, ENT_QUOTES, 'UTF-8') ?></p>
        <p>This local username cannot receive email. Store the password securely before leaving this page.</p>
        <p><a href="../frontend/login.php">Go to login</a></p>
    <?php else: ?>
        <p>Set a local admin username and password. The username is not a Gmail address and cannot receive email.</p>
        <?php if ($error !== ''): ?><p class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['admin_setup_csrf'], ENT_QUOTES, 'UTF-8') ?>">
            <label for="username">Admin username</label>
            <input id="username" name="username" value="admin" required>
            <label for="password">Password (at least 14 characters)</label>
            <input id="password" name="password" type="password" minlength="14" autocomplete="new-password" required>
            <label for="confirm-password">Confirm password</label>
            <input id="confirm-password" name="confirm_password" type="password" minlength="14" autocomplete="new-password" required>
            <button type="submit">Save admin credentials</button>
        </form>
    <?php endif; ?>
</main>
</body>
</html>
