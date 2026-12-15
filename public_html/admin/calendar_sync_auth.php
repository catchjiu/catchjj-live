<?php
/**
 * Google Calendar OAuth Authentication
 * Initiates the OAuth flow by redirecting to Google
 */
session_start();
require_once "admin_auth.php";
requireAdminAccess(["admin"]);

// Google Calendar API Configuration
define('GOOGLE_CLIENT_ID', '922156120830-otgd2hnq4gqa7563tf4v51ojsh9b096v.apps.googleusercontent.com');
define('GOOGLE_CLIENT_SECRET', getenv('GOOGLE_CLIENT_SECRET') ?: '');
define('GOOGLE_REDIRECT_URI', (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/calendar_sync_callback.php');
define('GOOGLE_SCOPES', 'https://www.googleapis.com/auth/calendar');

// Redirect to Google OAuth
$auth_url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
    'client_id' => GOOGLE_CLIENT_ID,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'scope' => GOOGLE_SCOPES,
    'response_type' => 'code',
    'access_type' => 'offline',
    'prompt' => 'consent'
]);

header('Location: ' . $auth_url);
exit;
?>

