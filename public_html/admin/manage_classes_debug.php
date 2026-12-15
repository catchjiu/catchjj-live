<?php
/**
 * One-time diagnostic for blank manage_classes.php — delete after fixing.
 */
ini_set('display_errors', '1');
error_reporting(E_ALL);
header('Content-Type: text/html; charset=utf-8');

echo '<pre style="font:14px/1.4 monospace;padding:1rem;">';
echo "PHP " . PHP_VERSION . "\n\n";

$steps = [
    'db_config' => dirname(__DIR__) . '/db_config.php',
    'class_type_lib' => __DIR__ . '/class_type_lib.php',
    'class_type_helpers' => dirname(__DIR__) . '/includes/class_type_helpers.php',
    'manage_classes' => __DIR__ . '/manage_classes.php',
];

foreach ($steps as $label => $path) {
    echo $label . ': ' . ($path) . ' => ' . (is_file($path) ? 'FOUND' : 'MISSING') . "\n";
}

echo "\n--- Loading db_config ---\n";
require_once dirname(__DIR__) . '/db_config.php';
echo "DB link: " . (isset($link) && $link ? 'OK' : 'FAIL') . "\n";

echo "\n--- Loading class_type_lib ---\n";
require_once __DIR__ . '/class_type_lib.php';
echo "class_type_definitions: " . (function_exists('class_type_definitions') ? 'OK' : 'FAIL') . "\n";

echo "\n--- class_type column ---\n";
if (isset($link) && $link) {
    echo classes_table_has_class_type($link) ? "class_type column exists\n" : "class_type column MISSING\n";

    $sql = "SELECT id, name, class_type FROM classes LIMIT 3";
    if ($res = mysqli_query($link, $sql)) {
        while ($row = mysqli_fetch_assoc($res)) {
            echo json_encode($row) . "\n";
        }
        mysqli_free_result($res);
    } else {
        echo "Query error: " . mysqli_error($link) . "\n";
    }
}

echo "\n--- Session (optional) ---\n";
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
echo 'admin_loggedin: ' . (isset($_SESSION['admin_loggedin']) ? var_export($_SESSION['admin_loggedin'], true) : 'not set') . "\n";
echo 'role: ' . (isset($_SESSION['role']) ? $_SESSION['role'] : 'not set') . "\n";

echo "\nDone. If this page looks fine, upload class_type_lib.php + updated manage_classes.php\n";
echo '</pre>';
