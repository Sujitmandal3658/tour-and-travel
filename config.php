<?php
/**
 * Google OAuth 2.0 Configuration
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    session_name('nepal_tour_session');
    session_start();
}

// Reuse existing database connection
require_once __DIR__ . '/database.php';

// Google Client Configuration Constants
// Set these values in your environment or in your local web server config.
// Example on Windows PowerShell:
// $env:GOOGLE_CLIENT_ID="your-client-id.apps.googleusercontent.com"
// $env:GOOGLE_CLIENT_SECRET="your-client-secret"
// $env:GOOGLE_REDIRECT_URI="http://localhost/Backend/callback.php"

function buildGoogleRedirectUri(): string
{
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? $_SERVER['PHP_SELF'] ?? '/Backend/google_login.php');
    $scriptDir = rtrim(dirname($scriptPath), '/');

    if (preg_match('#/Backend$#', $scriptDir) === 1) {
        return $protocol . '://' . $host . $scriptDir . '/callback.php';
    }

    return $protocol . '://' . $host . $scriptDir . '/callback.php';
}

$clientId = getenv('GOOGLE_CLIENT_ID') ?: 'your-google-client-id.apps.googleusercontent.com';
$clientSecret = getenv('GOOGLE_CLIENT_SECRET') ?: 'your-google-client-secret';

define('GOOGLE_CLIENT_ID', $clientId);
define('GOOGLE_CLIENT_SECRET', $clientSecret);
define('GOOGLE_REDIRECT_URI', getenv('GOOGLE_REDIRECT_URI') ?: buildGoogleRedirectUri());

function googleOAuthRequest(string $url, array $fields, ?string $accessToken = null): array
{
    $curl = curl_init($url);
    if ($curl === false) {
        throw new RuntimeException('Unable to initialize the Google sign-in request.');
    }

    $headers = ['Accept: application/json'];
    if ($accessToken !== null) {
        $headers[] = 'Authorization: Bearer ' . $accessToken;
    }

    curl_setopt_array($curl, [
        CURLOPT_POST => $accessToken === null,
        CURLOPT_POSTFIELDS => $accessToken === null ? http_build_query($fields) : null,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);

    $responseBody = curl_exec($curl);
    $statusCode = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $curlError = curl_error($curl);
    curl_close($curl);

    if ($responseBody === false) {
        throw new RuntimeException('Google sign-in request failed: ' . $curlError);
    }
    if ($statusCode < 200 || $statusCode >= 300) {
        throw new RuntimeException('Google sign-in service returned HTTP ' . $statusCode . '.');
    }

    $decoded = json_decode($responseBody, true);
    if (!is_array($decoded)) {
        throw new RuntimeException('Google sign-in returned an invalid response.');
    }

    return $decoded;
}
