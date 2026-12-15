<?php
ini_set('display_errors', 0);
error_reporting(E_ALL);

header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/session_middleware.php';
require_once __DIR__ . '/db_config.php';
require_once __DIR__ . '/includes/referral_helpers.php';

validateSessionForAjax();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$csrf = $_POST['csrf_token'] ?? '';
if ($csrf === '' || empty($_SESSION['referral_csrf']) || !hash_equals($_SESSION['referral_csrf'], $csrf)) {
    echo json_encode(['success' => false, 'message' => 'Security token invalid. Please refresh the page and try again.']);
    exit;
}

$current_time = time();
$last_submission = $_SESSION['last_referral_submission'] ?? 0;
if (($current_time - $last_submission) < 30) {
    echo json_encode(['success' => false, 'message' => 'Please wait a moment before submitting another referral.']);
    exit;
}

$name = trim($_POST['name'] ?? '');
$age = $_POST['age'] ?? '';
$phone = trim($_POST['phone'] ?? '');
$line_id = trim($_POST['line_id'] ?? '');
$email = trim($_POST['email'] ?? '');
$language = ($_POST['language'] ?? 'en') === 'zh' ? 'zh' : 'en';

if ($name === '' || $age === '' || $phone === '' || $email === '') {
    echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
    exit;
}

$referrer_user_id = (int)getCurrentUserId();
$referrer_name = trim(getCurrentUserName() ?? '');

$result = createReferralTrialMember($link, [
    'name' => $name,
    'age' => (int)$age,
    'phone' => $phone,
    'line_id' => $line_id,
    'email' => $email,
    'language' => $language,
    'referrer_user_id' => $referrer_user_id,
    'referrer_name' => $referrer_name,
]);

if (!$result['success']) {
    echo json_encode($result);
    exit;
}

sendReferralAdminEmail(
    [
        'first_name' => $result['first_name'],
        'last_name' => $result['last_name'],
        'age' => (int)$age,
        'phone' => $phone,
        'email' => $email,
        'line_id' => $line_id,
        'language' => $language,
    ],
    [
        'user_id' => $referrer_user_id,
        'name' => $referrer_name,
    ]
);

$_SESSION['last_referral_submission'] = $current_time;

if ($language === 'zh') {
    $message = '謝謝您！我們已收到您朋友的資料，團隊會盡快與他們聯絡。';
} else {
    $message = 'Thank you! We received your friend\'s details and our team will contact them soon.';
}

echo json_encode(['success' => true, 'message' => $message]);
