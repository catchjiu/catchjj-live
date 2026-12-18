<?php
/**
 * Staff-only: toggle "Don't send follow-up" for a trial booking's post-class email.
 *
 * POST JSON { booking_id: int, skip: 0|1 }
 * Applies to the whole party (same trial_member_id + class_id + booking_date,
 * siblings included). Re-enabling is refused once the follow-up was sent.
 */

require_once '../db_config.php';
require_once '../includes/staff_api_auth.php';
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
if ($bookingId <= 0 || !array_key_exists('skip', $body)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'booking_id and skip are required']);
    exit;
}
$skip = in_array((string) $body['skip'], ['1', 'true'], true);

if (!$link) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database unavailable']);
    exit;
}

$result = trial_set_party_followup_skip($link, $bookingId, $skip);
if (!$result['ok']) {
    $err = (string) ($result['error'] ?? 'db');
    http_response_code($err === 'not_found' ? 404 : ($err === 'already_sent' ? 409 : 500));
    echo json_encode(['success' => false, 'message' => $err, 'followup_sent' => $result['followup_sent']]);
    exit;
}

echo json_encode([
    'success' => true,
    'booking_id' => $bookingId,
    'skip_followup' => $result['skip_followup'],
    'followup_sent' => $result['followup_sent'],
    'party_ids' => $result['party_ids'],
]);
