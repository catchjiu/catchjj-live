<?php
// Include the standardized session management
require_once "session_manager.php";

// Include the database configuration file
require_once "db_config.php";
require_once "includes/user_account_helpers.php";
require_once "includes/trial_auth.php";

if (!function_exists('getSafeInternalReturnUrl')) {
    function getSafeInternalReturnUrl($url) {
        if (!is_string($url) || $url === '') {
            return null;
        }
        $url = trim($url);
        if (strlen($url) > 200) {
            return null;
        }
        if (preg_match('/^(https?:)?\/\//i', $url)) {
            return null;
        }
        if (strpos($url, '..') !== false || strpos($url, "\n") !== false || strpos($url, "\r") !== false) {
            return null;
        }
        if (!preg_match('/^[a-zA-Z0-9_\-\/]+\.(php|html)(\?[a-zA-Z0-9_\-\.=&%]*)?$/', $url)) {
            return null;
        }
        return $url;
    }
}

$otoHelpers = __DIR__ . '/1to1/includes/helpers.php';
if (is_readable($otoHelpers)) {
    require_once $otoHelpers;
}

// Define variables and initialize with empty values
$email = $password = "";
$email_err = $password_err = $login_err = "";

// Processing form data when form is submitted
if($_SERVER["REQUEST_METHOD"] == "POST"){

    // Check if email is empty
    if(empty(trim($_POST["email"]))){
        $email_err = "Please enter email.";
    } else{
        $email = trim($_POST["email"]);
    }
    
    // Check if password is empty
    if(empty(trim($_POST["password"]))){
        $password_err = "Please enter your password.";
    } else{
        $password = trim($_POST["password"]);
    }
    
    // Validate credentials
    if(empty($email_err) && empty($password_err)){
        $user = authenticateUserByIdentifier($link, $email, $password);

        if ($user) {
            $session_data = createStandardizedSession(
                (int) $user['id'],
                $user['first_name'],
                $user['last_name'],
                $user['email'],
                $user['role'],
                false
            );

            if (!empty($user['member_type'])) {
                $_SESSION['member_type'] = $user['member_type'];
            }

            $redirectPost = $_POST['redirect'] ?? null;
            $role_redirect = (function_exists('oto_login_redirect_for_role') && is_string($redirectPost))
                ? oto_login_redirect_for_role($redirectPost, (string) $user['role'])
                : null;
            if ($role_redirect && in_array($user['role'], ['admin', 'coach'], true)) {
                $_SESSION['admin_loggedin'] = true;
            }
            $returnPost = $_POST['return_url'] ?? '';
            $safe_return = is_string($returnPost) ? getSafeInternalReturnUrl($returnPost) : null;
            if ($safe_return && strpos($safe_return, 'trial-') === 0 && ($user['role'] ?? '') !== 'trial') {
                $safe_return = null;
            }
            $redirect_url = $role_redirect ?: ($safe_return ?: getRedirectUrl($user['role'], false));
            header("location: " . $redirect_url);
            exit;
        }

        $trial = trial_authenticate($link, $email, $password);
        if ($trial) {
            trial_create_session($trial);
            $returnPost = $_POST['return_url'] ?? '';
            $safe_return = is_string($returnPost) ? getSafeInternalReturnUrl($returnPost) : null;
            if ($safe_return && strpos($safe_return, 'trial-') !== 0) {
                $safe_return = null;
            }
            header('location: ' . ($safe_return ?: getRedirectUrl('trial', false)));
            exit;
        }

        $login_err = "Invalid email or password.";
    }
    
    // Close connection
    mysqli_close($link);

    // If there was a login error, redirect back to login page with an error message
    if(!empty($login_err)) {
        $err_q = '?error=' . urlencode($login_err);
        $redirectPost = $_POST['redirect'] ?? null;
        $safe_redirect = (function_exists('oto_safe_redirect_path') && is_string($redirectPost))
            ? oto_safe_redirect_path($redirectPost)
            : null;
        if ($safe_redirect) {
            $err_q .= '&redirect=' . urlencode($safe_redirect);
        }
        $returnPost = $_POST['return_url'] ?? '';
        $safe_return = is_string($returnPost) ? getSafeInternalReturnUrl($returnPost) : null;
        if ($safe_return) {
            $err_q .= '&return=' . urlencode($safe_return);
        }
        header("Location: " . app_path('/login.php') . $err_q);
        exit;
    }
}
?>
