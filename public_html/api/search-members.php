<?php
/**
 * Search current roster members by name or nickname (for class schedule / coach tools).
 * GET ?q=   — min 2 characters
 */
require_once '../db_config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    if (!$link) {
        throw new Exception('Database connection not available');
    }

    $q = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
    if (mb_strlen($q) < 2) {
        echo json_encode(['success' => true, 'members' => []]);
        exit;
    }

    $limit = isset($_GET['limit']) ? min(40, max(1, (int)$_GET['limit'])) : 25;
    $like    = '%' . $q . '%';

    $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') .
        '://' . $_SERVER['HTTP_HOST'];

    $sql = "
        SELECT
            u.id,
            u.first_name,
            u.last_name,
            u.chinese_name,
            u.nickname,
            u.profile_picture_url,
            u.belt_color,
            CONCAT(u.first_name, ' ', u.last_name) AS display_name
        FROM users u
        WHERE u.role IN ('member', 'student')
          AND (
              u.first_name LIKE ?
              OR u.last_name LIKE ?
              OR u.chinese_name LIKE ?
              OR CONCAT(u.first_name, ' ', u.last_name) LIKE ?
              OR u.nickname LIKE ?
          )
        ORDER BY u.first_name, u.last_name
        LIMIT {$limit}
    ";

    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, 'sssss', $like, $like, $like, $like, $like);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $members = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $imageUrl = 'https://placehold.co/100x100/e2e8f0/333333?text=' .
            urlencode(mb_substr($row['display_name'], 0, 1));
        if (!empty($row['profile_picture_url'])) {
            if (strpos($row['profile_picture_url'], 'http') === 0) {
                $imageUrl = $row['profile_picture_url'];
            } else {
                $imageUrl = $baseUrl . '/' . ltrim($row['profile_picture_url'], '/');
            }
        }
        $row['profile_picture_url'] = $imageUrl;
        $members[]                  = $row;
    }
    mysqli_stmt_close($stmt);

    echo json_encode(['success' => true, 'members' => $members]);
} catch (Exception $e) {
    error_log('search-members.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Search failed']);
}
