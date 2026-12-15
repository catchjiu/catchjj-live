<?php
/**
 * Staff events and sign-ups (seminars from events.php).
 *
 * GET
 *   (none)     – all events with registration counts
 *   event_id   – one event plus its sign-ups
 *
 * POST JSON
 *   action: mark_paid
 *   registration_id
 */

require_once __DIR__ . '/../db_config.php';
require_once __DIR__ . '/../session_manager.php';
require_once __DIR__ . '/../includes/event_registration_helpers.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

ensureSessionStarted();

$role = $_SESSION['role'] ?? '';
$isStaff = !empty($_SESSION['admin_loggedin'])
    && $_SESSION['admin_loggedin'] === true
    && in_array($role, ['admin', 'coach'], true);

if (!$isStaff) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

function staffEventsBaseUrl()
{
    $https = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on';
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}

function staffEventSummary(array $row)
{
    $capacity = (int) ($row['capacity'] ?? 0);
    $registered = (int) ($row['registration_count'] ?? 0);
    $paid = (int) ($row['paid_count'] ?? 0);

    return [
        'id' => (int) $row['id'],
        'title' => $row['title'] ?? '',
        'title_zh' => $row['title_zh'] ?? '',
        'description' => $row['description'] ?? '',
        'description_zh' => $row['description_zh'] ?? '',
        'event_date' => $row['event_date'] ?? '',
        'event_time' => $row['event_time'] ?? '',
        'price' => (float) ($row['price'] ?? 0),
        'capacity' => $capacity,
        'image_url' => $row['image_url'] ?? '',
        'is_active' => (int) ($row['is_active'] ?? 0),
        'registration_count' => $registered,
        'paid_count' => $paid,
        'unpaid_count' => max(0, $registered - $paid),
        'spots_left' => max(0, $capacity - $registered),
    ];
}

function staffEventsListSql($eventId = 0)
{
    $sql = "SELECT e.id, e.title, e.title_zh, e.description, e.description_zh,
                   e.event_date, e.event_time, e.price, e.capacity, e.image_url, e.is_active,
                   (SELECT COUNT(*) FROM event_registrations er WHERE er.event_id = e.id) AS registration_count,
                   (SELECT COUNT(*) FROM event_registrations er WHERE er.event_id = e.id AND er.payment_status = 'paid') AS paid_count
            FROM events e";
    if ($eventId > 0) {
        $sql .= ' WHERE e.id = ?';
    }
    $sql .= ' ORDER BY e.event_date DESC, e.event_time DESC';
    return $sql;
}

function staffFetchEvents($link, $eventId = 0)
{
    $sql = staffEventsListSql($eventId);
    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        throw new Exception('Could not load events');
    }
    if ($eventId > 0) {
        mysqli_stmt_bind_param($stmt, 'i', $eventId);
    }
    if (!mysqli_stmt_execute($stmt)) {
        $err = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new Exception($err ?: 'Could not load events');
    }
    $result = mysqli_stmt_get_result($stmt);
    $rows = [];
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = staffEventSummary($row);
        }
    }
    mysqli_stmt_close($stmt);
    return $rows;
}

function staffProfilePicture($row, $baseUrl)
{
    $pic = trim((string) ($row['profile_picture_url'] ?? ''));
    $first = (string) ($row['first_name'] ?? '');
    $last = (string) ($row['last_name'] ?? '');
    if ($pic !== '') {
        if (strpos($pic, 'http') !== 0) {
            $pic = $baseUrl . '/' . ltrim($pic, '/');
        }
        return $pic;
    }
    $i1 = function_exists('mb_substr') ? mb_substr($first, 0, 1) : substr($first, 0, 1);
    $i2 = function_exists('mb_substr') ? mb_substr($last, 0, 1) : substr($last, 0, 1);
    $raw = $i1 . $i2;
    $initials = urlencode(function_exists('mb_strtoupper') ? mb_strtoupper($raw) : strtoupper($raw));
    if ($initials === '') {
        $initials = 'G';
    }
    return "https://placehold.co/80x80/1a1a2e/6b6b8a?text={$initials}";
}

