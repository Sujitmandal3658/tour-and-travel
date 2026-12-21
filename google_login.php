<?php
/**
 * Redirects user to Google OAuth 2.0 Authorization Server
 */

require_once __DIR__ . '/config.php';

$mode = (string) ($_GET['mode'] ?? '');
if ($mode !== 'signup') {
    http_response_code(400);
    exit('Google sign-in is available for registration only.');
}

$redirectTarget = trim($_GET['redirect'] ?? '');
$allowedRedirects = ['index.php', 'packages.php', 'profile.php', 'about.php', 'travel_plan.php'];
if ($redirectTarget !== '' && !in_array($redirectTarget, $allowedRedirects, true)) {
    $redirectTarget = '';
}

if (GOOGLE_CLIENT_ID === 'your-google-client-id.apps.googleusercontent.com' || GOOGLE_CLIENT_SECRET === 'your-google-client-secret') {
    $_SESSION['flash_message'] = 'Google OAuth is not configured yet. Please set real GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET values in your environment.';
    header('Location: ../frontend/signup.php');
    exit;
}

$_SESSION['google_oauth_state'] = bin2hex(random_bytes(32));
$_SESSION['google_oauth_redirect'] = $redirectTarget;
$_SESSION['google_oauth_mode'] = $mode;

$authUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
    'client_id' => GOOGLE_CLIENT_ID,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'response_type' => 'code',
    'scope' => 'openid email profile',
    'state' => $_SESSION['google_oauth_state'],
    'prompt' => 'select_account',
]);
header('Location: ' . $authUrl);
exit;
