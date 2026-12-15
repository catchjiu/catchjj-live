<?php
/**
 * Google Calendar Token Refresh
 * Refreshes an expired access token using the refresh token
 */

// Google Calendar API Configuration
define('GOOGLE_CLIENT_ID', '922156120830-otgd2hnq4gqa7563tf4v51ojsh9b096v.apps.googleusercontent.com');
define('GOOGLE_CLIENT_SECRET', getenv('GOOGLE_CLIENT_SECRET') ?: '');

/**
 * Refresh Google Calendar access token
 * Returns new access token or false on failure
 */
function refreshGoogleCalendarToken($refresh_token) {
    if (empty($refresh_token)) {
        return false;
    }
    
    $token_url = 'https://oauth2.googleapis.com/token';
    $token_data = [
        'client_id' => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'refresh_token' => $refresh_token,
        'grant_type' => 'refresh_token'
    ];
    
    $ch = curl_init($token_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($token_data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($http_code === 200) {
        $token_data = json_decode($response, true);
        if (isset($token_data['access_token'])) {
            return $token_data['access_token'];
        }
    }
    
    return false;
}

/**
 * Get valid access token, refreshing if necessary
 * Updates session with new token if refreshed
 */
function getValidAccessToken() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $access_token = $_SESSION['google_calendar_token'] ?? null;
    $refresh_token = $_SESSION['google_refresh_token'] ?? null;
    
    // If we don't have a refresh token, we can't refresh - return existing token
    // (user will need to reconnect if it's expired)
    if (!$refresh_token) {
        return $access_token;
    }
    
    // Try to refresh the token (this will work even if current token is still valid)
    // Google allows refreshing at any time
    $new_token = refreshGoogleCalendarToken($refresh_token);
    if ($new_token) {
        $_SESSION['google_calendar_token'] = $new_token;
        return $new_token;
    }
    
    // If refresh failed, return the existing token (it might still be valid)
    // The API call will fail with a clear error if it's not
    return $access_token;
}

