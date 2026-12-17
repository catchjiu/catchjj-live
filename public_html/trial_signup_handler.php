<?php
ini_set('display_errors', 0);
error_reporting(E_ALL);
ob_start();
header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/db_config.php';
require_once __DIR__ . '/includes/signup_field_rules.php';
require_once __DIR__ . '/includes/trial_auth.php';
require_once __DIR__ . '/includes/trial_siblings.php';

function trial_signup_fail(string $message): void
{
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    trial_signup_fail('Invalid request method.');
}

$recaptcha_secret = getenv('RECAPTCHA_SECRET_KEY');
if ($recaptcha_secret === false || $recaptcha_secret === '') {
    trial_signup_fail('reCAPTCHA is not configured.');
}
$recaptcha_response = (string) ($_POST['g-recaptcha-response'] ?? '');
if ($recaptcha_response === '') {
    trial_signup_fail('reCAPTCHA verification required.');
}
$verify = @file_get_contents(
    'https://www.google.com/recaptcha/api/siteverify?secret=' . rawurlencode((string) $recaptcha_secret)
    . '&response=' . rawurlencode($recaptcha_response)
);
$keys = json_decode((string) $verify, true);
if (empty($keys['success'])) {
    trial_signup_fail('reCAPTCHA verification failed. Please try again.');
}

