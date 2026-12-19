<?php
/**
 * Staff-only: manually send the "New sign-up email" (welcome) to a regular member
 * (Coach Portal long-press on a member row).
 *
 * POST JSON { user_id: int, lang?: 'en'|'zh', resend?: bool }
 * If already sent, returns 409 already_sent unless resend is true.
 * On success users.welcome_email_sent_at = now (Taipei).
 */

require_once '../db_config.php';
require_once '../includes/staff_api_auth.php';
require_once '../includes/member_welcome_email.php';

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

staff_api_require_staff();

$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) {
    $body = $_POST;
}
$userId = (int) ($body['user_id'] ?? 0);
$lang = strtolower(trim((string) ($body['lang'] ?? '')));
$lang = in_array($lang, ['en', 'zh'], true) ? $lang : null;
$resend = in_array(strtolower((string) ($body['resend'] ?? '')), ['1', 'true'], true);

if ($userId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'user_id is required']);
    exit;
}
if (!$link) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database unavailable']);
    exit;
}
if (!member_welcome_column_exists($link)) {
    http_response_code(503);
    echo json_encode(['success' => false, 'message' => 'not_migrated']);
    exit;
}

$u = member_welcome_load_user($link, $userId);
if (!$u) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'not_found']);
    exit;
}
$prevSent = $u['welcome_email_sent_at'] ?? null;
if (!empty($prevSent) && !$resend) {
    http_response_code(409);
    echo json_encode(['success' => false, 'message' => 'already_sent', 'welcome_email_sent_at' => $prevSent]);
    exit;
}
$email = trim((string) ($u['email'] ?? ''));
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'no_email']);
    exit;
}

if (!member_send_welcome_email($link, $u, $lang)) {
    http_response_code(502);
    echo json_encode(['success' => false, 'message' => 'send_failed']);
    exit;
}

$now = trial_now()->format('Y-m-d H:i:s');
$st = mysqli_prepare($link, 'UPDATE users SET welcome_email_sent_at = ? WHERE id = ?');
if ($st) {
    mysqli_stmt_bind_param($st, 'si', $now, $userId);
    mysqli_stmt_execute($st);
    mysqli_stmt_close($st);
}
$built = member_build_welcome_email($link, $u, $lang);
echo json_encode([
    'success' => true,
    'user_id' => $userId,
    'welcome_email_sent_at' => $now,
    'resent' => !empty($prevSent),
    'lang' => $built['lang'],
    'category' => $built['category'],
    'email' => $email,
]);
