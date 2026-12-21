<?php
/**
 * Callback handler for Google OAuth redirect
 */

require_once __DIR__ . '/config.php';

$allowedRedirects = ['index.php', 'packages.php', 'profile.php', 'about.php', 'travel_plan.php'];
if (isset($_GET['error'])) {
    unset($_SESSION['google_oauth_state'], $_SESSION['google_oauth_redirect'], $_SESSION['google_oauth_mode']);
    $_SESSION['flash_message'] = 'Google sign-in was cancelled or denied.';
    redirect('../frontend/signup.php');
}

$state = (string) ($_GET['state'] ?? '');
$expectedState = (string) ($_SESSION['google_oauth_state'] ?? '');
if ($state === '' || $expectedState === '' || !hash_equals($expectedState, $state)) {
    unset($_SESSION['google_oauth_state'], $_SESSION['google_oauth_redirect'], $_SESSION['google_oauth_mode']);
    $_SESSION['flash_message'] = 'Google sign-in could not be verified. Please try again.';
    redirect('../frontend/signup.php');
}

$redirectTarget = (string) ($_SESSION['google_oauth_redirect'] ?? '');
 $mode = (string) ($_SESSION['google_oauth_mode'] ?? '');
unset($_SESSION['google_oauth_state'], $_SESSION['google_oauth_redirect'], $_SESSION['google_oauth_mode']);
if (!in_array($redirectTarget, $allowedRedirects, true)) {
    $redirectTarget = 'index.php';
}
if ($mode !== 'signup') {
    $_SESSION['flash_message'] = 'Google sign-in is available during registration only.';
    redirect('../frontend/signup.php');
}

try {
    $authorizationCode = trim((string) ($_GET['code'] ?? ''));
    if ($authorizationCode === '') {
        throw new RuntimeException('Google did not return an authorization code.');
    }

    $token = googleOAuthRequest('https://oauth2.googleapis.com/token', [
        'code' => $authorizationCode,
        'client_id' => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri' => GOOGLE_REDIRECT_URI,
        'grant_type' => 'authorization_code',
    ]);
    $accessToken = (string) ($token['access_token'] ?? '');
    if ($accessToken === '') {
        throw new RuntimeException('Google did not return an access token.');
    }

    $googleUser = googleOAuthRequest('https://openidconnect.googleapis.com/v1/userinfo', [], $accessToken);
    $googleId = trim((string) ($googleUser['sub'] ?? ''));
    $email = strtolower(trim((string) ($googleUser['email'] ?? '')));
    $name = trim((string) ($googleUser['name'] ?? ''));
    $picture = trim((string) ($googleUser['picture'] ?? ''));
    if ($googleId === '' || $name === '' || $email === '' || empty($googleUser['email_verified'])) {
        throw new RuntimeException('Google did not provide a verified email and profile.');
    }

    $stmt = $pdo->prepare('SELECT id, name, email, role FROM users WHERE google_id = ? OR email = ? LIMIT 1');
    $stmt->execute([$googleId, $email]);
    $user = $stmt->fetch();

    if ($user) {
        $userId = (int) $user['id'];
        $userRole = (string) $user['role'];
        $userName = (string) $user['name'];
        $updateStmt = $pdo->prepare('UPDATE users SET google_id = ?, profile_pic = ?, is_verified = 1, verification_token = NULL WHERE id = ?');
        $updateStmt->execute([$googleId, $picture, $userId]);
    } else {
        $randomPasswordHash = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
        $insertStmt = $pdo->prepare('INSERT INTO users (name, email, google_id, password, profile_pic, role, is_verified, created_at) VALUES (?, ?, ?, ?, ?, ?, 1, NOW())');
        $insertStmt->execute([$name, $email, $googleId, $randomPasswordHash, $picture, 'user']);
        $userId = (int) $pdo->lastInsertId();
        $userRole = 'user';
        $userName = $name;
    }

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => $userId,
        'name' => $userName,
        'email' => $email,
        'role' => $userRole,
        'profile_pic' => $picture,
    ];
    $_SESSION['google_password_setup_required'] = $userId;
    $_SESSION['google_signup_redirect'] = $redirectTarget;
    redirect('../frontend/set_password.php');
} catch (Throwable $exception) {
    error_log('Google sign-in failed: ' . $exception->getMessage());
    $_SESSION['flash_message'] = 'Google registration failed. Please try again.';
    redirect('../frontend/signup.php');
}
