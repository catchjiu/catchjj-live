<?php
// Test script to check upload configuration
header('Content-Type: application/json');

echo json_encode([
    'success' => true,
    'data' => [
        'upload_max_filesize' => ini_get('upload_max_filesize'),
        'post_max_size' => ini_get('post_max_size'),
        'max_execution_time' => ini_get('max_execution_time'),
        'memory_limit' => ini_get('memory_limit'),
        'upload_dir_exists' => is_dir('../uploads/profile_pictures/'),
        'upload_dir_writable' => is_writable('../uploads/profile_pictures/') || is_writable('../uploads/'),
        'temp_dir_writable' => is_writable(sys_get_temp_dir()),
        'php_version' => PHP_VERSION
    ]
]);
?>
