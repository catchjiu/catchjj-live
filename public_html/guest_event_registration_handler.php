<?php
// Guest Event Registration Handler with reCAPTCHA and Spam Protection

// Suppress error display but log them
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// Start output buffering to catch any unexpected output
ob_start();

// Function to send JSON response and exit
function sendJsonResponse($success, $message, $additional_data = []) {
    ob_clean(); // Clear any output
    header('Content-Type: application/json');
    $response = array_merge([
        'success' => $success,
        'message' => $message
    ], $additional_data);
    echo json_encode($response);
    ob_end_flush();
    exit;
}

// Function to handle fatal errors
function handleFatalError() {
    $error = error_get_last();
    if ($error !== NULL && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        ob_clean();
        header('Content-Type: application/json');
        error_log("FATAL ERROR in guest_event_registration_handler.php: " . print_r($error, true));
        echo json_encode([
            'success' => false,
            'message' => 'A fatal error occurred. Please check server logs.',
            'error_type' => 'fatal_error',
            'error_details' => $error['message'] . ' in ' . $error['file'] . ' on line ' . $error['line']
        ]);
        ob_end_flush();
        exit;
    }
}
register_shutdown_function('handleFatalError');

require_once "db_config.php";
require_once "includes/event_registration_helpers.php";

// Check database connection
if (!$link) {
    sendJsonResponse(false, 'Database connection failed. Please contact administrator.');
}

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse(false, 'Invalid request method');
}

// --- reCAPTCHA Verification ---
$recaptcha_secret = getenv('RECAPTCHA_SECRET_KEY');
if ($recaptcha_secret === false || $recaptcha_secret === '') {
    sendJsonResponse(false, 'reCAPTCHA is not configured.');
}
$recaptcha_response = $_POST['g-recaptcha-response'] ?? '';

if (empty($recaptcha_response)) {
    sendJsonResponse(false, 'reCAPTCHA verification required. Please complete the reCAPTCHA verification.');
}

// Verify reCAPTCHA with Google
$response = file_get_contents("https://www.google.com/recaptcha/api/siteverify?secret=".$recaptcha_secret."&response=".$recaptcha_response);
$response_keys = json_decode($response, true);

if (!$response_keys["success"]) {
    sendJsonResponse(false, 'reCAPTCHA verification failed. Please try again.');
}

// --- Honeypot Check ---
if (!empty($_POST['website'])) {
    // Bot detected - silently fail
    error_log("Bot detected in guest event registration form - honeypot field filled");
    sendJsonResponse(true, 'Thank you! Your registration has been submitted.'); // Fake success to confuse bots
}

// --- CSRF Token Check ---
$csrf_token = $_POST['csrf_token'] ?? '';
if (empty($csrf_token)) {
    sendJsonResponse(false, 'Security token missing. Please refresh the page and try again.');
}

// --- Rate Limiting (Basic Server-Side) ---
session_start();
$current_time = time();
$last_submission = $_SESSION['last_guest_event_submission'] ?? 0;
$submission_cooldown = 30; // 30 seconds between submissions

if (($current_time - $last_submission) < $submission_cooldown) {
    sendJsonResponse(false, 'Please wait a moment before submitting another request.');
}

