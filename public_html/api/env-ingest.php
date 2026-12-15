<?php
/**
 * POST from the gym ESP32 every 5 min.
 *   Header  X-Device-Key: <key in includes/env_device_key.php>
 *   Body    {"t":26.4,"h":71,"hi":27.9,"rssi":-61}   (JSON; form fields t/h/hi/rssi also accepted)
 * Stores a row in env_readings and raises a front-desk alert (dash-cal) when hot/humid.
 */
require_once __DIR__ . '/../includes/env_helpers.php';
date_default_timezone_set('Asia/Taipei');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') env_json(['ok' => false, 'error' => 'POST only'], 405);

$key = env_device_key();
$got = (string) ($_SERVER['HTTP_X_DEVICE_KEY'] ?? '');
if ($key === '' || strlen($key) < 24 || !hash_equals($key, $got)) env_json(['ok' => false, 'error' => 'bad key'], 403);

$in = $_POST;
$raw = file_get_contents('php://input');
if ($raw !== '' && $raw !== false && ($j = json_decode($raw, true)) && is_array($j)) $in = $j;

$num = function ($v, float $min, float $max) {
    if ($v === null || $v === '' || !is_numeric($v)) return null;
    $f = (float) $v;
    return ($f < $min || $f > $max) ? null : $f;
};
$t    = $num($in['t'] ?? null, -20, 70);
$h    = $num($in['h'] ?? null, 0, 100);
$hi   = $num($in['hi'] ?? null, -30, 100);
$rssi = $num($in['rssi'] ?? null, -127, 0);
if ($t === null || $h === null) env_json(['ok' => false, 'error' => 'bad reading'], 422);
$rssi = $rssi === null ? null : (int) $rssi;

require_once __DIR__ . '/../db_config.php';
if (function_exists('mysqli_report')) mysqli_report(MYSQLI_REPORT_OFF);
if (empty($link) || !($link instanceof mysqli)) env_json(['ok' => false, 'error' => 'db'], 500);

$now = date('Y-m-d H:i:s');
$st = mysqli_prepare($link, 'INSERT INTO env_readings (recorded_at, temp_c, humidity, heat_index_c, rssi) VALUES (?, ?, ?, ?, ?)');
if (!$st) env_json(['ok' => false, 'error' => 'db prepare (is env_readings created?)'], 500);
mysqli_stmt_bind_param($st, 'sdddi', $now, $t, $h, $hi, $rssi);
if (!mysqli_stmt_execute($st)) env_json(['ok' => false, 'error' => 'db insert'], 500);
mysqli_stmt_close($st);

// prune roughly once a day
if (mt_rand(1, 288) === 1) {
    @mysqli_query($link, 'DELETE FROM env_readings WHERE recorded_at < DATE_SUB(\'' . $now . '\', INTERVAL ' . (int) ENV_KEEP_DAYS . ' DAY)');
}

$alerts = [];
$feels = $hi !== null ? sprintf(' (feels like %.0f°C)', $hi) : '';
if ($t > ENV_ALERT_TEMP_C && env_alert_cooldown_ok('temp')) {
    $alerts[] = env_dash_alert('Mat room is hot', sprintf('Mat room is %.1f°C%s, humidity %.0f%%. Turn on the AC or fans.', $t, $feels, $h), 'warn');
}
if ($h > ENV_ALERT_HUMIDITY && env_alert_cooldown_ok('humidity')) {
    $alerts[] = env_dash_alert('Mat room is humid', sprintf('Mat room humidity is %.0f%% at %.1f°C%s. Run the AC/dehumidifier.', $h, $t, $feels), 'warn');
}

env_json(['ok' => true, 'recorded_at' => $now, 'alerts' => count(array_filter($alerts))]);
