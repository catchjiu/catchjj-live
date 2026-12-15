<?php
/**
 * Mat room sensor (gym ESP32) - shared settings + helpers.
 * Used by api/env-ingest.php and api/env-latest.php.
 */

// ===================== SETTINGS - EDIT THESE =====================
const ENV_ALERT_TEMP_C      = 30.0;   // alert when temp_c is ABOVE this
const ENV_ALERT_HUMIDITY    = 75.0;   // alert when humidity % is ABOVE this
const ENV_ALERT_COOLDOWN_S  = 3600;   // max 1 alert per condition per hour
const ENV_STALE_AFTER_S     = 1800;   // tiles hide when the newest reading is older than 30 min
const ENV_KEEP_DAYS         = 400;    // readings older than this are pruned (400 d keeps a full year for the climate history)
// ================================================================

// Same store as admin/dash-cal.php (DASH_ALERT_FILE) so mat alerts show up exactly like ?action=alert ones.
if (!defined('ENV_DASH_ALERT_FILE')) define('ENV_DASH_ALERT_FILE', sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'catchjj_dash_alerts.json');
if (!defined('ENV_ALERT_STATE_FILE')) define('ENV_ALERT_STATE_FILE', sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'catchjj_env_alert_state.json');

function env_json($data, int $code = 200): void {
    while (ob_get_level() > 0) { ob_end_clean(); }
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Device key lives in includes/env_device_key.php (returns the string). Never commit/print it. */
function env_device_key(): string {
    $f = __DIR__ . '/env_device_key.php';
    if (!is_file($f)) return '';
    $k = include $f;
    return is_string($k) ? $k : '';
}

/** Append an alert in the same format admin/dash-cal.php ?action=alert writes. */
function env_dash_alert(string $title, string $message, string $level = 'warn'): ?string {
    $fh = @fopen(ENV_DASH_ALERT_FILE, 'c+');
    if (!$fh) return null;
    flock($fh, LOCK_EX);
    $list = json_decode(stream_get_contents($fh) ?: '[]', true);
    if (!is_array($list)) $list = [];
    $id = bin2hex(random_bytes(6));
    $list[] = ['id' => $id, 'title' => mb_substr($title, 0, 120), 'message' => mb_substr($message, 0, 600),
               'level' => $level, 'created' => time(), 'ack' => false, 'snooze_until' => 0];
    $list = array_slice(array_values($list), -50);
    ftruncate($fh, 0); rewind($fh);
    fwrite($fh, json_encode($list, JSON_UNESCAPED_UNICODE));
    fflush($fh); flock($fh, LOCK_UN); fclose($fh);
    return $id;
}

/** True (and records the time) if this condition hasn't alerted within the cooldown. */
function env_alert_cooldown_ok(string $cond): bool {
    $fh = @fopen(ENV_ALERT_STATE_FILE, 'c+');
    if (!$fh) return true;
    flock($fh, LOCK_EX);
    $st = json_decode(stream_get_contents($fh) ?: '{}', true);
    if (!is_array($st)) $st = [];
    $ok = time() - (int) ($st[$cond] ?? 0) >= ENV_ALERT_COOLDOWN_S;
    if ($ok) {
        $st[$cond] = time();
        ftruncate($fh, 0); rewind($fh); fwrite($fh, json_encode($st)); fflush($fh);
    }
    flock($fh, LOCK_UN); fclose($fh);
    return $ok;
}