// Get form data
$event_id = $_POST['event_id'] ?? 0;
$english_name = trim($_POST['english_name'] ?? '');
$chinese_name = trim($_POST['chinese_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$line_id = trim($_POST['line_id'] ?? '');
$gym_name = trim($_POST['gym_name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$language = $_POST['language'] ?? 'en';
$payment_method = $_POST['payment_method'] ?? '';
$last_five = $_POST['last_five'] ?? '';

// Validate required fields (Chinese name is now optional, Line ID is required)
if (empty($event_id) || empty($english_name) || empty($email) || empty($line_id) || empty($gym_name) || empty($phone)) {
    $msg = $language === 'zh' 
        ? '請填寫所有必填欄位（英文姓名、電子郵件、Line ID、道館名稱、電話號碼）。'
        : 'Please fill in all required fields (English name, email, Line ID, gym name, and phone number).';
    sendJsonResponse(false, $msg);
}

// Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    sendJsonResponse(false, 'Please enter a valid email address');
}

try {
    // 1. Check if event exists and is not full
    $event_sql = "SELECT e.id, e.title, e.title_zh, e.capacity, e.price, e.event_date, e.event_time,
                   (SELECT COUNT(*) FROM event_registrations WHERE event_id = e.id) as current_registrations
                   FROM events e WHERE e.id = ? AND e.is_active = 1";
    $stmt_event = mysqli_prepare($link, $event_sql);
    if (!$stmt_event) {
        sendJsonResponse(false, 'Database error: Failed to prepare query.', ['error_details' => mysqli_error($link)]);
    }
    mysqli_stmt_bind_param($stmt_event, "i", $event_id);
    mysqli_stmt_execute($stmt_event);
    $event_result = mysqli_stmt_get_result($stmt_event);
    $event = mysqli_fetch_assoc($event_result);
    mysqli_stmt_close($stmt_event);
    
    if (!$event) {
        sendJsonResponse(false, 'Event not found or no longer available.');
    }
    
    if ($event['current_registrations'] >= $event['capacity']) {
        sendJsonResponse(false, 'This event is already full.');
    }

    ensureEventRegistrationPaymentColumns($link);
    $event_price = isset($event['price']) ? (float) $event['price'] : 0;
    $validated = validateEventPaymentSelection($payment_method, $last_five, $event_price > 0);
    if (!$validated['ok']) {
        $msg = $validated['message'];
        if ($language === 'zh') {
            if (strpos($msg, 'last 5') !== false) {
                $msg = '請輸入交易末5碼。';
            } else {
                $msg = '請選擇 Line Pay、現金或銀行轉帳。';
            }
        }
        sendJsonResponse(false, $msg);
    }
    $payment_method = $validated['payment_method'];
    $last_five = $validated['last_five'];
    
    // 2. Check if email is already registered for this event (prevent duplicates)
    // Check both member and guest registrations
    $check_sql = "SELECT id FROM event_registrations 
                  WHERE event_id = ? 
                  AND (user_id IN (SELECT id FROM users WHERE email = ?) OR guest_email = ?)";
    $stmt_check = mysqli_prepare($link, $check_sql);
    mysqli_stmt_bind_param($stmt_check, "iss", $event_id, $email, $email);
    mysqli_stmt_execute($stmt_check);
    $check_result = mysqli_stmt_get_result($stmt_check);
    
    if (mysqli_num_rows($check_result) > 0) {
        mysqli_stmt_close($stmt_check);
        $msg = $language === 'zh' ? '此電子郵件已註冊此活動。' : 'This email is already registered for this event.';
        sendJsonResponse(false, $msg);
    }
    mysqli_stmt_close($stmt_check);
    
    // 3. Check if guest columns exist (database migration check)
    $check_columns_sql = "SHOW COLUMNS FROM event_registrations LIKE 'guest_email'";
    $column_check = mysqli_query($link, $check_columns_sql);
    if (!$column_check || mysqli_num_rows($column_check) == 0) {
        error_log("Database migration not completed: guest columns missing in event_registrations table");
        $msg = $language === 'zh' 
            ? '系統錯誤：數據庫尚未完成配置。請聯繫管理員。'
            : 'System error: Database migration required. Please contact administrator.';
        sendJsonResponse(false, $msg);
    }
    
    // 4. Insert guest registration into event_registrations table
    // Note: user_id will be NULL for guest registrations
    // Using 'unpaid' to match database default (can be changed to 'pending' if preferred)
    // SQL has 7 placeholders: event_id, guest_english_name, guest_chinese_name, guest_email, guest_line_id, guest_gym_name, guest_phone
    $insert_sql = "INSERT INTO event_registrations (event_id, user_id, guest_english_name, guest_chinese_name, guest_email, guest_line_id, guest_gym_name, guest_phone, payment_status, payment_method, last_five, payment_submitted_at) 
                   VALUES (?, NULL, ?, ?, ?, ?, ?, ?, 'unpaid', ?, ?, NOW())";
    $stmt_insert = mysqli_prepare($link, $insert_sql);
    if (!$stmt_insert) {
        sendJsonResponse(false, 'Database error: Failed to prepare insert statement.', ['error_details' => mysqli_error($link)]);
    }
    $payment_method_bind = $payment_method ?? '';
    $last_five_bind = $last_five ?? '';
    mysqli_stmt_bind_param($stmt_insert, "issssssss", $event_id, $english_name, $chinese_name, $email, $line_id, $gym_name, $phone, $payment_method_bind, $last_five_bind);
    
    if (!mysqli_stmt_execute($stmt_insert)) {
        $db_error = mysqli_error($link);
        $error_code = mysqli_errno($link);
        
        // Log detailed error information
        error_log("=== GUEST REGISTRATION ERROR ===");
        error_log("Error Code: $error_code");
        error_log("Error Message: " . $db_error);
        error_log("SQL: " . $insert_sql);
        error_log("Event ID: $event_id");
        error_log("English Name: $english_name");
        error_log("Chinese Name: $chinese_name");
        error_log("Email: $email");
        error_log("Line ID: $line_id");
        error_log("Gym Name: $gym_name");
        error_log("Phone: $phone");
        error_log("================================");
        
        // Provide more specific error messages
        if ($error_code == 1054) { // Unknown column
            $error_msg = $language === 'zh' 
                ? '數據庫錯誤：缺少必要的數據庫列。請運行遷移腳本。錯誤代碼: ' . $error_code
                : 'Database error: Missing required columns. Please run the migration script. Error code: ' . $error_code;
            sendJsonResponse(false, $error_msg, ['error_code' => $error_code, 'error_details' => $db_error]);
        } else if ($error_code == 1048) { // Column cannot be null
            $error_msg = $language === 'zh'
                ? '請填寫所有必填欄位。'
                : 'Please fill in all required fields.';
            sendJsonResponse(false, $error_msg);
        } else if ($error_code == 1062) { // Duplicate entry
            $error_msg = $language === 'zh'
                ? '此電子郵件已註冊此活動。'
                : 'This email is already registered for this event.';
            sendJsonResponse(false, $error_msg);
        } else {
            // For debugging: include error details in development
            $error_msg = $language === 'zh'
                ? '保存註冊時發生錯誤。請稍後再試或聯繫我們。'
                : 'Failed to save registration. Please try again or contact us.';
            // Include error details for debugging (remove in production)
            sendJsonResponse(false, $error_msg, ['error_code' => $error_code, 'error_details' => $db_error]);
        }
    }
    
    $registration_id = mysqli_insert_id($link);
    mysqli_stmt_close($stmt_insert);
    
    error_log("SUCCESS: Guest event registration saved to database with ID: $registration_id");
    
    // 5. Send email notification to admin
    $to = 'catchjiujitsu@gmail.com';
    $subject = 'New Guest Event Registration - ' . $event['title'];
    
    $event_title = $language === 'zh' && !empty($event['title_zh']) ? $event['title_zh'] : $event['title'];
    $event_date = date("F j, Y", strtotime($event['event_date']));
    $event_time = date("g:i A", strtotime($event['event_time']));
    $bank = getEventBankTransferDetails();
    $payment_line = $payment_method_bind !== '' ? $payment_method_bind : 'Not specified';
    if ($payment_method_bind === 'Bank Transfer' && $last_five_bind !== '') {
        $payment_line .= ' (last 5: ' . $last_five_bind . ')';
    }
    
    $message_body = "
New Guest Event Registration

A guest has registered for an event.

Event Details:
- Event: $event_title
- Date: $event_date
- Time: $event_time

Guest Details:
- English Name: $english_name
" . (!empty($chinese_name) ? "- Chinese Name: $chinese_name\n" : "") . "- Email: $email
- Phone: $phone
- Line ID: $line_id
- Gym Name: $gym_name
- Payment Method: $payment_line

Registration Date: " . date('Y-m-d H:i:s') . "
Registration ID: $registration_id

Please contact this guest to confirm their registration and payment details.

Best regards,
Catch Jiu Jitsu Website
    ";
    
    $headers = "From: info@catchjj.com\r\n";
    $headers .= "Reply-To: $email\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    
    // Send email
    $email_sent = mail($to, $subject, $message_body, $headers);
    
    if ($email_sent) {
        // Send confirmation email to the guest (bilingual: English and Chinese)
        $greeting_name = !empty($chinese_name) ? $chinese_name : $english_name;
        $user_subject = 'Event Registration Confirmed / 活動報名確認 - Catch Jiu Jitsu';
        $user_message = "
Dear $english_name / 親愛的 $greeting_name,

Thank you for registering for our event!
感謝您報名參加我們的活動！

Event Details / 活動詳情：
- Event / 活動名稱：$event_title
- Date / 日期：$event_date
- Time / 時間：$event_time

Your registration has been successfully submitted. Our team will contact you within 24 hours to confirm your registration and payment details.
您的報名已成功提交。我們的團隊將在24小時內與您聯繫，確認您的報名和付款詳情。

Payment Method / 付款方式：$payment_line

Payment Information / 付款資訊：
If you would like to pay by bank transfer, please send to the following account:
如欲使用銀行轉帳付款，請匯款至以下帳號：
Bank / 銀行：({$bank['bank_code']}) {$bank['bank_name']}
Account Number / 帳號：{$bank['account_number']}
Account Name / 戶名：{$bank['account_name']}

If you have any questions, please don't hesitate to reach out to us.
如有任何問題，請隨時與我們聯繫。

Best regards,
Catch Jiu Jitsu Team
此致
Catch 柔術團隊
        ";
        
        $user_headers = "From: info@catchjj.com\r\n";
        $user_headers .= "Reply-To: info@catchjj.com\r\n";
        $user_headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        
        $user_email_sent = mail($email, $user_subject, $user_message, $user_headers);
        
        error_log("Guest event registration processed successfully. Admin email sent: Yes, Guest confirmation sent: " . ($user_email_sent ? 'Yes' : 'No') . ", Language: $language");
        
        // Return success message in user's language
        if ($language === 'zh') {
            $success_message = '謝謝您！您的活動報名已成功提交。我們將在24小時內與您聯繫確認詳情。';
        } else {
            $success_message = 'Thank you! Your event registration has been submitted successfully. We will contact you within 24 hours to confirm your registration.';
        }
        
        // Update session to track last submission time
        $_SESSION['last_guest_event_submission'] = $current_time;
        
        sendJsonResponse(true, $success_message);
    } else {
        // Registration was saved but email failed - still return success but log error
        error_log("Guest event registration saved but email sending failed");
        if ($language === 'zh') {
            $success_message = '您的報名已提交，但確認郵件發送失敗。請聯繫我們確認您的報名。';
        } else {
            $success_message = 'Your registration has been submitted, but confirmation email failed to send. Please contact us to confirm your registration.';
        }
        sendJsonResponse(true, $success_message);
    }
    
} catch (Exception $e) {
    $error_message = $e->getMessage();
    $error_trace = $e->getTraceAsString();
    error_log("=== GUEST REGISTRATION EXCEPTION ===");
    error_log("Exception Message: " . $error_message);
    error_log("Exception Trace:\n" . $error_trace);
    error_log("POST Data: " . print_r($_POST, true));
    error_log("=====================================");
    
    // Show more detailed error for debugging (remove in production)
    $debug_message = $language === 'zh'
        ? '抱歉，提交註冊時發生錯誤。請稍後再試或直接聯繫我們。錯誤詳情已記錄。'
        : 'Sorry, there was an error submitting your registration. Please try again or contact us directly. Error details have been logged.';
    
    sendJsonResponse(false, $debug_message, [
        'error_type' => 'exception',
        'error_message' => $error_message // Remove this line in production
    ]);
} catch (Error $e) {
    // Catch PHP 7+ errors
    $error_message = $e->getMessage();
    error_log("=== GUEST REGISTRATION PHP ERROR ===");
    error_log("Error Message: " . $error_message);
    error_log("Error File: " . $e->getFile() . " Line: " . $e->getLine());
    error_log("====================================");
    
    $debug_message = $language === 'zh'
        ? '系統錯誤。請聯繫管理員。'
        : 'System error. Please contact administrator.';
    
    sendJsonResponse(false, $debug_message, [
        'error_type' => 'php_error',
        'error_message' => $error_message // Remove this line in production
    ]);
}

// Clean up output buffer if we get here (shouldn't happen)
ob_end_flush();

mysqli_close($link);
?>

