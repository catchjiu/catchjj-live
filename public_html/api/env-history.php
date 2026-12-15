<?php
/**
 * Mat room climate history for the front-desk dashboard (public, read-only, same as env-latest.php).
 *   GET ?range=day|week|month|year&date=YYYY-MM-DD
 *   day   -> 15-min buckets   week -> hourly   month -> 3-hourly (+ daily for the calendar)   year -> daily
 */
require_once __DIR__ . '/../includes/env_helpers.php';
require_once __DIR__ . '/../db_config.php';
date_default_timezone_set('Asia/Taipei');
if (function_exists('mysqli_report')) mysqli_report(MYSQLI_REPORT_OFF);
header('Access-Control-Allow-Origin: *');

$range = $_GET['range'] ?? 'day';
if (!in_array($range, ['day', 'week', 'month', 'year'], true)) env_json(['success' => false, 'message' => 'bad range'], 422);
$date = (string) ($_GET['date'] ?? date('Y-m-d'));
$d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
if (!$d || $d->format('Y-m-d') !== $date || (int) $d->format('Y') < 2020 || (int) $d->format('Y') > 2100) env_json(['success' => false, 'message' => 'bad date'], 422);
if (empty($link) || !($link instanceof mysqli)) env_json(['success' => false, 'message' => 'db unavailable'], 500);

switch ($range) {
    case 'day':   $from = $d; $to = $d->modify('+1 day'); $bucket = 'q15'; break;
    case 'week':  $from = $d->modify('-' . ((int) $d->format('N') - 1) . ' days'); $to = $from->modify('+7 days'); $bucket = 'hour'; break;
    case 'month': $from = $d->modify('first day of this month'); $to = $from->modify('+1 month'); $bucket = 'h3'; break;
    default:      $from = $d->setDate((int) $d->format('Y'), 1, 1); $to = $from->modify('+1 year'); $bucket = 'day';
}

// Bucket keys are built from the local DATETIME (no timezone conversion), so they line up with the wall clock.
const ENV_BUCKETS = [
    'q15'  => "CONCAT(DATE_FORMAT(recorded_at,'%Y-%m-%d %H:'), LPAD(FLOOR(MINUTE(recorded_at)/15)*15,2,'0'), ':00')",
    'hour' => "DATE_FORMAT(recorded_at,'%Y-%m-%d %H:00:00')",
    'h3'   => "CONCAT(DATE_FORMAT(recorded_at,'%Y-%m-%d '), LPAD(FLOOR(HOUR(recorded_at)/3)*3,2,'0'), ':00:00')",
    'day'  => "DATE_FORMAT(recorded_at,'%Y-%m-%d 00:00:00')",
];

function env_hist_q(mysqli $link, string $sql, string $a, string $b): array {
    $st = mysqli_prepare($link, $sql);
    if (!$st) return [];
    mysqli_stmt_bind_param($st, 'ss', $a, $b);
    mysqli_stmt_execute($st);
    $rs = mysqli_stmt_get_result($st);
    $out = [];
    while ($rs && ($r = mysqli_fetch_assoc($rs))) $out[] = $r;
    mysqli_stmt_close($st);
    return $out;
}
function env_hist_f($v, int $dp = 1) { return $v === null ? null : round((float) $v, $dp); }

function env_hist_series(mysqli $link, string $key, string $a, string $b): array {
    $k = ENV_BUCKETS[$key];
    $sql = "SELECT $k AS t, COUNT(*) AS n,
              AVG(temp_c) AS t_avg, MIN(temp_c) AS t_min, MAX(temp_c) AS t_max,
              AVG(humidity) AS h_avg, MIN(humidity) AS h_min, MAX(humidity) AS h_max,
              AVG(heat_index_c) AS f_avg, MAX(heat_index_c) AS f_max
            FROM env_readings WHERE recorded_at >= ? AND recorded_at < ?
            GROUP BY $k ORDER BY t";
    return array_map(function ($r) {
        return ['t' => $r['t'], 'n' => (int) $r['n'],
            't_avg' => env_hist_f($r['t_avg']), 't_min' => env_hist_f($r['t_min']), 't_max' => env_hist_f($r['t_max']),
            'h_avg' => env_hist_f($r['h_avg']), 'h_min' => env_hist_f($r['h_min']), 'h_max' => env_hist_f($r['h_max']),
            'f_avg' => env_hist_f($r['f_avg']), 'f_max' => env_hist_f($r['f_max'])];
    }, env_hist_q($link, $sql, $a, $b));
}

$a = $from->format('Y-m-d H:i:s');
$b = $to->format('Y-m-d H:i:s');

$tLim = (float) ENV_ALERT_TEMP_C; $hLim = (float) ENV_ALERT_HUMIDITY;
$s = env_hist_q($link, "SELECT COUNT(*) AS n, MIN(recorded_at) AS first_at, MAX(recorded_at) AS last_at,
        AVG(temp_c) AS t_avg, MIN(temp_c) AS t_min, MAX(temp_c) AS t_max,
        AVG(humidity) AS h_avg, MIN(humidity) AS h_min, MAX(humidity) AS h_max,
        AVG(heat_index_c) AS f_avg, MIN(heat_index_c) AS f_min, MAX(heat_index_c) AS f_max,
        SUM(temp_c > $tLim) AS n_hot, SUM(humidity > $hLim) AS n_humid
      FROM env_readings WHERE recorded_at >= ? AND recorded_at < ?", $a, $b)[0] ?? ['n' => 0];
$n = (int) ($s['n'] ?? 0);
// Each reading stands for one push interval (5 min).
$stepMin = 5;
$stats = $n ? [
    'n' => $n, 'first_at' => $s['first_at'], 'last_at' => $s['last_at'],
    't_avg' => env_hist_f($s['t_avg']), 't_min' => env_hist_f($s['t_min']), 't_max' => env_hist_f($s['t_max']),
    'h_avg' => env_hist_f($s['h_avg']), 'h_min' => env_hist_f($s['h_min']), 'h_max' => env_hist_f($s['h_max']),
    'f_avg' => env_hist_f($s['f_avg']), 'f_min' => env_hist_f($s['f_min']), 'f_max' => env_hist_f($s['f_max']),
    'hot_min' => (int) $s['n_hot'] * $stepMin, 'humid_min' => (int) $s['n_humid'] * $stepMin,
] : null;

$out = [
    'success' => true, 'range' => $range, 'date' => $date,
    'from' => $from->format('Y-m-d'), 'to' => $to->modify('-1 day')->format('Y-m-d'),
    'prev' => ($range === 'day' ? $d->modify('-1 day') : ($range === 'week' ? $from->modify('-7 days') : ($range === 'month' ? $from->modify('-1 month') : $from->modify('-1 year'))))->format('Y-m-d'),
    'next' => $to->format('Y-m-d'),
    'bucket_min' => ['q15' => 15, 'hour' => 60, 'h3' => 180, 'day' => 1440][$bucket],
    'limits' => ['temp_c' => $tLim, 'humidity' => $hLim],
    'stats' => $stats,
    'series' => $n ? env_hist_series($link, $bucket, $a, $b) : [],
];
if ($range === 'month') $out['days'] = $n ? env_hist_series($link, 'day', $a, $b) : [];
env_json($out);
