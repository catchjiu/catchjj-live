<?php
// Enable error display for debugging - REMOVE THESE LINES ONCE DEPLOYED TO PRODUCTION
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

// Define the base directory for includes
define('BASE_DIR', __DIR__);

// Include database configuration
require_once BASE_DIR . "/db_config.php";

$message = '';
$message_type = ''; // 'success' or 'error'
$token_valid = false;
$user_id = null;
$token = $_GET['token'] ?? ''; // Get token from URL

// Retrieve message from session if redirected (for initial load or errors not leading to successful reset)
if (isset($_SESSION['reset_message'])) {
    $message = $_SESSION['reset_message'];
    $message_type = $_SESSION['reset_message_type'];
    unset($_SESSION['reset_message']);
    unset($_SESSION['reset_message_type']);
}

if (empty($token)) {
    $message = "Invalid or missing password reset token.";
    $message_type = 'error';
} else {
    // Validate the token
    $sql_validate_token = "SELECT user_id FROM password_resets WHERE token = ? AND expires > NOW()";
    if ($stmt_validate = mysqli_prepare($link, $sql_validate_token)) {
        mysqli_stmt_bind_param($stmt_validate, "s", $token);
        mysqli_stmt_execute($stmt_validate);
        $result_validate = mysqli_stmt_get_result($stmt_validate);

        if (mysqli_num_rows($result_validate) > 0) {
            $row = mysqli_fetch_assoc($result_validate);
            $user_id = $row['user_id'];
            $token_valid = true;
        } else {
            $message = "Password reset token is invalid or has expired. Please request a new one.";
            $message_type = 'error';
        }
        mysqli_stmt_close($stmt_validate);
    } else {
        $message = "Database error during token validation.";
        $message_type = 'error';
    }
}

// Handle password reset form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && $token_valid) {
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $submitted_token = $_POST['token'] ?? ''; // Get token from hidden input

    // Re-validate token on POST to prevent race conditions
    $sql_revalidate_token = "SELECT user_id FROM password_resets WHERE token = ? AND expires > NOW()";
    if ($stmt_revalidate = mysqli_prepare($link, $sql_revalidate_token)) {
        mysqli_stmt_bind_param($stmt_revalidate, "s", $submitted_token);
        mysqli_stmt_execute($stmt_revalidate);
        $result_revalidate = mysqli_stmt_get_result($stmt_revalidate);

        if (mysqli_num_rows($result_revalidate) === 0) {
            $message = "Password reset token is invalid or has expired. Please request a new one.";
            $message_type = 'error';
            // No need to set $token_valid = false here, as we're redirecting
        }
        mysqli_stmt_close($stmt_revalidate);
    } else {
        $message = "Database error during token re-validation.";
        $message_type = 'error';
    }


    if ($token_valid) { // Proceed only if token is still valid after re-validation
        if (empty($new_password) || empty($confirm_password)) {
            $message = "Please enter and confirm your new password.";
            $message_type = 'error';
        } elseif ($new_password !== $confirm_password) {
            $message = "Passwords do not match.";
            $message_type = 'error';
        } elseif (strlen($new_password) < 6) { // Example: password minimum length
            $message = "Password must be at least 6 characters long.";
            $message_type = 'error';
        } else {
            // Hash the new password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

            // Update user's password
            $sql_update_password = "UPDATE users SET password_hash = ? WHERE id = ?";
            if ($stmt_update = mysqli_prepare($link, $sql_update_password)) {
                mysqli_stmt_bind_param($stmt_update, "si", $hashed_password, $user_id);
                if (mysqli_stmt_execute($stmt_update)) {
                    // Invalidate the token after use
                    $sql_delete_token = "DELETE FROM password_resets WHERE token = ?";
                    if ($stmt_delete = mysqli_prepare($link, $sql_delete_token)) {
                        mysqli_stmt_bind_param($stmt_delete, "s", $submitted_token);
                        mysqli_stmt_execute($stmt_delete);
                        mysqli_stmt_close($stmt_delete);
                    }

                    // Set success message for the login page
                    $_SESSION['login_message'] = [
                        'en' => "Your password has been reset successfully. You can now log in with your new password.",
                        'zh' => "您的密碼已成功重設。您現在可以使用新密碼登入。"
                    ];
                    $_SESSION['login_message_type'] = 'success';

                    // Redirect to login page
                    mysqli_close($link); // Close connection before redirect
                    header("Location: /login.php");
                    exit;
                } else {
                    $message = "Error updating password: " . mysqli_error($link);
                    $message_type = 'error';
                }
                mysqli_stmt_close($stmt_update);
            } else {
                $message = "Database error during password update.";
                $message_type = 'error';
            }
        }
    }
}

