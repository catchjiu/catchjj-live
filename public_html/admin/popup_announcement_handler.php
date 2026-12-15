<?php
ini_set('display_errors', 0);
error_reporting(0);

require_once "../db_config.php";
require_once "../includes/popup_announcement_helpers.php";
session_start();

if (!isset($_SESSION["admin_loggedin"]) || $_SESSION["admin_loggedin"] !== true || !in_array($_SESSION["role"], ['admin', 'coach'])) {
    if (isset($_POST['action'])) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
        exit;
    }
    header("location: " . app_path('/admin/admin_login.php'));
    exit;
}

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$action = $_POST['action'] ?? '';

if ($action === 'upload_image') {
    $upload_dir = __DIR__ . '/../uploads/popup_images/';
    $relative_dir = 'uploads/popup_images/';

    if (!is_dir($upload_dir) && !mkdir($upload_dir, 0775, true)) {
        echo json_encode(['success' => false, 'message' => 'Failed to create upload directory.']);
        exit;
    }

    if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'message' => 'No file uploaded.']);
        exit;
    }

    $file_info = pathinfo($_FILES['image']['name']);
    $ext = strtolower($file_info['extension'] ?? '');
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($ext, $allowed, true)) {
        echo json_encode(['success' => false, 'message' => 'Invalid image type.']);
        exit;
    }

    $new_file_name = bin2hex(random_bytes(16)) . '.' . $ext;
    if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $new_file_name)) {
        echo json_encode(['success' => true, 'url' => $relative_dir . $new_file_name]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to save uploaded file.']);
    }
    exit;
}

ensurePopupAnnouncementTables($link);

function popupField($key, $default = '') {
    return trim($_POST[$key] ?? $default);
}

function popupNullableDatetime($key) {
    $val = trim($_POST[$key] ?? '');
    return $val !== '' ? $val : null;
}

switch ($action) {
    case 'create':
    case 'update':
        $id = (int)($_POST['id'] ?? 0);
        $name = popupField('name');
        if ($name === '') {
            echo json_encode(['success' => false, 'message' => 'Internal name is required.']);
            exit;
        }

        $data = [
            'name' => $name,
            'title_en' => popupField('title_en'),
            'title_zh' => popupField('title_zh'),
            'content_en' => $_POST['content_en'] ?? '',
            'content_zh' => $_POST['content_zh'] ?? '',
            'icon' => popupField('icon') ?: null,
            'image_url' => popupField('image_url') ?: null,
            'badge_en' => popupField('badge_en') ?: null,
            'badge_zh' => popupField('badge_zh') ?: null,
            'btn_secondary_en' => popupField('btn_secondary_en', 'Not interested'),
            'btn_secondary_zh' => popupField('btn_secondary_zh', '不感興趣'),
            'btn_primary_en' => popupField('btn_primary_en', 'Remind me later'),
            'btn_primary_zh' => popupField('btn_primary_zh', '稍後提醒我'),
            'btn_primary_url' => popupField('btn_primary_url') ?: null,
            'target_audience' => popupField('target_audience', 'all_members'),
            'show_frequency' => popupField('show_frequency', 'once_per_login'),
            'priority' => (int)($_POST['priority'] ?? 0),
            'starts_at' => popupNullableDatetime('starts_at'),
            'ends_at' => popupNullableDatetime('ends_at'),
            'is_active' => isset($_POST['is_active']) && $_POST['is_active'] === '1' ? 1 : 0,
        ];

        $allowed_audiences = ['all_members', 'expiry_7d', 'expiry_3d', 'low_class_credits'];
        if (!in_array($data['target_audience'], $allowed_audiences, true)) {
            $data['target_audience'] = 'all_members';
        }

        $allowed_frequencies = ['once_per_login', 'every_visit'];
        if (!in_array($data['show_frequency'], $allowed_frequencies, true)) {
            $data['show_frequency'] = 'once_per_login';
        }

        if ($action === 'create') {
            $sql = "INSERT INTO popup_announcements
                (name, title_en, title_zh, content_en, content_zh, icon, image_url,
                 badge_en, badge_zh, btn_secondary_en, btn_secondary_zh, btn_primary_en, btn_primary_zh, btn_primary_url,
                 target_audience, show_frequency, priority, starts_at, ends_at, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($link, $sql);
            mysqli_stmt_bind_param(
                $stmt,
                'ssssssssssssssssissi',
                $data['name'], $data['title_en'], $data['title_zh'], $data['content_en'], $data['content_zh'],
                $data['icon'], $data['image_url'], $data['badge_en'], $data['badge_zh'],
                $data['btn_secondary_en'], $data['btn_secondary_zh'], $data['btn_primary_en'], $data['btn_primary_zh'], $data['btn_primary_url'],
                $data['target_audience'], $data['show_frequency'], $data['priority'],
                $data['starts_at'], $data['ends_at'], $data['is_active']
            );
        } else {
            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid popup ID.']);
                exit;
            }
            $sql = "UPDATE popup_announcements SET
                name = ?, title_en = ?, title_zh = ?, content_en = ?, content_zh = ?,
                icon = ?, image_url = ?, badge_en = ?, badge_zh = ?,
                btn_secondary_en = ?, btn_secondary_zh = ?, btn_primary_en = ?, btn_primary_zh = ?, btn_primary_url = ?,
                target_audience = ?, show_frequency = ?, priority = ?, starts_at = ?, ends_at = ?, is_active = ?
                WHERE id = ?";
            $stmt = mysqli_prepare($link, $sql);
            mysqli_stmt_bind_param(
                $stmt,
                'ssssssssssssssssissii',
                $data['name'], $data['title_en'], $data['title_zh'], $data['content_en'], $data['content_zh'],
                $data['icon'], $data['image_url'], $data['badge_en'], $data['badge_zh'],
                $data['btn_secondary_en'], $data['btn_secondary_zh'], $data['btn_primary_en'], $data['btn_primary_zh'], $data['btn_primary_url'],
                $data['target_audience'], $data['show_frequency'], $data['priority'],
                $data['starts_at'], $data['ends_at'], $data['is_active'], $id
            );
        }

        if (!$stmt || !mysqli_stmt_execute($stmt)) {
            echo json_encode(['success' => false, 'message' => 'Database error saving popup.']);
            exit;
        }
        mysqli_stmt_close($stmt);

        echo json_encode(['success' => true, 'message' => $action === 'create' ? 'Popup created.' : 'Popup updated.']);
        exit;

    case 'delete':
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid popup ID.']);
            exit;
        }
        $stmt = mysqli_prepare($link, "DELETE FROM popup_announcements WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        echo json_encode(['success' => $ok, 'message' => $ok ? 'Popup deleted.' : 'Could not delete popup.']);
        exit;

    case 'toggle_active':
        $id = (int)($_POST['id'] ?? 0);
        $is_active = (int)($_POST['is_active'] ?? 0);
        $stmt = mysqli_prepare($link, "UPDATE popup_announcements SET is_active = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'ii', $is_active, $id);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        echo json_encode(['success' => $ok]);
        exit;

    case 'get':
        $id = (int)($_POST['id'] ?? 0);
        $popup = getPopupAnnouncementById($link, $id);
        if (!$popup) {
            echo json_encode(['success' => false, 'message' => 'Popup not found.']);
            exit;
        }
        echo json_encode(['success' => true, 'popup' => $popup]);
        exit;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
        exit;
}
