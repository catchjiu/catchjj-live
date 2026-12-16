<?php
// Free Trial Request Handler with reCAPTCHA and Spam Protection
require_once "db_config.php";

// Set content type to JSON
header('Content-Type: application/json');

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// --- reCAPTCHA Verification ---
$recaptcha_secret = getenv('RECAPTCHA_SECRET_KEY');
if ($recaptcha_secret === false || $recaptcha_secret === '') {
    echo json_encode(['success' => false, 'message' => 'reCAPTCHA is not configured.']);
    exit;
}
$recaptcha_response = $_POST['g-recaptcha-response'] ?? '';

if (empty($recaptcha_response)) {
    echo json_encode(['success' => false, 'message' => 'reCAPTCHA verification required. Please complete the reCAPTCHA verification.']);
    exit();
}

// Verify reCAPTCHA with Google
$response = file_get_contents("https://www.google.com/recaptcha/api/siteverify?secret=".$recaptcha_secret."&response=".$recaptcha_response);
$response_keys = json_decode($response, true);

if (!$response_keys["success"]) {
    echo json_encode(['success' => false, 'message' => 'reCAPTCHA verification failed. Please try again.']);
    exit();
}

// --- Honeypot Check ---
if (!empty($_POST['website'])) {
    // Bot detected - silently fail
    error_log("Bot detected in free trial form - honeypot field filled");
    echo json_encode(['success' => true, 'message' => 'Thank you! Your request has been submitted.']); // Fake success to confuse bots
    exit();
}

// --- CSRF Token Check ---
$csrf_token = $_POST['csrf_token'] ?? '';
if (empty($csrf_token)) {
    echo json_encode(['success' => false, 'message' => 'Security token missing. Please refresh the page and try again.']);
    exit();
}

// --- Rate Limiting (Basic Server-Side) ---
session_start();
$current_time = time();
$last_submission = $_SESSION['last_free_trial_submission'] ?? 0;
$submission_cooldown = 30; // 30 seconds between submissions

if (($current_time - $last_submission) < $submission_cooldown) {
    echo json_encode(['success' => false, 'message' => 'Please wait a moment before submitting another request.']);
    exit();
}

// Get form data
$name = $_POST['name'] ?? '';
$age = $_POST['age'] ?? '';
$phone = $_POST['phone'] ?? '';
$line_id = $_POST['line_id'] ?? '';
$email = $_POST['email'] ?? '';
$language = $_POST['language'] ?? 'en';
$contact_method = $_POST['contact_method'] ?? 'email';

// Validate required fields
if (empty($name) || empty($age) || (empty($phone) && empty($email))) {
    echo json_encode(['success' => false, 'message' => 'Please fill in your name, age, and a phone number or email']);
    exit;
}

try {
    // Save trial request to database
    $sql = "INSERT INTO trial_members (first_name, last_name, email, phone_number, age, line_id, member_type, language, status, source, notes) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', 'website', ?)";
    
    // Split name into first and last name
    $name_parts = explode(' ', trim($name), 2);
    $first_name = $name_parts[0];
    $last_name = isset($name_parts[1]) ? $name_parts[1] : '';
    
    // Determine member type based on age
    $member_type = 'adult';
    if ($age && $age < 16) {
        $member_type = 'child';
    }
    
    $notes = "Free trial request submitted via website (" . ($contact_method === 'line' ? 'LINE' : 'email') . ")";
    
    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, "ssssissss", 
        $first_name, $last_name, $email, $phone, $age, $line_id, $member_type, $language, $notes
    );
    
    if (!mysqli_stmt_execute($stmt)) {
        $db_error = mysqli_error($link);
        error_log("Failed to save trial member to database: " . $db_error);
        error_log("SQL: " . $sql);
        error_log("Data: first_name=$first_name, last_name=$last_name, email=$email, phone=$phone, age=$age, line_id=$line_id, member_type=$member_type, language=$language");
        // Continue with email sending even if database save fails
    } else {
        $trial_member_id = mysqli_insert_id($link);
        error_log("SUCCESS: Trial member saved to database with ID: $trial_member_id");
    }
    mysqli_stmt_close($stmt);
    
    // Log the free trial request
    error_log("Free trial request received - Name: $name, Age: $age, Phone: $phone, Email: $email, Line ID: $line_id");
    
    // Send email notification to admin (always in English for admin)
    $to = 'catchjiujitsu@gmail.com';
    $subject = 'New Free Trial Request - ' . $name;
    
    $message_body = "
New Free Trial Request

A potential student has requested a free trial class.

Student Details:
- Name: $name
- Age: $age
- Phone: $phone
- Email: $email
- Line ID: $line_id
- Contact Method: " . ($contact_method === 'line' ? 'LINE' : 'Email') . "
- Language: " . ($language === 'zh' ? 'Chinese' : 'English') . "

Request Date: " . date('Y-m-d H:i:s') . "

Please contact this person to schedule their free trial class.

Best regards,
Catch Jiu Jitsu Website
    ";
    
    $headers = "From: info@catchjj.com\r\n";
    $headers .= "Reply-To: $email\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    
    // Send email
    $email_sent = mail($to, $subject, $message_body, $headers);
    
    if ($email_sent) {
        // Send confirmation email to the person who requested the trial (in their language)
        if ($language === 'zh') {
            // Chinese email
            $user_subject = '免費體驗課申請確認 - Catch 柔術';
            $user_message = "
親愛的 $name，

感謝您對 Catch 柔術的興趣！我們已收到您的免費體驗課申請。

我們的團隊將在24小時內與您聯繫，安排您的免費體驗課。

在此期間，如果您有任何問題，請隨時與我們聯繫。

此致
Catch 柔術團隊
            ";
        } else {
            // English email (default)
            $user_subject = 'Free Trial Request Confirmed - Catch Jiu Jitsu';
            $user_message = "
Dear $name,

Thank you for your interest in Catch Jiu Jitsu! We have received your free trial class request.

Our team will contact you within 24 hours to schedule your free trial class.

In the meantime, if you have any questions, please don't hesitate to reach out to us.

Best regards,
Catch Jiu Jitsu Team
            ";
        }
        
        $user_headers = "From: info@catchjj.com\r\n";
        $user_headers .= "Reply-To: info@catchjj.com\r\n";
        $user_headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        
        $user_email_sent = mail($email, $user_subject, $user_message, $user_headers);
        
        error_log("Free trial request processed successfully. Admin email sent: Yes, User confirmation sent: " . ($user_email_sent ? 'Yes' : 'No') . ", Language: $language");
        
        // Return success message in user's language
        if ($language === 'zh') {
            $success_message = '謝謝您！您的免費體驗課申請已成功提交。我們將在24小時內與您聯繫安排課程。';
        } else {
            $success_message = 'Thank you! Your free trial request has been submitted successfully. We will contact you within 24 hours to schedule your class.';
        }
        
        // Update session to track last submission time
        $_SESSION['last_free_trial_submission'] = $current_time;
        
        echo json_encode([
            'success' => true, 
            'message' => $success_message
        ]);
    } else {
        throw new Exception('Failed to send admin notification email');
    }
    
} catch (Exception $e) {
    error_log("Free trial request error: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Sorry, there was an error submitting your request. Please try again or contact us directly at info@catchjj.com'
    ]);
}
?>
