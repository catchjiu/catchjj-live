<?php
/**
 * API: Catch Story Studio timetable (website class schedule).
 */

require_once __DIR__ . '/../db_config.php';
require_once __DIR__ . '/../session_manager.php';
require_once __DIR__ . '/../includes/story_studio_helpers.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: ' . ($_SERVER['HTTP_ORIGIN'] ?? '*'));
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

storyStudioRequireAdmin();

try {
    if (!$link) {
        throw new Exception('Database connection not available');
    }

    $monday = storyStudioWeekMonday();
    $sunday = (clone $monday)->modify('+6 days');

    echo json_encode([
        'success'     => true,
        'week_start'  => $monday->format('Y-m-d'),
        'week_end'    => $sunday->format('Y-m-d'),
        'week_label'  => 'Week of ' . $monday->format('j M Y') . ' · 12:00',
        'default_day' => 'monday',
        'schedule'    => storyStudioPosterSchedule($link),
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    error_log('story-studio-schedule: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not load schedule']);
}
