<?php
/**
 * Google Calendar OAuth Callback
 * Handles the OAuth callback and stores the access token
 */
session_start();
require_once "admin_auth.php";
requireAdminAccess(["admin"]);

// Google Calendar API Configuration
define('GOOGLE_CLIENT_ID', '922156120830-otgd2hnq4gqa7563tf4v51ojsh9b096v.apps.googleusercontent.com');
define('GOOGLE_CLIENT_SECRET', getenv('GOOGLE_CLIENT_SECRET') ?: '');
define('GOOGLE_REDIRECT_URI', (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/calendar_sync_callback.php');

$code = $_GET['code'] ?? null;
$error = $_GET['error'] ?? null;

if ($error) {
    $_SESSION['calendar_sync_error'] = 'Authentication failed: ' . $error;
    header('Location: calendar_sync.php');
    exit;
}

if (!$code) {
    $_SESSION['calendar_sync_error'] = 'No authorization code received';
    header('Location: calendar_sync.php');
    exit;
}

// Exchange authorization code for access token
$token_url = 'https://oauth2.googleapis.com/token';
$token_data = [
    'code' => $code,
    'client_id' => GOOGLE_CLIENT_ID,
    'client_secret' => GOOGLE_CLIENT_SECRET,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'grant_type' => 'authorization_code'
];

$ch = curl_init($token_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($token_data));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code === 200) {
    $token_data = json_decode($response, true);
    
    if (isset($token_data['access_token'])) {
        // Store tokens in session
        $_SESSION['google_calendar_token'] = $token_data['access_token'];
        if (isset($token_data['refresh_token'])) {
            $_SESSION['google_refresh_token'] = $token_data['refresh_token'];
        }
        
        $_SESSION['calendar_sync_success'] = 'Successfully connected to Google Calendar!';
        header('Location: calendar_sync.php');
        exit;
    }
}

// Error handling
$_SESSION['calendar_sync_error'] = 'Failed to obtain access token';
header('Location: calendar_sync.php');
exit;
?>