$lang = (($_POST['lang'] ?? 'en') === 'zh') ? 'zh' : 'en';
$first_name = trim((string) ($_POST['first_name'] ?? ''));
$last_name = trim((string) ($_POST['last_name'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$confirm = (string) ($_POST['confirm-password'] ?? $_POST['confirm_password'] ?? '');
$dob = trim((string) ($_POST['dob'] ?? ''));
$gender = strtolower(trim((string) ($_POST['gender'] ?? '')));
$member_type = signup_normalize_member_type((string) ($_POST['member_type'] ?? ''));
$belt_color = signup_normalize_belt((string) ($_POST['belt_color'] ?? ''));
$line_id = trim((string) ($_POST['line_id'] ?? ''));
$address = trim((string) ($_POST['address'] ?? ''));
$chinese_name = trim((string) ($_POST['chinese_name'] ?? ''));
$phone = trim((string) ($_POST['phone'] ?? $_POST['phone_number'] ?? ''));
$waiver = isset($_POST['waiver_acceptance']) ? 1 : 0;

$errors = signup_collect_common_errors([
    'first_name' => $first_name,
    'last_name' => $last_name,
    'email' => $email,
    'password' => $password,
    'confirm_password' => $confirm,
    'dob' => $dob,
    'gender' => $gender,
    'member_type' => $member_type,
    'phone' => $phone,
    'line_id' => $line_id,
    'address' => $address,
    'waiver_acceptance' => $waiver,
], $lang, true);

if ($errors) {
    trial_signup_fail(implode(' ', $errors));
}

$parsedSiblings = trial_parse_signup_siblings($_POST, $lang);
if (!$parsedSiblings['ok']) {
    trial_signup_fail(implode(' ', $parsedSiblings['errors']));
}
$siblingsToSave = $parsedSiblings['siblings'];

if (!$link) {
    trial_signup_fail('Database unavailable.');
}
if ($siblingsToSave !== [] && !trial_siblings_ready($link)) {
    trial_signup_fail($lang === 'zh' ? '兄弟姐妹報名尚未啟用。' : 'Sibling signup is not available yet.');
}
if (!trial_column_exists($link, 'trial_members', 'password_hash')) {
    trial_signup_fail($lang === 'zh' ? '體驗註冊尚未啟用。' : 'Trial signup is not available yet.');
}

$st = mysqli_prepare($link, 'SELECT id FROM users WHERE email = ? LIMIT 1');
mysqli_stmt_bind_param($st, 's', $email);
mysqli_stmt_execute($st);
if (mysqli_fetch_assoc(mysqli_stmt_get_result($st))) {
    mysqli_stmt_close($st);
    trial_signup_fail($lang === 'zh'
        ? '此電子郵件已有會員帳戶。請以會員身分登入。'
        : 'This email already has a member account. Please log in as a member.');
}
mysqli_stmt_close($st);

$existingRows = trial_list_members_by_email($link, $email);
foreach ($existingRows as $existingRow) {
    if (trial_member_has_password($existingRow)) {
        trial_signup_fail($lang === 'zh' ? '此電子郵件已有體驗帳戶。請直接登入。' : 'This email already has a trial account. Please log in.');
    }
}
$existingTrial = trial_pick_member_from_rows($link, $existingRows);

$age = signup_age_from_dob($dob);
$ageValue = $age === null ? 0 : (int) $age;
$hash = password_hash($password, PASSWORD_DEFAULT);
$notes = 'self-serve trial signup';
$fields = [
    'first_name' => $first_name,
    'last_name' => $last_name,
    'email' => $email,
    'phone_number' => $phone,
    'age' => $ageValue,
    'line_id' => $line_id,
    'member_type' => $member_type,
    'language' => $lang,
    'status' => 'pending',
    'source' => 'website',
    'notes' => $notes,
    'password_hash' => $hash,
    'dob' => $dob,
    'gender' => $gender,
    'belt_color' => $belt_color,
    'address' => $address,
    'chinese_name' => $chinese_name,
    'waiver_acceptance' => $waiver,
];

mysqli_begin_transaction($link);

if ($existingTrial) {
    $sets = [];
    $types = '';
    $params = [];
    foreach ($fields as $col => $value) {
        if ($col === 'email' || $col === 'status') {
            continue;
        }
        if (in_array($col, ['password_hash', 'dob', 'gender', 'belt_color', 'address', 'chinese_name', 'waiver_acceptance'], true)
            && !trial_column_exists($link, 'trial_members', $col)) {
            continue;
        }
        $sets[] = $col . ' = ?';
        $types .= is_int($value) ? 'i' : 's';
        $params[] = $value;
    }
    $types .= 'i';
    $params[] = (int) $existingTrial['id'];
    $sql = 'UPDATE trial_members SET ' . implode(', ', $sets) . ' WHERE id = ? AND (password_hash IS NULL OR password_hash = \'\')';
    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        mysqli_rollback($link);
        error_log('trial_signup claim prepare: ' . mysqli_error($link));
        trial_signup_fail($lang === 'zh' ? '註冊失敗，請稍後再試。' : 'Could not create the trial account.');
    }
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    if (!mysqli_stmt_execute($stmt) || mysqli_stmt_affected_rows($stmt) < 1) {
        mysqli_stmt_close($stmt);
        mysqli_rollback($link);
        trial_signup_fail($lang === 'zh' ? '此電子郵件已有體驗帳戶。請直接登入。' : 'This email already has a trial account. Please log in.');
    }
    mysqli_stmt_close($stmt);
    $newId = (int) $existingTrial['id'];
} else {
    $cols = [];
    $placeholders = [];
    $types = '';
    $params = [];
    foreach ($fields as $col => $value) {
        if (in_array($col, ['password_hash', 'dob', 'gender', 'belt_color', 'address', 'chinese_name', 'waiver_acceptance'], true)
            && !trial_column_exists($link, 'trial_members', $col)) {
            continue;
        }
        $cols[] = $col;
        $placeholders[] = '?';
        $types .= is_int($value) ? 'i' : 's';
        $params[] = $value;
    }
    $sql = 'INSERT INTO trial_members (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $placeholders) . ')';
    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        mysqli_rollback($link);
        error_log('trial_signup prepare: ' . mysqli_error($link));
        trial_signup_fail($lang === 'zh' ? '註冊失敗，請稍後再試。' : 'Could not create the trial account.');
    }
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    if (!mysqli_stmt_execute($stmt)) {
        error_log('trial_signup execute: ' . mysqli_error($link));
        mysqli_stmt_close($stmt);
        mysqli_rollback($link);
        trial_signup_fail($lang === 'zh' ? '註冊失敗，請稍後再試。' : 'Could not create the trial account.');
    }
    $newId = (int) mysqli_insert_id($link);
    mysqli_stmt_close($stmt);
}

if ($siblingsToSave !== [] && !trial_insert_siblings($link, $newId, $siblingsToSave)) {
    mysqli_rollback($link);
    error_log('trial_signup siblings insert failed');
    trial_signup_fail($lang === 'zh' ? '無法儲存兄弟姐妹資料。' : 'Could not save sibling details.');
}

if (!mysqli_commit($link)) {
    mysqli_rollback($link);
    trial_signup_fail($lang === 'zh' ? '註冊失敗，請稍後再試。' : 'Could not create the trial account.');
}

$row = trial_fetch_member($link, $newId);
if ($row) {
    trial_create_session($row);
}

ob_end_clean();
echo json_encode([
    'success' => true,
    'message' => $lang === 'zh' ? '體驗帳戶已建立。' : 'Trial account created.',
    'user_id' => $newId,
    'trial_member_id' => $newId,
    'redirect' => '/trial-dashboard.php',
]);
exit;
