<?php
/**
 * Staff-only: manually send the post-class trial follow-up email (Coach Portal long-press).
 * Automatic follow-up sending in cron/trial_emails.php is disabled.
 *
 * POST JSON { booking_id: int, lang?: 'en'|'zh', resend?: bool }
 * Language defaults to the trial member's sign-up language (trial_members.language).
 * If the follow-up was already sent, returns 409 already_sent unless resend is true.
 * On success, followup_sent_at = now (Taipei) on every row of the party
 * (same trial_member_id + class_id + booking_date, siblings included).
 */

require_once '../db_config.php';
require_once '../includes/staff_api_auth.php';
require_once '../includes/trial_emails.php';
require_once '../includes/trial_booking.php';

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
$bookingId = (int) ($body['booking_id'] ?? 0);
$lang = strtolower(trim((string) ($body['lang'] ?? '')));
$lang = in_array($lang, ['en', 'zh'], true) ? $lang : null;
$resend = in_array(strtolower((string) ($body['resend'] ?? '')), ['1', 'true'], true);

if ($bookingId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'booking_id is required']);
    exit;
}
if (!$link) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database unavailable']);
    exit;
}

$booking = trial_email_load_booking($link, $bookingId);
if (!$booking) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'not_found']);
    exit;
}

$memberId = (int) $booking['trial_member_id'];
$classId = (int) $booking['class_id'];
$date = (string) $booking['booking_date'];

$partyIds = [$bookingId];
$st = mysqli_prepare($link, 'SELECT id FROM trial_bookings WHERE trial_member_id = ? AND class_id = ? AND booking_date = ?');
if ($st) {
    mysqli_stmt_bind_param($st, 'iis', $memberId, $classId, $date);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    while ($r = mysqli_fetch_assoc($res)) {
        $partyIds[] = (int) $r['id'];
    }
    mysqli_stmt_close($st);
}
$partyIds = array_values(array_unique($partyIds));
$idList = implode(',', array_map('intval', $partyIds));

$prevSent = null;
$res = mysqli_query($link, "SELECT MAX(followup_sent_at) AS s FROM trial_bookings WHERE id IN ({$idList})");
if ($res) {
    $prevSent = mysqli_fetch_assoc($res)['s'] ?? null;
    mysqli_free_result($res);
}
if (!empty($prevSent) && !$resend) {
    http_response_code(409);
    echo json_encode(['success' => false, 'message' => 'already_sent', 'followup_sent_at' => $prevSent, 'party_ids' => $partyIds]);
    exit;
}

$email = trim((string) ($booking['email'] ?? ''));
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'no_email']);
    exit;
}

if (!trial_send_followup_email($link, $booking, $lang)) {
    http_response_code(502);
    echo json_encode(['success' => false, 'message' => 'send_failed']);
    exit;
}

$now = trial_now()->format('Y-m-d H:i:s');
$st = mysqli_prepare($link, "UPDATE trial_bookings SET followup_sent_at = ? WHERE id IN ({$idList})");
if ($st) {
    mysqli_stmt_bind_param($st, 's', $now);
    mysqli_stmt_execute($st);
    mysqli_stmt_close($st);
}

$built = trial_build_followup_email($link, $booking, $lang);
echo json_encode([
    'success' => true,
    'booking_id' => $bookingId,
    'party_ids' => $partyIds,
    'followup_sent' => true,
    'followup_sent_at' => $now,
    'resent' => !empty($prevSent),
    'lang' => $built['lang'],
    'email' => $email,
]);
