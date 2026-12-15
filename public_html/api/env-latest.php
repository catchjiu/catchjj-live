<?php
/**
 * Public read of the mat room sensor for the signage TV and front-desk dashboard.
 *   GET ?hours=24 (default 24, 0 = latest only, max 168)
 *   -> {latest:{recorded_at,temp_c,humidity,heat_index_c,rssi,age_s}|null, stale:bool, history:[{t,temp_c,humidity,heat_index_c}]}
 */
require_once __DIR__ . '/../includes/env_helpers.php';
require_once __DIR__ . '/../db_config.php';
date_default_timezone_set('Asia/Taipei');
if (function_exists('mysqli_report')) mysqli_report(MYSQLI_REPORT_OFF);
header('Access-Control-Allow-Origin: *');

if (empty($link) || !($link instanceof mysqli)) env_json(['latest' => null, 'stale' => true, 'history' => []], 500);

$hours = isset($_GET['hours']) ? max(0, min(168, (int) $_GET['hours'])) : 24;

$latest = null;
$res = @mysqli_query($link, 'SELECT recorded_at, temp_c, humidity, heat_index_c, rssi FROM env_readings ORDER BY recorded_at DESC LIMIT 1');
if ($res && ($r = mysqli_fetch_assoc($res))) {
    $age = time() - strtotime($r['recorded_at']);
    $latest = [
        'recorded_at'  => $r['recorded_at'],
        'temp_c'       => (float) $r['temp_c'],
        'humidity'     => (float) $r['humidity'],
        'heat_index_c' => $r['heat_index_c'] === null ? null : (float) $r['heat_index_c'],
        'rssi'         => $r['rssi'] === null ? null : (int) $r['rssi'],
        'age_s'        => $age,
    ];
}

$history = [];
if ($hours > 0) {
    $from = date('Y-m-d H:i:s', time() - $hours * 3600);
    $st = mysqli_prepare($link, 'SELECT recorded_at, temp_c, humidity, heat_index_c FROM env_readings WHERE recorded_at >= ? ORDER BY recorded_at ASC');
    if ($st) {
        mysqli_stmt_bind_param($st, 's', $from);
        mysqli_stmt_execute($st);
        $rs = mysqli_stmt_get_result($st);
        while ($rs && ($r = mysqli_fetch_assoc($rs))) {
            $history[] = ['t' => $r['recorded_at'], 'temp_c' => (float) $r['temp_c'], 'humidity' => (float) $r['humidity'],
                          'heat_index_c' => $r['heat_index_c'] === null ? null : (float) $r['heat_index_c']];
        }
        mysqli_stmt_close($st);
    }
}

env_json([
    'latest'  => $latest,
    'stale'   => $latest === null || $latest['age_s'] > ENV_STALE_AFTER_S,
    'history' => $history,
]);