function staffFetchRegistrations($link, $eventId, $baseUrl)
{
    $sql = "SELECT er.id AS registration_id, er.payment_status, er.payment_method, er.last_five,
                   er.payment_submitted_at, er.registration_date, er.user_id,
                   u.first_name, u.last_name, u.profile_picture_url, u.belt_color,
                   er.guest_english_name, er.guest_chinese_name, er.guest_email,
                   er.guest_line_id, er.guest_gym_name, er.guest_phone
            FROM event_registrations er
            LEFT JOIN users u ON er.user_id = u.id
            WHERE er.event_id = ?
            ORDER BY er.registration_date DESC, er.id DESC";
    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        throw new Exception('Could not load sign-ups');
    }
    mysqli_stmt_bind_param($stmt, 'i', $eventId);
    if (!mysqli_stmt_execute($stmt)) {
        $err = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new Exception($err ?: 'Could not load sign-ups');
    }
    $result = mysqli_stmt_get_result($stmt);
    $rows = [];
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $isMember = !empty($row['user_id']);
            $first = trim((string) ($row['first_name'] ?? ''));
            $last = trim((string) ($row['last_name'] ?? ''));
            $guestEn = trim((string) ($row['guest_english_name'] ?? ''));
            $guestZh = trim((string) ($row['guest_chinese_name'] ?? ''));
            if ($isMember) {
                $display = trim($first . ' ' . $last);
                if ($display === '') {
                    $display = 'Member #' . (int) $row['user_id'];
                }
            } else {
                $display = $guestEn;
                if ($guestZh !== '') {
                    $display = $display !== '' ? ($display . ' / ' . $guestZh) : $guestZh;
                }
                if ($display === '') {
                    $display = 'Guest';
                }
            }
            $rows[] = [
                'id' => (int) $row['registration_id'],
                'user_id' => $isMember ? (int) $row['user_id'] : null,
                'registration_type' => $isMember ? 'member' : 'guest',
                'display_name' => $display,
                'first_name' => $isMember ? $first : $guestEn,
                'last_name' => $isMember ? $last : '',
                'profile_picture_url' => $isMember ? staffProfilePicture($row, $baseUrl) : null,
                'belt_color' => $isMember ? ($row['belt_color'] ?? 'white') : null,
                'payment_status' => $row['payment_status'] ?: 'unpaid',
                'payment_method' => $row['payment_method'] ?? '',
                'last_five' => $row['last_five'] ?? '',
                'payment_submitted_at' => $row['payment_submitted_at'] ?? null,
                'registration_date' => $row['registration_date'] ?? null,
                'guest_email' => $row['guest_email'] ?? '',
                'guest_line_id' => $row['guest_line_id'] ?? '',
                'guest_gym_name' => $row['guest_gym_name'] ?? '',
                'guest_phone' => $row['guest_phone'] ?? '',
            ];
        }
    }
    mysqli_stmt_close($stmt);
    return $rows;
}

try {
    if (!$link) {
        throw new Exception('Database connection not available');
    }

    ensureEventRegistrationPaymentColumns($link);

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $eventId = (int) ($_GET['event_id'] ?? 0);
        if ($eventId > 0) {
            $events = staffFetchEvents($link, $eventId);
            if (!$events) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Event not found']);
                exit;
            }
            echo json_encode([
                'success' => true,
                'event' => $events[0],
                'registrations' => staffFetchRegistrations($link, $eventId, staffEventsBaseUrl()),
            ]);
            exit;
        }

        echo json_encode([
            'success' => true,
            'events' => staffFetchEvents($link),
        ]);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        $input = $_POST;
    }

    $action = trim((string) ($input['action'] ?? ''));
    if ($action !== 'mark_paid') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Unknown action']);
        exit;
    }

    $registrationId = (int) ($input['registration_id'] ?? 0);
    if ($registrationId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid registration']);
        exit;
    }

    $lookup = mysqli_prepare($link, 'SELECT id, event_id, payment_status FROM event_registrations WHERE id = ?');
    mysqli_stmt_bind_param($lookup, 'i', $registrationId);
    mysqli_stmt_execute($lookup);
    $found = null;
    $lookupResult = mysqli_stmt_get_result($lookup);
    if ($lookupResult) {
        $found = mysqli_fetch_assoc($lookupResult);
    }
    mysqli_stmt_close($lookup);

    if (!$found) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Registration not found']);
        exit;
    }

    if (($found['payment_status'] ?? '') !== 'paid') {
        $update = mysqli_prepare($link, "UPDATE event_registrations SET payment_status = 'paid' WHERE id = ?");
        mysqli_stmt_bind_param($update, 'i', $registrationId);
        if (!mysqli_stmt_execute($update)) {
            $err = mysqli_stmt_error($update);
            mysqli_stmt_close($update);
            throw new Exception($err ?: 'Could not update payment');
        }
        mysqli_stmt_close($update);
    }

    $eventId = (int) $found['event_id'];
    $events = staffFetchEvents($link, $eventId);
    echo json_encode([
        'success' => true,
        'message' => 'Payment marked as paid',
        'event' => $events[0] ?? null,
        'registrations' => staffFetchRegistrations($link, $eventId, staffEventsBaseUrl()),
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
