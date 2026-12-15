<?php
/**
 * API: Catch Story Studio gym photo library.
 *
 * GET              – list photos
 * POST action=upload  (multipart file=photo)
 * POST action=delete  JSON { id }
 */

require_once __DIR__ . '/../db_config.php';
require_once __DIR__ . '/../session_manager.php';
require_once __DIR__ . '/../includes/story_studio_helpers.php';

header('Access-Control-Allow-Origin: ' . ($_SERVER['HTTP_ORIGIN'] ?? '*'));
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$admin = storyStudioRequireAdmin();

try {
    if (!$link) {
        throw new Exception('Database connection not available');
    }
    storyStudioEnsureLibraryTable($link);

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => true,
            'photos'  => storyStudioLibraryList($link),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        exit;
    }

    $raw = [];
    $action = $_POST['action'] ?? '';
    if ($action === '' && empty($_FILES['photo']) && empty($_FILES['photos'])) {
        $raw = json_decode((string) file_get_contents('php://input'), true) ?: [];
        $action = $raw['action'] ?? '';
    }

    header('Content-Type: application/json; charset=utf-8');

    if ($action === 'delete' || $action === 'consume') {
        $ids = [];
        $id = (int) ($_POST['id'] ?? ($raw['id'] ?? 0));
        if ($id > 0) {
            $ids[] = $id;
        }
        $extra = $_POST['ids'] ?? ($raw['ids'] ?? []);
        if (is_array($extra)) {
            foreach ($extra as $one) {
                $n = (int) $one;
                if ($n > 0) {
                    $ids[] = $n;
                }
            }
        }
        $ids = array_values(array_unique($ids));
        foreach ($ids as $one) {
            storyStudioLibraryDelete($link, $one);
        }
        echo json_encode([
            'success' => true,
            'photos'  => storyStudioLibraryList($link),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'upload' || !empty($_FILES['photo']) || !empty($_FILES['photos'])) {
        $uploads = storyStudioUploadedFileList();
        if (!$uploads) {
            throw new Exception('No photo uploaded');
        }
        if (count($uploads) > 20) {
            throw new Exception('Upload up to 20 photos at a time');
        }
        $photos = [];
        foreach ($uploads as $file) {
            $photos[] = storyStudioLibraryAdd($link, $file, (int) $admin['id']);
        }
        echo json_encode([
            'success' => true,
            'photo'   => $photos[0],
            'photos'  => $photos,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Unknown action']);
} catch (Exception $e) {
    error_log('story-studio-library: ' . $e->getMessage());
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
