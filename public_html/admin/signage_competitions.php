<?php
/**
 * Sign page API — Upcoming Competitions (read-only, no auth)
 * Returns active competitions ordered by start_date ASC.
 */

require_once '../db_config.php';

header('Content-Type: application/json');
header('Cache-Control: public, max-age=120'); // 2-minute browser cache

if (!$link) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB unavailable']);
    exit;
}

$sql = "SELECT id, name, start_date, end_date, signup_url, description, poster_image
        FROM upcoming_competitions
        WHERE is_active = 1
        ORDER BY start_date ASC";

$result = mysqli_query($link, $sql);
$comps  = [];

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $comps[] = [
            'id'          => (int) $row['id'],
            'name'        => $row['name'],
            'start_date'  => $row['start_date'],
            'end_date'    => $row['end_date'],
            'signup_url'  => $row['signup_url'] ?? null,
            'description' => $row['description'] ?? null,
            'poster_image'=> $row['poster_image'] ?? null,
        ];
    }
    mysqli_free_result($result);
}

echo json_encode(['success' => true, 'competitions' => $comps], JSON_UNESCAPED_UNICODE);
