<?php
/**
 * JSON API for 1-to-1 pack booking (client + admin actions).
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/db_config.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/lang.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    oto_json(['ok' => false, 'message' => 'Method not allowed.'], 405);
}

$action = (string) ($_POST['action'] ?? '');
$lang = oto_resolve_lang();

switch ($action) {
    case 'book':
        oto_require_member(true);
        $result = oto_book_slot(
            $link,
            oto_current_user_id(),
            (string) ($_POST['booking_date'] ?? ''),
            (string) ($_POST['start_time'] ?? ''),
            (string) ($_POST['client_goal'] ?? '')
        );
        oto_json($result, $result['ok'] ? 200 : 400);

    case 'cancel':
        oto_require_member(true);
        $result = oto_cancel_booking(
            $link,
            (int) ($_POST['booking_id'] ?? 0),
            oto_current_user_id(),
            false
        );
        oto_json($result, $result['ok'] ? 200 : 400);

    case 'week':
        oto_require_member(true);
        $monday = oto_week_monday((string) ($_POST['week_start'] ?? date('Y-m-d')));
        $bookings = oto_get_week_bookings($link, $monday);
        $pack = oto_get_active_pack($link, oto_current_user_id());
        $uid = oto_current_user_id();
        $mine = [];
        $taken = [];
        foreach ($bookings as $b) {
            $key = $b['booking_date'] . '|' . $b['start_time'];
            if ((int) $b['user_id'] === $uid) {
                $mine[$key] = [
                    'id' => (int) $b['id'],
                    'status' => $b['status'],
                ];
            } else {
                $taken[$key] = true;
            }
        }
        oto_json([
            'ok' => true,
            'week_start' => $monday,
            'days' => oto_week_days($monday),
            'hours' => oto_slot_hours(),
            'mine' => $mine,
            'taken' => array_keys($taken),
            'pack' => $pack ? [
                'classes_remaining' => (int) $pack['classes_remaining'],
                'expires_at' => $pack['expires_at'],
                'pack_size' => (int) $pack['pack_size'],
                'bookable' => oto_pack_is_bookable($pack),
            ] : null,
        ]);

    case 'search_members':
        oto_require_admin(true);
        $rows = oto_search_members($link, (string) ($_POST['q'] ?? ''));
        oto_json(['ok' => true, 'members' => $rows]);

    case 'assign_pack':
        oto_require_admin(true);
        $notes = trim((string) ($_POST['notes'] ?? ''));
        $result = oto_assign_pack(
            $link,
            (int) ($_POST['user_id'] ?? 0),
            (int) ($_POST['pack_size'] ?? 0),
            (string) ($_POST['payment_method'] ?? 'cash'),
            $notes !== '' ? $notes : null,
            oto_current_user_id()
        );
        oto_json($result, $result['ok'] ? 200 : 400);

    case 'update_client':
        oto_require_admin(true);
        $remaining = isset($_POST['classes_remaining']) && $_POST['classes_remaining'] !== ''
            ? (int) $_POST['classes_remaining']
            : null;
        $expires = isset($_POST['expires_at']) && $_POST['expires_at'] !== ''
            ? (string) $_POST['expires_at']
            : null;
        $active = isset($_POST['is_active']) && $_POST['is_active'] !== ''
            ? (int) $_POST['is_active']
            : null;
        $result = oto_update_client(
            $link,
            (int) ($_POST['client_id'] ?? 0),
            $remaining,
            $expires,
            $active
        );
        oto_json($result, $result['ok'] ? 200 : 400);

    case 'list_clients':
        oto_require_admin(true);
        oto_json(['ok' => true, 'clients' => oto_list_active_clients($link)]);

    case 'list_bookings':
        oto_require_admin(true);
        $filter = (string) ($_POST['status'] ?? 'pending');
        oto_json(['ok' => true, 'bookings' => oto_list_bookings($link, $filter)]);

    case 'resolve_booking':
        oto_require_admin(true);
        $decision = (string) ($_POST['decision'] ?? '');
        if ($decision === 'approve') {
            $decision = 'confirmed';
        }
        if ($decision === 'reject') {
            $decision = 'rejected';
        }
        $result = oto_resolve_booking(
            $link,
            (int) ($_POST['booking_id'] ?? 0),
            $decision,
            oto_current_user_id()
        );
        oto_json($result, $result['ok'] ? 200 : 400);

    case 'admin_cancel':
        oto_require_admin(true);
        $result = oto_cancel_booking(
            $link,
            (int) ($_POST['booking_id'] ?? 0),
            oto_current_user_id(),
            true
        );
        oto_json($result, $result['ok'] ? 200 : 400);

    case 'get_class':
        $booking_id = (int) ($_POST['booking_id'] ?? 0);
        $is_admin = hasAdminAccess(['admin', 'coach']);
        if (!$is_admin) {
            oto_require_member(true);
        }
        $booking = oto_get_booking($link, $booking_id);
        if (!$booking || !oto_can_view_booking($booking, oto_current_user_id(), $is_admin)) {
            oto_json(['ok' => false, 'message' => 'Not found.'], 404);
        }
        oto_json([
            'ok' => true,
            'booking' => $booking,
            'videos' => oto_list_videos($link, $booking_id),
            'messages' => oto_list_messages($link, $booking_id),
            'is_admin' => $is_admin,
        ]);

    case 'save_class':
        $booking_id = (int) ($_POST['booking_id'] ?? 0);
        $is_admin = hasAdminAccess(['admin', 'coach']);
        if (!$is_admin) {
            oto_require_member(true);
        }
        $booking = oto_get_booking($link, $booking_id);
        if (!$booking || !oto_can_view_booking($booking, oto_current_user_id(), $is_admin)) {
            oto_json(['ok' => false, 'message' => 'Not found.'], 404);
        }
        $result = oto_update_booking_fields(
            $link,
            $booking_id,
            $is_admin ? (string) ($_POST['admin_notes'] ?? '') : null,
            array_key_exists('class_breakdown', $_POST) ? (string) $_POST['class_breakdown'] : null,
            !$is_admin && array_key_exists('client_goal', $_POST) ? (string) $_POST['client_goal'] : null,
            $is_admin,
            oto_current_user_id()
        );
        oto_json($result, $result['ok'] ? 200 : 400);

    case 'add_video':
        oto_require_admin(true);
        $booking_id = (int) ($_POST['booking_id'] ?? 0);
        $booking = oto_get_booking($link, $booking_id);
        if (!$booking) {
            oto_json(['ok' => false, 'message' => 'Booking not found.'], 404);
        }
        $result = oto_add_video(
            $link,
            $booking_id,
            (string) ($_POST['youtube_url'] ?? ''),
            (string) ($_POST['phase'] ?? 'before'),
            (string) ($_POST['label'] ?? ''),
            oto_current_user_id()
        );
        oto_json($result, $result['ok'] ? 200 : 400);

    case 'delete_video':
        oto_require_admin(true);
        $result = oto_delete_video($link, (int) ($_POST['video_id'] ?? 0));
        oto_json($result, $result['ok'] ? 200 : 400);

    case 'add_message':
        $booking_id = (int) ($_POST['booking_id'] ?? 0);
        $is_admin = hasAdminAccess(['admin', 'coach']);
        if (!$is_admin) {
            oto_require_member(true);
        }
        $booking = oto_get_booking($link, $booking_id);
        if (!$booking || !oto_can_view_booking($booking, oto_current_user_id(), $is_admin)) {
            oto_json(['ok' => false, 'message' => 'Not found.'], 404);
        }
        $result = oto_add_message(
            $link,
            $booking_id,
            oto_current_user_id(),
            (string) ($_POST['body'] ?? '')
        );
        if ($result['ok']) {
            $result['messages'] = oto_list_messages($link, $booking_id);
        }
        oto_json($result, $result['ok'] ? 200 : 400);

    default:
        oto_json(['ok' => false, 'message' => 'Unknown action.'], 400);
}