// Close connection if not already closed by successful redirect
if (isset($link) && is_object($link) && mysqli_ping($link)) {
    mysqli_close($link);
}

// If there's a message from current execution (not from session redirect for success)
// store it to be displayed on the current page.
if (!empty($message) && $_SERVER["REQUEST_METHOD"] == "POST") {
    $_SESSION['reset_message'] = $message;
    $_SESSION['reset_message_type'] = $message_type;
    header("Location: reset_password.php?token=" . urlencode($token)); // Keep token in URL for state
    exit;
}

?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php require_once __DIR__ . '/google_analytics.php'; ?>
    <title>Reset Password - Catch Jiu Jitsu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" href="/favicon.png" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&family=Noto+Sans+TC:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/cjj-auth.css">
</head>
<body class="cjj-auth cjj-auth-page">

    <header class="cjj-auth-header">
        <a href="index.html" class="cjj-auth-brand">
            <img src="/small%20logo.png" alt="Catch Jiu Jitsu Logo" class="cjj-auth-logo" onerror="this.onerror=null;this.src='/logo.png';">
            <span class="cjj-auth-brand-text">Catch <span class="cjj-gold">Academy</span></span>
        </a>
        <div class="cjj-auth-header-actions">
            <div id="lang-switcher-desktop" class="cjj-lang-toggle">
                <button type="button" id="lang-en-desktop" class="is-active">EN</button>
                <span>|</span>
                <button type="button" id="lang-zh-desktop">中文</button>
            </div>
            <a href="/login.php" class="cjj-auth-home lang" data-lang-en="Login" data-lang-zh="登入">Login</a>
            <button type="button" id="mobile-menu-button" class="cjj-auth-home md:hidden" aria-label="Menu">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7" />
                </svg>
            </button>
        </div>
    </header>
    <div id="mobile-menu" class="hidden border-b border-white/10 px-4 py-2 md:hidden">
        <a href="/login.php" class="cjj-link block py-3 lang nav-link" data-lang-en="Back to Login" data-lang-zh="返回登入">Back to Login</a>
        <div id="lang-switcher-mobile" class="cjj-lang-toggle">
            <button type="button" id="lang-en-mobile" class="is-active">English</button>
            <span>|</span>
            <button type="button" id="lang-zh-mobile">中文</button>
        </div>
    </div>

    <div class="cjj-auth-main">
        <div class="cjj-panel p-6 md:p-10">
            <div class="text-center mb-8">
                <h1 class="cjj-page-title lang" data-lang-en="Reset Your Password" data-lang-zh="重設您的密碼">Reset Your Password</h1>
                <p class="cjj-page-subtitle lang" data-lang-en="Enter your new password below." data-lang-zh="在下方輸入您的新密碼。">Enter your new password below.</p>
            </div>

            <?php if (!empty($message)): ?>
            <div id="message-display" class="message-box mb-6 <?php echo $message_type === 'success' ? 'success' : 'error'; ?>" role="alert">
                <span class="block sm:inline lang"
                      data-lang-en="<?php echo htmlspecialchars($message); ?>"
                      data-lang-zh="<?php echo htmlspecialchars($message); ?>">
                    <?php echo htmlspecialchars($message); ?>
                </span>
            </div>
            <?php endif; ?>

            <?php if ($token_valid): ?>
            <form action="reset_password.php?token=<?php echo htmlspecialchars($token); ?>" method="POST" class="space-y-6">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                <div>
                    <label for="new_password" class="cjj-form-label block mb-2 lang" data-lang-en="New Password" data-lang-zh="新密碼">New Password</label>
                    <input type="password" id="new_password" name="new_password" class="cjj-input" required>
                </div>
                <div>
                    <label for="confirm_password" class="cjj-form-label block mb-2 lang" data-lang-en="Confirm New Password" data-lang-zh="確認新密碼">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="cjj-input" required>
                </div>
                <div>
                    <button type="submit" class="cjj-btn-primary lang" data-lang-en="Reset Password" data-lang-zh="重設密碼">Reset Password</button>
                </div>
            </form>
            <?php else: ?>
            <div class="mt-8 text-center">
                <p class="text-sm cjj-muted">
                    <span class="lang" data-lang-en="If you need to reset your password, please request a new link." data-lang-zh="如果您需要重設密碼，請請求新的連結。">If you need to reset your password, please request a new link.</span>
                    <a href="forgot_password.php" class="cjj-link lang" data-lang-en="Request New Link" data-lang-zh="請求新連結">Request New Link</a>
                </p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <footer class="border-t border-white/[0.06] py-8 mt-auto">
        <div class="cjj-auth-main" style="padding-top:0;padding-bottom:0;text-align:center;">
            <h3 class="cjj-section-title mb-3 lang" data-lang-en="Follow Us" data-lang-zh="追蹤我們">Follow Us</h3>
            <p class="cjj-muted lang" data-lang-en="Catch Jiu Jitsu" data-lang-zh="Catch柔術">Catch Jiu Jitsu</p>
            <p class="cjj-muted mb-4 lang" data-lang-en="3F, No. 79, Jhonghua 3rd Rd, Qianjin District, Kaohsiung City, 801" data-lang-zh="801高雄市前金區中華三路79號3樓">3F, No. 79, Jhonghua 3rd Rd, Qianjin District, Kaohsiung City, 801</p>
            <div class="flex justify-center space-x-6">
                <a href="https://www.facebook.com/catchjiujitsu" target="_blank" rel="noopener noreferrer" class="cjj-link" aria-label="Facebook">
                    <img src="facebook.png" alt="Facebook" class="w-8 h-8">
                </a>
                <a href="https://www.instagram.com/catchjiujitsu" target="_blank" rel="noopener noreferrer" class="cjj-link" aria-label="Instagram">
                    <img src="instagram.png" alt="Instagram" class="w-8 h-8">
                </a>
                <a href="https://line.me/R/ti/p/@catchjiujitsu" target="_blank" rel="noopener noreferrer" class="cjj-link" aria-label="Line">
                    <img src="line.png" alt="Line" class="w-8 h-8">
                </a>
            </div>
            <p class="cjj-hint mt-6">&copy; <span id="current-year-footer"></span> Catch Jiu Jitsu. All Rights Reserved.</p>
        </div>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const langElements = document.querySelectorAll('.lang');
            const currentLang = { value: 'en' }; 

            const langEnDesktop = document.getElementById('lang-en-desktop');
            const langZhDesktop = document.getElementById('lang-zh-desktop');
            const mobileMenuButton = document.getElementById('mobile-menu-button');
            const mobileMenu = document.getElementById('mobile-menu');
            const navLinks = mobileMenu.querySelectorAll('.nav-link'); 

            const langEnMobile = document.getElementById('lang-en-mobile');
            const langZhMobile = document.getElementById('lang-zh-mobile');

            const currentYearFooter = document.getElementById('current-year-footer');
            if (currentYearFooter) {
                currentYearFooter.textContent = new Date().getFullYear();
            }

            function updateSwitcherStyles(lang) {
                if (lang === 'en') {
                    if (langEnDesktop) langEnDesktop.className = 'is-active';
                    if (langZhDesktop) langZhDesktop.className = '';
                    if (langEnMobile) langEnMobile.className = 'is-active';
                    if (langZhMobile) langZhMobile.className = '';
                } else { // lang === 'zh'
                    if (langEnDesktop) langEnDesktop.className = '';
                    if (langZhDesktop) langZhDesktop.className = 'is-active';
                    if (langEnMobile) langEnMobile.className = '';
                    if (langZhMobile) langZhMobile.className = 'is-active';
                }
            }

            function setLanguage(lang) {
                currentLang.value = lang;
                langElements.forEach(el => {
                    const text = el.getAttribute(`data-lang-${lang}`);
                    if (text) {
                        el.innerHTML = text;
                    }
                });
                updateSwitcherStyles(lang);
                // No hidden input for language on this page's form as it's not submitting language preference
            }

            if (langEnDesktop) langEnDesktop.addEventListener('click', () => setLanguage('en'));
            if (langZhDesktop) langZhDesktop.addEventListener('click', () => setLanguage('zh'));
            if (langEnMobile) langEnMobile.addEventListener('click', () => setLanguage('en'));
            if (langZhMobile) langZhMobile.addEventListener('click', () => setLanguage('zh'));

            if (mobileMenuButton) {
                mobileMenuButton.addEventListener('click', () => {
                    mobileMenu.classList.toggle('hidden');
                });
            }
            
            navLinks.forEach(link => {
                link.addEventListener('click', () => {
                    mobileMenu.classList.add('hidden');
                });
            });

            // Set initial language based on browser preference
            const userLang = navigator.language || navigator.userLanguage;
            const defaultLang = userLang.startsWith('zh') ? 'zh' : 'en';
            setLanguage(defaultLang);
        });
    </script>

</body>
</html>
