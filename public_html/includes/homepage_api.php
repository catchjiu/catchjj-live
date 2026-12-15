<?php

declare(strict_types=1);

/**
 * Lightweight JSON endpoints for the marketing homepage (/ and /index-zh.php).
 * Included at the top of both pages; exits before HTML when ?api is set.
 */
if (!isset($_GET['api'])) {
    return;
}

require_once __DIR__ . '/../db_config.php';
header('Content-Type: application/json; charset=utf-8');

if ($_GET['api'] === 'get_plans') {
    $result = $link->query("SELECT id, plan_name, category, price, duration_days, description, description_zh, plan_name_zh, class_pass FROM membership_plans ORDER BY price ASC");
    $plans  = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $plans[] = $row;
        }
    }
    $link->close();
    echo json_encode($plans);
    exit;
}

if ($_GET['api'] === 'get_classes') {
    require_once __DIR__ . '/class_type_helpers.php';
    $hasType = classes_table_has_class_type($link);
    $hasProgram = false;
    if ($pc = $link->query("SHOW COLUMNS FROM classes LIKE 'program'")) {
        $hasProgram = $pc->num_rows > 0;
        $pc->close();
    }
    $cols = 'name, name_zh, day_of_week, start_time, end_time, is_active, age';
    if ($hasProgram) {
        $cols .= ', program';
    }
    if ($hasType) {
        $cols .= ', class_type';
    }
    $result  = $link->query("SELECT {$cols} FROM classes WHERE is_active = 1");
    $classes = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $row['start_time'] = date('H:i', strtotime($row['start_time']));
            $row['end_time']   = date('H:i', strtotime($row['end_time']));
            $program = (string) ($row['program'] ?? 'adult');
            if ($hasType && !empty($row['class_type'])) {
                $row['class_type'] = class_type_normalize((string) $row['class_type']);
            } else {
                $row['class_type'] = class_type_infer_from_name((string) $row['name'], $program, (string) ($row['name_zh'] ?? ''));
            }
            if (!$hasProgram) {
                $row['program'] = 'adult';
            }
            $classes[] = $row;
        }
    }
    $link->close();
    echo json_encode($classes);
    exit;
}

http_response_code(404);
echo json_encode(['error' => 'Unknown endpoint']);
exit;
