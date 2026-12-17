<?php
/**
 * Catch Jiu Jitsu - front desk dashboard (admin/dash-cal.php)
 * Calendly-style landscape board for the Xiaomi tablet in Fully Kiosk.
 *
 * Public view : schedule (today + 2 days), next class detail, technique, next event.
 * Private view: PIN unlock (server-side session flag, 60 s idle lock).
 * Grok Bot alerts: POST ?action=alert with DASH_ALERT_TOKEN (no login needed), stored in a JSON file.
 *
 * Read-only on every table except: INSERT trial_members / trial_bookings (+ status pending->scheduled),
 * mirroring admin/trial_members_handler.php. No schema changes.
 */

// ===================== SETTINGS - CHANGE THESE =====================
define('DASH_PIN', '0206');                       // private view PIN
define('DASH_ALERT_TOKEN', 'k9F#mP2$vL8@zQ5!wE1*yT7&uR4^jX0%cN3(bV6)aM8_tK2+dZ5=qW1~xJ9<fS4>gP7[yB3]eC6{vN0}rT2'); // Grok Bot alert secret
define('DASH_ESP_URL', 'http://192.168.0.40/env'); // gym temp/humidity sensor (fetched by the tablet)
define('DASH_ENV_API', '../api/env-latest.php?hours=0');
define('DASH_ENV_HIST', '../api/env-history.php'); // mat climate history (Mat climate tab) // mat room reading pushed by the ESP32 (hidden if >30 min old)
define('DASH_IDLE_LOCK', 60);                      // seconds before the private view locks
define('DASH_ALERT_FILE', sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'catchjj_dash_alerts.json');
// ===================================================================

$action = $_GET['action'] ?? $_POST['action'] ?? '';

function dash_json($data, int $code = 200): void {
    while (ob_get_level() > 0) { ob_end_clean(); }
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/* ---------- alert file storage ---------- */
function dash_alerts_load(): array {
    if (!is_file(DASH_ALERT_FILE)) return [];
    $j = json_decode((string) @file_get_contents(DASH_ALERT_FILE), true);
    return is_array($j) ? $j : [];
}
function dash_alerts_update(callable $fn): array {
    $fh = @fopen(DASH_ALERT_FILE, 'c+');
    if (!$fh) return [];
    flock($fh, LOCK_EX);
    $raw = stream_get_contents($fh);
    $list = json_decode($raw ?: '[]', true);
    if (!is_array($list)) $list = [];
    $list = $fn($list);
    $list = array_slice(array_values($list), -50);
    ftruncate($fh, 0); rewind($fh);
    fwrite($fh, json_encode($list, JSON_UNESCAPED_UNICODE));
    fflush($fh); flock($fh, LOCK_UN); fclose($fh);
    return $list;
}

/* ---------- Grok Bot: POST action=alert (token auth, no session) ---------- */
if ($action === 'alert') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') dash_json(['success' => false, 'message' => 'POST only'], 405);
    $in = $_POST;
    if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
        $in = json_decode(file_get_contents('php://input'), true) ?: [];
    }
    $tok = $_SERVER['HTTP_X_DASH_TOKEN'] ?? ($in['token'] ?? '');
    if (DASH_ALERT_TOKEN === 'change-me-to-a-long-random-string' || !hash_equals(DASH_ALERT_TOKEN, (string) $tok)) {
        dash_json(['success' => false, 'message' => 'Bad token'], 403);
    }
    $title = mb_substr(trim((string) ($in['title'] ?? '')), 0, 120);
    $msg   = mb_substr(trim((string) ($in['message'] ?? '')), 0, 600);
    $level = in_array($in['level'] ?? '', ['info', 'warn', 'urgent'], true) ? $in['level'] : 'info';
    if ($title === '' && $msg === '') dash_json(['success' => false, 'message' => 'title or message required'], 422);
    $id = bin2hex(random_bytes(6));
    dash_alerts_update(function ($l) use ($id, $title, $msg, $level) {
        $l[] = ['id' => $id, 'title' => $title, 'message' => $msg, 'level' => $level,
                'created' => time(), 'ack' => false, 'snooze_until' => 0];
        return $l;
    });
    dash_json(['success' => true, 'id' => $id]);
}

/* ---------- everything else needs an admin/coach session ---------- */
require_once dirname(__DIR__) . '/db_config.php';
require_once dirname(__DIR__) . '/includes/trial_booking.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/admin_auth.php';
date_default_timezone_set('Asia/Taipei');
if (function_exists('mysqli_report')) mysqli_report(MYSQLI_REPORT_OFF);

if ($action !== '') {
    if (!hasAdminAccess(['admin', 'coach'])) dash_json(['success' => false, 'message' => 'Not logged in', 'login' => true], 401);
} else {
    requireAdminAccess(['admin', 'coach']);
}
if (empty($_SESSION['dash_csrf'])) $_SESSION['dash_csrf'] = bin2hex(random_bytes(16));
$CSRF = $_SESSION['dash_csrf'];

$DASH_WARN = [];
function q(string $sql, string $types = '', array $params = []): array {
    global $link, $DASH_WARN;
    try {
        $st = mysqli_prepare($link, $sql);
        if (!$st) { $DASH_WARN[] = mysqli_error($link); return []; }
        if ($types !== '') { mysqli_stmt_bind_param($st, $types, ...$params); }
        if (!mysqli_stmt_execute($st)) { $DASH_WARN[] = mysqli_stmt_error($st); mysqli_stmt_close($st); return []; }
        $res = mysqli_stmt_get_result($st);
        $rows = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
        mysqli_stmt_close($st);
        return $rows;
    } catch (Throwable $e) { $DASH_WARN[] = $e->getMessage(); return []; }
}
function q1(string $sql, string $types = '', array $params = []) { $r = q($sql, $types, $params); return $r[0] ?? null; }
function dash_name($r): string {
    $n = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));
    if (!empty($r['nickname'])) $n .= ' "' . $r['nickname'] . '"';
    return $n !== '' ? $n : 'Member #' . ($r['user_id'] ?? $r['id'] ?? '?');
}
function require_post_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') dash_json(['success' => false, 'message' => 'POST only'], 405);
    if (!hash_equals($_SESSION['dash_csrf'] ?? '', (string) ($_POST['csrf'] ?? ''))) dash_json(['success' => false, 'message' => 'Bad CSRF token, reload the page'], 403);
}
function dash_unlocked(): bool {
    $t = $_SESSION['dash_last_activity'] ?? 0;
    if (empty($_SESSION['dash_unlocked']) || time() - $t > DASH_IDLE_LOCK) { unset($_SESSION['dash_unlocked']); return false; }
    $_SESSION['dash_last_activity'] = time();
    return true;
}

/* ===================== desk notes (JSON file, outside webroot when possible) ===================== */
function dash_notes_file(): string {
    static $f = null; if ($f !== null) return $f;
    $above = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'catchjj_private';   // one level above the site root
    if ((is_dir($above) || @mkdir($above, 0750, true)) && is_writable($above)) return $f = $above . DIRECTORY_SEPARATOR . 'dash_notes.json';
    $local = __DIR__ . DIRECTORY_SEPARATOR . 'data';                           // fallback: admin/data with deny-all
    if (!is_dir($local)) @mkdir($local, 0750, true);
    if (!is_file($local . '/.htaccess')) @file_put_contents($local . '/.htaccess', "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
    if (!is_file($local . '/index.html')) @file_put_contents($local . '/index.html', '');
    return $f = $local . DIRECTORY_SEPARATOR . 'dash_notes.json';
}
function dash_notes_update(?callable $fn = null): array {
    $fh = @fopen(dash_notes_file(), 'c+');
    if (!$fh) return [];
    flock($fh, $fn ? LOCK_EX : LOCK_SH);
    $list = json_decode(stream_get_contents($fh) ?: '[]', true);
    if (!is_array($list)) $list = [];
    if ($fn) {
        $list = array_values($fn($list));
        if (count($list) > 50) $list = array_slice($list, -50);
        ftruncate($fh, 0); rewind($fh); fwrite($fh, json_encode($list, JSON_UNESCAPED_UNICODE)); fflush($fh);
    }
    flock($fh, LOCK_UN); fclose($fh);
    return $list;
}
function dash_user_name(): string {
    foreach (['first_name', 'username', 'name'] as $k) if (!empty($_SESSION[$k])) return (string) $_SESSION[$k];
    if (!empty($_SESSION['id'])) { $u = q1("SELECT first_name, nickname FROM users WHERE id = ?", 'i', [(int) $_SESSION['id']]); if ($u) return $u['nickname'] ?: $u['first_name']; }
    return 'Staff';
}

/* ===================== member lookup (read-only) ===================== */
function dash_member_search(string $term): array {
    $term = trim($term);
    if (mb_strlen($term) < 2) return [];
    $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $term) . '%';
    $digits = preg_replace('/\D+/', '', $term);
    $dlike = strlen($digits) >= 3 ? '%' . $digits . '%' : '%__nomatch__%';
    $users = q("SELECT id, first_name, last_name, nickname, chinese_name, email, phone_number, line_id, belt_color, belt_stripes, stripes,
                       member_type, role, account_status, created_at, training_start_date, dob, profile_picture_url
                FROM users
                WHERE CONCAT_WS(' ', first_name, last_name) LIKE ? OR nickname LIKE ? OR chinese_name LIKE ? OR email LIKE ?
                   OR phone_number LIKE ? OR REPLACE(REPLACE(REPLACE(phone_number,'-',''),' ',''),'+','') LIKE ?
                ORDER BY first_name, last_name LIMIT 10", 'ssssss', [$like, $like, $like, $like, $like, $dlike]);
    $out = [];
    foreach ($users as $u) {
        $m = q1("SELECT membership_type, start_date, end_date, payment_status, payment_due_date, class_credits, is_frozen, freeze_start_date, freeze_end_date, freeze_reason
                 FROM active_memberships WHERE user_id = ? ORDER BY end_date DESC LIMIT 1", 'i', [(int) $u['id']]);
        $v = q1("SELECT MAX(booking_date) AS last, SUM(booking_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)) AS d30, COUNT(*) AS total
                 FROM bookings WHERE user_id = ? AND is_family_member = 0 AND (attended = 1 OR status = 'attended') AND booking_date <= CURDATE()", 'i', [(int) $u['id']]);
        $out[] = dash_member_card($u, $m, $v, false, null);
    }
    if (count($out) < 10) {
        $fam = q("SELECT fm.id, fm.first_name, fm.last_name, fm.chinese_name, fm.dob, fm.profile_picture_url, fm.parent_user_id, p.first_name AS pf, p.last_name AS pl, p.phone_number, p.email
                  FROM family_members fm LEFT JOIN users p ON p.id = fm.parent_user_id
                  WHERE CONCAT_WS(' ', fm.first_name, fm.last_name) LIKE ? OR fm.chinese_name LIKE ?
                  ORDER BY fm.first_name LIMIT " . (10 - count($out)), 'ss', [$like, $like]);
        foreach ($fam as $f) {
            $v = q1("SELECT MAX(booking_date) AS last, SUM(booking_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)) AS d30, COUNT(*) AS total
                     FROM bookings WHERE user_id = ? AND is_family_member = 1 AND (attended = 1 OR status = 'attended') AND booking_date <= CURDATE()", 'i', [(int) $f['id']]);
            $m = q1("SELECT membership_type, start_date, end_date, payment_status, payment_due_date, class_credits, is_frozen, freeze_start_date, freeze_end_date, freeze_reason
                     FROM active_memberships WHERE user_id = ? ORDER BY end_date DESC LIMIT 1", 'i', [(int) $f['parent_user_id']]);
            $f['email'] = $f['email'] ?? ''; $f['phone_number'] = $f['phone_number'] ?? '';
            $out[] = dash_member_card($f, $m, $v, true, trim(($f['pf'] ?? '') . ' ' . ($f['pl'] ?? '')));
        }
    }
    return $out;
}
/* Profile picture: same rule as api/admin-members.php (stored path is relative to the site root; http URLs kept). '' = use initials fallback. */
function dash_pic_url($pic): string {
    $pic = trim((string) $pic);
    if ($pic === '') return '';
    if (stripos($pic, 'http') === 0) return $pic;
    return '../' . ltrim($pic, '/');                                  // this page lives in /admin/
}
/* Kid competition category: same formula as app/member-update getKidCategory() (Kid n = birth years Y-(2n+2) [1st Year] and Y-(2n+3) [2nd Year]). */
function dash_kid_category($dob): ?array {
    if (!preg_match('/(\d{4})/', (string) $dob, $mm)) return null;
    $by = (int) $mm[1]; $Y = (int) date('Y');
    for ($n = 1; $n <= 6; $n++) {
        if ($by === $Y - (2 * $n + 2)) return ['cat' => "Kid $n", 'year' => '1st Year'];
        if ($by === $Y - (2 * $n + 3)) return ['cat' => "Kid $n", 'year' => '2nd Year'];
    }
    return null;
}
function dash_member_card(array $u, ?array $m, ?array $v, bool $family, ?string $parent): array {
    // stripes: belt_stripes wins, like api/admin-members.php (COALESCE(u.belt_stripes,0))
    $st = array_key_exists('belt_stripes', $u) ? (int) $u['belt_stripes'] : (int) ($u['stripes'] ?? 0);
    $mtype = $family ? 'child' : strtolower((string) ($u['member_type'] ?? ''));
    $kid = ($mtype === 'child' && !empty($u['dob'])) ? dash_kid_category($u['dob']) : null;
    $today = date('Y-m-d');
    $frozen = $m && (int) $m['is_frozen'] === 1 && (empty($m['freeze_end_date']) || $m['freeze_end_date'] >= $today);
    $status = !$m ? 'No membership' : ($frozen ? 'Frozen' : ($m['end_date'] < $today ? 'Expired' : 'Active'));
    return [
        'name' => dash_name($u), 'zh' => $u['chinese_name'] ?? '', 'family' => $family, 'parent' => $parent,
        'email' => $u['email'] ?? '', 'phone' => $u['phone_number'] ?? '', 'line' => $u['line_id'] ?? '',
        'belt' => $family ? '' : trim(($u['belt_color'] ?? '') . ($st ? " · $st stripe" . ($st > 1 ? 's' : '') : '')),
        'type' => $family ? 'Family member' : ($u['member_type'] ?? ''), 'role' => $u['role'] ?? '',
        'since' => !empty($u['training_start_date']) ? $u['training_start_date'] : substr((string) ($u['created_at'] ?? ''), 0, 10),
        'dob' => $u['dob'] ?? '',
        'pic' => dash_pic_url($u['profile_picture_url'] ?? ''), 'belt_color' => $family ? '' : (string) ($u['belt_color'] ?? ''), 'stripes' => $st,
        'mtype' => $mtype, 'kid_cat' => $kid['cat'] ?? '', 'kid_year' => $kid['year'] ?? '',
        'status' => $status, 'frozen' => $frozen,
        'plan' => $m['membership_type'] ?? '', 'end' => $m['end_date'] ?? '', 'pay' => $m['payment_status'] ?? '', 'due' => $m['payment_due_date'] ?? '',
        'credits' => $m['class_credits'] ?? null, 'freeze_until' => $frozen ? ($m['freeze_end_date'] ?? '') : '', 'freeze_reason' => $frozen ? ($m['freeze_reason'] ?? '') : '',
        'last' => $v['last'] ?? '', 'd30' => (int) ($v['d30'] ?? 0), 'visits' => (int) ($v['total'] ?? 0),
    ];
}

/* ===================== technique (same source as api/signage.php) ===================== */
function dash_technique(): array {
    global $link;
    $out = [];
    $has = false;
    try { $r = mysqli_query($link, "SHOW TABLES LIKE 'signage_technique'"); $has = $r && mysqli_num_rows($r) > 0; } catch (Throwable $e) { $has = false; }
    if ($has) {
        $rows = q("SELECT audience, title_en, title_zh, image, week_of FROM signage_technique WHERE audience IN ('kids','adults')");
        $byAud = [];
        foreach ($rows as $r) {
            $en = trim((string) ($r['title_en'] ?? '')); $zh = trim((string) ($r['title_zh'] ?? ''));
            if ($en === '' && $zh === '') continue;
            $img = str_replace('\\', '/', trim((string) ($r['image'] ?? '')));
            if ($img === '' || strpos($img, '..') !== false || strpos($img, 'img/technique/') !== 0 || !is_file(dirname(__DIR__) . '/signage/' . $img)) $img = '';
            $byAud[$r['audience']] = ['label' => $r['audience'] === 'kids' ? 'Kids' : 'Adults', 'en' => $en, 'zh' => $zh,
                'image' => $img !== '' ? '../signage/' . implode('/', array_map('rawurlencode', explode('/', $img))) : ''];
        }
        foreach (['kids', 'adults'] as $a) if (isset($byAud[$a])) $out[] = $byAud[$a];
    }
    if (!$out) {
        $old = q1("SELECT title FROM technique_of_the_week ORDER BY created_at DESC, id DESC LIMIT 1");
        if ($old) $out[] = ['label' => '', 'en' => $old['title'], 'zh' => '', 'image' => ''];
    }
    return $out;
}

/* ===================== public data ===================== */
/* full detail (booked / trials / waitlist) for one class on one date */
function dash_class_detail(array $c): array {
        $members = q("SELECT b.user_id, b.attended, b.status, u.first_name, u.last_name, u.nickname, u.belt_color, u.belt_stripes, u.stripes, u.member_type, u.profile_picture_url, u.dob
                      FROM bookings b LEFT JOIN users u ON u.id = b.user_id
                      WHERE b.class_id = ? AND b.booking_date = ? AND b.status NOT IN ('cancelled','waitlist')
                      ORDER BY (b.status = 'attended' OR b.attended = 1) DESC, b.created_at", 'is', [$c['id'], $c['date']]);
        $trials = q("SELECT tm.id, tm.first_name, tm.last_name, tm.member_type, tm.age, tb.status
                     FROM trial_bookings tb JOIN trial_members tm ON tm.id = tb.trial_member_id
                     WHERE tb.class_id = ? AND tb.booking_date = ? AND tb.status <> 'cancelled'", 'is', [$c['id'], $c['date']]);
        $wl = q("SELECT b.user_id, u.first_name, u.last_name, u.nickname, b.created_at AS t FROM bookings b LEFT JOIN users u ON u.id = b.user_id
                 WHERE b.class_id = ? AND b.booking_date = ? AND b.status = 'waitlist'
                 UNION ALL
                 SELECT w.user_id, u.first_name, u.last_name, u.nickname, w.request_date AS t FROM waitlist w LEFT JOIN users u ON u.id = w.user_id
                 WHERE w.class_id = ? AND w.booking_date = ? ORDER BY t", 'isis', [$c['id'], $c['date'], $c['id'], $c['date']]);
        return $c + [
            'members' => array_map(function ($r) { $kid = strtolower((string) ($r['member_type'] ?? '')) === 'child' ? dash_kid_category($r['dob'] ?? '') : null;
                return ['name' => dash_name($r), 'belt_color' => (string) ($r['belt_color'] ?? ''), 'stripes' => (int) ($r['belt_stripes'] ?? 0),
                        'pic' => dash_pic_url($r['profile_picture_url'] ?? ''), 'kid_cat' => $kid['cat'] ?? '',
                        'attended' => ((int) ($r['attended'] ?? 0) === 1 || ($r['status'] ?? '') === 'attended')]; }, $members),
            'trial_list' => array_map(fn($r) => ['name' => dash_name($r), 'info' => 'Trial · ' . ($r['member_type'] ?? 'adult') . ($r['age'] ? ' · age ' . $r['age'] : '')], $trials),
            'wait_list' => array_map(fn($r) => ['name' => dash_name($r)], $wl),
        ];
}

function dash_public(int $week = 0): array {
    $now = new DateTimeImmutable('now');
    $week = max(-104, min(52, $week));
    $start = $week === 0 ? $now : $now->modify('monday this week')->modify(($week >= 0 ? '+' : '') . $week . ' weeks');
    $ndays = $week === 0 ? 3 : 7;
    $today = $start->format('Y-m-d');
    $end = $start->modify('+' . ($ndays - 1) . ' days')->format('Y-m-d');
    $days = [];
    for ($i = 0; $i < $ndays; $i++) {
        $d = $start->modify("+$i days");
        $date = $d->format('Y-m-d');
        $rows = q("SELECT c.id, c.name, c.name_zh, c.start_time, c.end_time, c.capacity, c.class_type, c.program,
                          u.first_name AS coach_first, u.nickname AS coach_nick
                   FROM classes c LEFT JOIN users u ON u.id = c.coach_id
                   WHERE c.is_active = 1 AND c.day_of_week = ? ORDER BY c.start_time", 's', [$d->format('l')]);
        $classes = [];
        foreach ($rows as $r) {
            $classes[] = ['id' => (int) $r['id'], 'date' => $date, 'name' => $r['name'], 'name_zh' => $r['name_zh'],
                'start' => substr($r['start_time'], 0, 5), 'end' => substr($r['end_time'], 0, 5),
                'capacity' => (int) $r['capacity'], 'type' => $r['class_type'], 'program' => $r['program'],
                'coach' => $r['coach_nick'] ?: $r['coach_first'], 'booked' => 0, 'trials' => 0, 'waitlist' => 0];
        }
        $days[] = ['date' => $date, 'dow' => $d->format('D'), 'label' => $d->format('j M'), 'classes' => $classes];
    }
    // counts across the 3 days
    $cnt = [];
    foreach (q("SELECT class_id, booking_date, SUM(status NOT IN ('cancelled','waitlist')) AS booked, SUM(status='waitlist') AS wl
                FROM bookings WHERE booking_date BETWEEN ? AND ? GROUP BY class_id, booking_date", 'ss', [$today, $end]) as $r)
        $cnt[$r['class_id'] . '|' . $r['booking_date']] = ['b' => (int) $r['booked'], 'w' => (int) $r['wl'], 't' => 0];
    foreach (q("SELECT class_id, booking_date, COUNT(*) AS n FROM waitlist WHERE booking_date BETWEEN ? AND ? GROUP BY class_id, booking_date", 'ss', [$today, $end]) as $r) {
        $k = $r['class_id'] . '|' . $r['booking_date']; $cnt[$k] = $cnt[$k] ?? ['b' => 0, 'w' => 0, 't' => 0]; $cnt[$k]['w'] += (int) $r['n'];
    }
    foreach (q("SELECT class_id, booking_date, COUNT(*) AS n FROM trial_bookings WHERE status <> 'cancelled' AND booking_date BETWEEN ? AND ? GROUP BY class_id, booking_date", 'ss', [$today, $end]) as $r) {
        $k = $r['class_id'] . '|' . $r['booking_date']; $cnt[$k] = $cnt[$k] ?? ['b' => 0, 'w' => 0, 't' => 0]; $cnt[$k]['t'] += (int) $r['n'];
    }
    $next = null;
    foreach ($days as &$day) {
        foreach ($day['classes'] as &$c) {
            $k = $c['id'] . '|' . $c['date'];
            if (isset($cnt[$k])) { $c['booked'] = $cnt[$k]['b']; $c['waitlist'] = $cnt[$k]['w']; $c['trials'] = $cnt[$k]['t']; }
            $c['start_ts'] = strtotime($c['date'] . ' ' . $c['start']);
            $c['end_ts'] = strtotime($c['date'] . ' ' . $c['end']);
            if (!$next && $c['end_ts'] > time()) $next = $c;
        }
    }
    unset($day, $c);
    if ($week !== 0) $next = null;
    $detail = $next ? dash_class_detail($next) : null;
    $tech = dash_technique();
    $ev = q1("SELECT title, event_date AS d, event_time AS t FROM events WHERE is_active = 1 AND event_date >= CURDATE() ORDER BY event_date, event_time LIMIT 1");
    $comp = q1("SELECT name AS title, start_date AS d FROM upcoming_competitions WHERE is_active = 1 AND start_date >= CURDATE() ORDER BY start_date LIMIT 1");
    $up = [];
    if ($ev) $up[] = ['title' => $ev['title'], 'date' => $ev['d'], 'kind' => 'event'];
    if ($comp) $up[] = ['title' => $comp['title'], 'date' => $comp['d'], 'kind' => 'competition'];
    usort($up, fn($a, $b) => strcmp($a['date'], $b['date']));
    return ['now' => time(), 'week' => $week, 'days' => $days, 'next' => $detail, 'technique' => $tech, 'upcoming' => $up];
}

/* ===================== private data ===================== */
function dash_private(): array {
    $expiring = q("SELECT am.user_id, u.first_name, u.last_name, u.nickname, am.membership_type, am.end_date, am.class_credits
                   FROM active_memberships am LEFT JOIN users u ON u.id = am.user_id
                   WHERE am.end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) AND COALESCE(am.is_frozen,0) = 0
                   ORDER BY am.end_date LIMIT 12");
    $due = q("SELECT am.user_id, u.first_name, u.last_name, u.nickname, am.membership_type, am.payment_status, am.payment_due_date, am.payment_amount
              FROM active_memberships am LEFT JOIN users u ON u.id = am.user_id
              WHERE am.payment_status IN ('pending','overdue') AND (am.payment_due_date IS NULL OR am.payment_due_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY))
                AND am.end_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
              ORDER BY am.payment_status = 'overdue' DESC, am.payment_due_date LIMIT 10");
    $failed = q("SELECT ph.user_id, u.first_name, u.last_name, u.nickname, ph.payment_amount, ph.payment_date, ph.payment_method
                 FROM payment_history ph LEFT JOIN users u ON u.id = ph.user_id
                 WHERE ph.payment_status IN ('failed','pending') AND ph.payment_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                 ORDER BY ph.payment_date DESC LIMIT 8");
    $recent = q("SELECT ph.user_id, u.first_name, u.last_name, u.nickname, ph.payment_amount, ph.payment_date, ph.payment_method
                 FROM payment_history ph LEFT JOIN users u ON u.id = ph.user_id
                 WHERE ph.payment_status = 'completed' ORDER BY ph.payment_date DESC, ph.id DESC LIMIT 6");
    global $link;
    require_once dirname(__DIR__) . '/includes/gear_shop_helpers.php';
    ensureGearShopTables($link);
    $gear = q("SELECT g.id, g.status, g.total, g.created_at, u.first_name, u.last_name, u.nickname, g.user_id,
                      g.guest_english_name, g.guest_chinese_name
               FROM gear_orders g LEFT JOIN users u ON u.id = g.user_id WHERE g.status IN ('new','paid') ORDER BY g.created_at LIMIT 10");
    foreach ($gear as &$gearRow) {
        if (trim((string) ($gearRow['first_name'] ?? '') . (string) ($gearRow['last_name'] ?? '')) !== '') {
            continue;
        }
        $english = trim((string) ($gearRow['guest_english_name'] ?? ''));
        $chinese = trim((string) ($gearRow['guest_chinese_name'] ?? ''));
        $gearRow['first_name'] = $english !== '' ? $english : ($chinese !== '' ? $chinese : 'Guest');
        $gearRow['last_name'] = '';
        $gearRow['nickname'] = ($english !== '' && $chinese !== '') ? $chinese : ($gearRow['nickname'] ?? '');
    }
    unset($gearRow);
    $shop = q("SELECT o.order_number, o.status, o.payment_status, o.total_amount, o.created_at, u.first_name, u.last_name, u.nickname, o.user_id
               FROM orders o LEFT JOIN users u ON u.id = o.user_id WHERE o.status IN ('pending','processing') ORDER BY o.created_at LIMIT 10");
    $freezes = q("SELECT am.user_id, u.first_name, u.last_name, u.nickname, am.freeze_reason, am.freeze_start_date, am.freeze_end_date
                  FROM active_memberships am LEFT JOIN users u ON u.id = am.user_id
                  WHERE am.is_frozen = 1 AND (am.freeze_end_date IS NULL OR am.freeze_end_date >= CURDATE()) ORDER BY am.freeze_end_date LIMIT 12");
    $money = function (string $from, string $to): array {
        $inc = q1("SELECT COALESCE(SUM(payment_amount),0) AS s FROM payment_history WHERE payment_status = 'completed' AND payment_date BETWEEN ? AND ?", 'ss', [$from, $to]);
        $one = q1("SELECT COALESCE(SUM(amount),0) AS s FROM gym_expenses WHERE is_active = 1 AND expense_type = 'one_time' AND expense_date BETWEEN ? AND ?", 'ss', [$from, $to]);
        $rec = q1("SELECT COALESCE(SUM(amount),0) AS s FROM gym_expenses WHERE is_active = 1 AND expense_type = 'recurring' AND expense_date <= ? AND (end_date IS NULL OR end_date >= ?)", 'ss', [$to, $from]);
        return ['income' => (float) ($inc['s'] ?? 0), 'expenses' => (float) ($one['s'] ?? 0) + (float) ($rec['s'] ?? 0)];
    };
    $m0 = date('Y-m-01'); $m1 = date('Y-m-t');
    $p0 = date('Y-m-01', strtotime('first day of last month')); $p1 = date('Y-m-t', strtotime('first day of last month'));
    $top = q("SELECT title, category, amount, expense_type FROM gym_expenses WHERE is_active = 1 AND
              ((expense_type='one_time' AND expense_date BETWEEN ? AND ?) OR (expense_type='recurring' AND expense_date <= ? AND (end_date IS NULL OR end_date >= ?)))
              ORDER BY amount DESC LIMIT 4", 'ssss', [$m0, $m1, $m1, $m0]);
    $classes = [];
    for ($i = 0; $i < 8; $i++) {
        $d = strtotime("+$i days");
        foreach (q("SELECT id, name, start_time FROM classes WHERE is_active = 1 AND day_of_week = ? ORDER BY start_time", 's', [date('l', $d)]) as $r) {
            $dt = strtotime(date('Y-m-d', $d) . ' ' . $r['start_time']);
            if ($dt < time()) continue;
            $classes[] = ['class_id' => (int) $r['id'], 'date' => date('Y-m-d', $d), 'label' => date('D j M', $d) . ' · ' . substr($r['start_time'], 0, 5) . ' · ' . $r['name']];
        }
    }
    $nm = fn($rows, $f) => array_map(fn($r) => ['name' => dash_name($r)] + $f($r), $rows);
    return [
        'expiring' => $nm($expiring, fn($r) => ['sub' => $r['membership_type'], 'right' => date('D j M', strtotime($r['end_date']))]),
        'payments' => array_merge(
            $nm($failed, fn($r) => ['sub' => 'Failed/pending · ' . ($r['payment_method'] ?: '') . ' · ' . date('j M', strtotime($r['payment_date'])), 'right' => 'NT$' . number_format($r['payment_amount']), 'cls' => 'red']),
            $nm($due, fn($r) => ['sub' => ucfirst($r['payment_status']) . ' · ' . $r['membership_type'] . ($r['payment_due_date'] ? ' · due ' . date('j M', strtotime($r['payment_due_date'])) : ''), 'right' => $r['payment_amount'] ? 'NT$' . number_format($r['payment_amount']) : '—', 'cls' => $r['payment_status'] === 'overdue' ? 'red' : '']),
            $nm($recent, fn($r) => ['sub' => 'Paid ' . date('j M', strtotime($r['payment_date'])) . ($r['payment_method'] ? ' · ' . $r['payment_method'] : ''), 'right' => 'NT$' . number_format($r['payment_amount']), 'cls' => 'grn'])),
        'payments_due' => count($failed) + count($due),
        'orders' => array_merge(
            $nm($gear, fn($r) => ['sub' => 'Gear order #' . $r['id'] . ' · ' . $r['status'], 'right' => 'NT$' . number_format($r['total']), 'cls' => $r['status'] === 'paid' ? 'grn' : '']),
            $nm($shop, fn($r) => ['sub' => 'Shop ' . $r['order_number'] . ' · ' . $r['status'] . ' · ' . $r['payment_status'], 'right' => 'NT$' . number_format($r['total_amount']), 'cls' => ''])),
        'freezes' => $nm($freezes, fn($r) => ['sub' => $r['freeze_reason'] ?: 'Frozen', 'right' => $r['freeze_end_date'] ? 'until ' . date('j M', strtotime($r['freeze_end_date'])) : 'open']),
        'month' => $money($m0, $m1) + ['label' => date('F Y')],
        'last_month' => $money($p0, $p1) + ['label' => date('F', strtotime($p0))],
        'top_expenses' => array_map(fn($r) => ['name' => $r['title'], 'sub' => $r['category'] . ($r['expense_type'] === 'recurring' ? ' · monthly' : ''), 'right' => 'NT$' . number_format($r['amount'])], $top),
        'class_options' => $classes,
    ];
}

/* ===================== add trial (mirrors trial_members_handler.php) ===================== */
function dash_add_trial(): array {
    global $link;
    $first = trim($_POST['first_name'] ?? ''); $last = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? ''); $phone = trim($_POST['phone_number'] ?? '');
    $age = !empty($_POST['age']) ? (int) $_POST['age'] : null;
    $line = trim($_POST['line_id'] ?? '');
    $mtype = in_array($_POST['member_type'] ?? '', ['adult', 'child', 'girls'], true) ? $_POST['member_type'] : 'adult';
    $status = 'pending';
    $notes = trim($_POST['notes'] ?? '');
    $notes = '[Added from front-desk dashboard]' . ($notes !== '' ? ' ' . $notes : '');
    // trial_members.source is an ENUM without 'dashboard'; use 'admin' like the admin handler (no schema change allowed)
    $source = 'admin';
    if ($first === '' || $last === '' || $email === '' || $phone === '') return ['success' => false, 'message' => 'Please fill in all required fields'];
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return ['success' => false, 'message' => 'Please enter a valid email address'];
    $override = trial_request_override_flag($_POST['override'] ?? '');
    $cid = (int) ($_POST['class_id'] ?? 0); $date = $_POST['booking_date'] ?? '';
    if ($cid > 0 && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $block = trial_admin_trial_cap_block($link, $cid, $date, $override);
        if ($block) {
            return ['success' => false, 'needs_override' => true, 'message' => $block['message'], 'trial_count' => $block['trial_count'] ?? 0];
        }
    }
    $existing = trial_fetch_member_by_email($link, $email);
    if ($existing) {
        $tid = (int) $existing['id'];
        $st = mysqli_prepare($link, "UPDATE trial_members SET first_name = ?, last_name = ?, phone_number = ?, age = ?, line_id = ?, member_type = ?, notes = ? WHERE id = ?");
        if (!$st) return ['success' => false, 'message' => 'DB error'];
        mysqli_stmt_bind_param($st, 'sssisssi', $first, $last, $phone, $age, $line, $mtype, $notes, $tid);
        if (!mysqli_stmt_execute($st)) { $e = mysqli_stmt_error($st); mysqli_stmt_close($st); return ['success' => false, 'message' => 'Failed to update trial member: ' . $e]; }
        mysqli_stmt_close($st);
        $msg = "Trial reused: $first $last";
    } else {
        $st = mysqli_prepare($link, "INSERT INTO trial_members (first_name, last_name, email, phone_number, age, line_id, member_type, status, notes, source, admin_viewed_at)
                                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        if (!$st) return ['success' => false, 'message' => 'DB error'];
        mysqli_stmt_bind_param($st, 'ssssssssss', $first, $last, $email, $phone, $age, $line, $mtype, $status, $notes, $source);
        if (!mysqli_stmt_execute($st)) { $e = mysqli_stmt_error($st); mysqli_stmt_close($st); return ['success' => false, 'message' => 'Failed to create trial member: ' . $e]; }
        $tid = mysqli_insert_id($link); mysqli_stmt_close($st);
        $msg = "Trial added: $first $last";
    }
    if ($cid > 0 && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $err = null;
        if (strtotime($date) < strtotime(date('Y-m-d'))) $err = 'Cannot assign to a class in the past';
        $cls = $err ? null : q1("SELECT name, member_types, capacity FROM classes WHERE id = ? AND is_active = 1", 'i', [$cid]);
        if (!$err && !$cls) $err = 'Class not found or inactive';
        if (!$err) {
            $types = json_decode($cls['member_types'] ?? '[]', true);
            if (!empty($types) && !in_array($mtype, $types)) $err = 'This member type is not allowed for this class';
        }
        if (!$err) {
            $c = q1("SELECT (SELECT COUNT(*) FROM bookings WHERE class_id = ? AND booking_date = ?) + (SELECT COUNT(*) FROM trial_bookings WHERE class_id = ? AND booking_date = ? AND status = 'scheduled') AS n", 'isis', [$cid, $date, $cid, $date]);
            if ((int) ($c['n'] ?? 0) >= (int) $cls['capacity']) $err = 'This class is already at full capacity for the selected date';
        }
        if (!$err) {
            mysqli_begin_transaction($link);
            $token = bin2hex(random_bytes(32));
            $saved = trial_insert_or_revive_scheduled($link, $tid, $cid, $date, $token, '');
            if (!empty($saved['ok'])) {
                $st2 = mysqli_prepare($link, "UPDATE trial_members SET status = 'scheduled', updated_at = NOW() WHERE id = ? AND status = 'pending'");
                mysqli_stmt_bind_param($st2, 'i', $tid); mysqli_stmt_execute($st2); mysqli_stmt_close($st2);
                mysqli_commit($link);
                $msg .= ' · booked into ' . $cls['name'] . ' on ' . date('D j M', strtotime($date));
            } else {
                mysqli_rollback($link);
                $err = !empty($saved['duplicate']) ? 'Already assigned to this class on this date' : 'Failed to assign trial member to class';
            }
        }
        if ($err) return ['success' => true, 'id' => $tid, 'message' => $msg . ' (not booked: ' . $err . ')', 'warn' => true];
    }
    return ['success' => true, 'id' => $tid, 'message' => $msg];
}

/* ===================== JSON actions ===================== */
switch ($action) {
    case 'class':
        $cid = (int) ($_GET['id'] ?? 0); $cd = (string) ($_GET['date'] ?? '');
        $dt = DateTime::createFromFormat('!Y-m-d', $cd);
        if (!$cid || !$dt || $dt->format('Y-m-d') !== $cd) dash_json(['success' => false, 'message' => 'Bad class/date'], 422);
        $r = q1("SELECT c.id, c.name, c.name_zh, c.start_time, c.end_time, c.capacity, c.class_type, c.program, u.first_name AS coach_first, u.nickname AS coach_nick
                 FROM classes c LEFT JOIN users u ON u.id = c.coach_id WHERE c.id = ?", 'i', [$cid]);
        if (!$r) dash_json(['success' => false, 'message' => 'Class not found'], 404);
        $c = ['id' => (int) $r['id'], 'date' => $cd, 'name' => $r['name'], 'name_zh' => $r['name_zh'],
            'start' => substr($r['start_time'], 0, 5), 'end' => substr($r['end_time'], 0, 5), 'capacity' => (int) $r['capacity'],
            'type' => $r['class_type'], 'program' => $r['program'], 'coach' => $r['coach_nick'] ?: $r['coach_first']];
        $c['start_ts'] = strtotime($cd . ' ' . $c['start']); $c['end_ts'] = strtotime($cd . ' ' . $c['end']);
        dash_json(['success' => true, 'detail' => dash_class_detail($c)]);
    case 'data':
        $d = dash_public((int) ($_GET['week'] ?? 0));
        $d['unlocked'] = !empty($_SESSION['dash_unlocked']) && time() - ($_SESSION['dash_last_activity'] ?? 0) <= DASH_IDLE_LOCK;
        if (isset($_GET['debug'])) $d['warnings'] = $DASH_WARN;
        dash_json($d);
    case 'unlock':
        require_post_csrf();
        $f = $_SESSION['dash_pin_fail'] ?? ['n' => 0, 't' => 0];
        if ($f['n'] >= 5 && time() - $f['t'] < 300) dash_json(['success' => false, 'message' => 'Too many tries. Wait 5 minutes.']);
        if (hash_equals(DASH_PIN, (string) ($_POST['pin'] ?? ''))) {
            $_SESSION['dash_unlocked'] = true; $_SESSION['dash_last_activity'] = time(); unset($_SESSION['dash_pin_fail']);
            dash_json(['success' => true]);
        }
        $_SESSION['dash_pin_fail'] = ['n' => $f['n'] + 1, 't' => time()];
        dash_json(['success' => false, 'message' => 'Wrong PIN']);
    case 'lock':
        require_post_csrf(); unset($_SESSION['dash_unlocked']); dash_json(['success' => true]);
    case 'private':
        if (!dash_unlocked()) dash_json(['success' => false, 'locked' => true], 403);
        $p = dash_private(); if (isset($_GET['debug'])) $p['warnings'] = $DASH_WARN;
        dash_json(['success' => true] + $p);
    case 'ping':
        dash_json(['success' => dash_unlocked()]);
    case 'add_trial':
        require_post_csrf();
        if (!dash_unlocked()) dash_json(['success' => false, 'locked' => true, 'message' => 'Locked, enter PIN again'], 403);
        dash_json(dash_add_trial());
    case 'notes':
        dash_json(['notes' => dash_notes_update(), 'me' => dash_user_name()]);
    case 'note_add':
        require_post_csrf();
        $text = mb_substr(trim((string) ($_POST['text'] ?? '')), 0, 500);
        if ($text === '') dash_json(['success' => false, 'message' => 'Write something first']);
        $who = mb_substr(trim((string) ($_POST['author'] ?? '')), 0, 40) ?: dash_user_name();
        $id = bin2hex(random_bytes(5));
        $list = dash_notes_update(function ($l) use ($id, $text, $who) { $l[] = ['id' => $id, 'text' => $text, 'author' => $who, 'created' => time(), 'done' => false, 'done_by' => '', 'done_at' => 0]; return $l; });
        dash_json(['success' => true, 'id' => $id, 'notes' => $list]);
    case 'note_done':
    case 'note_delete':
        require_post_csrf();
        $id = (string) ($_POST['id'] ?? ''); $me = dash_user_name(); $del = $action === 'note_delete';
        $list = dash_notes_update(function ($l) use ($id, $me, $del) {
            if ($del) return array_filter($l, fn($n) => $n['id'] !== $id);
            foreach ($l as &$n) if ($n['id'] === $id) { $n['done'] = empty($n['done']); $n['done_by'] = $n['done'] ? $me : ''; $n['done_at'] = $n['done'] ? time() : 0; }
            return $l;
        });
        dash_json(['success' => true, 'notes' => $list]);
    case 'member_search':
        if (!dash_unlocked()) dash_json(['success' => false, 'locked' => true], 403);
        $r = dash_member_search((string) ($_GET['q'] ?? ''));
        $o = ['success' => true, 'results' => $r]; if (isset($_GET['debug'])) $o['warnings'] = $DASH_WARN;
        dash_json($o);
    case 'alerts':
        $now = time();
        $list = array_values(array_filter(dash_alerts_load(), fn($a) => empty($a['ack']) && ($a['snooze_until'] ?? 0) <= $now && $now - ($a['created'] ?? 0) < 86400));
        dash_json(['alerts' => $list]);
    case 'alert_ack':
        require_post_csrf();
        $id = (string) ($_POST['id'] ?? ''); $snooze = (int) ($_POST['snooze'] ?? 0);
        dash_alerts_update(function ($l) use ($id, $snooze) {
            foreach ($l as &$a) if ($a['id'] === $id) { if ($snooze > 0) $a['snooze_until'] = time() + $snooze * 60; else $a['ack'] = true; }
            return $l;
        });
        dash_json(['success' => true]);
    case '':
        break;
    default:
        dash_json(['success' => false, 'message' => 'Unknown action'], 400);
}
$self = htmlspecialchars(basename(__FILE__));
?><!doctype html>
<html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<title>Front desk · Catch Jiu Jitsu</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}html,body{height:100%}
body{font-family:Inter,"Noto Sans TC",system-ui,Arial,sans-serif;background:#f8f9fb;color:#0b3558;font-size:14px;overflow:hidden;user-select:none;-webkit-tap-highlight-color:transparent;display:flex;flex-direction:column}
.top{height:56px;flex:none;background:#fff;border-bottom:1px solid #e7edf3;display:flex;align-items:center;padding:0 20px;gap:14px}
.lg{width:30px;height:30px;border-radius:50%;background:#e6efff;color:#006bff;display:grid;place-items:center;font-weight:700;font-size:12px}.top b{font-size:15px}
.sp{margin-left:auto;display:flex;gap:10px;align-items:center}.chip{border:1px solid #d4e0ed;border-radius:8px;padding:6px 10px;color:#476788;font-size:13px;white-space:nowrap}
.clk{font-size:22px;font-weight:700;margin-left:6px;font-variant-numeric:tabular-nums}.lock{border:1px solid #d4e0ed;border-radius:8px;width:36px;height:36px;display:grid;place-items:center;background:#fff;font-size:16px;cursor:pointer}
.main{flex:1;display:grid;grid-template-columns:minmax(0,1fr) clamp(330px,34vw,430px);gap:14px;padding:14px 14px 0;min-height:0}
.card{background:#fff;border:1px solid #e7edf3;border-radius:10px;overflow:hidden;display:flex;flex-direction:column;min-height:0}
.ch{padding:14px 20px;border-bottom:1px solid #e7edf3;font-size:17px;font-weight:600;display:flex;align-items:center;gap:10px;flex:none}.ch .r{margin-left:auto;font-size:13px;font-weight:400;color:#476788}
.scroll{overflow-y:auto;flex:1;min-height:0}.list{padding:4px 20px 16px}
.day{margin:14px 0 8px;font-size:15px;font-weight:600}.day span{color:#476788;font-weight:400}.today{background:#e6efff;color:#006bff;border-radius:4px;padding:2px 8px;font-size:12px;margin-left:6px;font-weight:500}
.grp{border:1px solid #d4e0ed;border-radius:8px;overflow:hidden}.empty{padding:14px;color:#476788}
.ev{display:flex;align-items:center;border-left:6px solid #2fb36d;padding:10px 14px;border-bottom:1px solid #e7edf3;cursor:pointer}.ev:last-child{border-bottom:0}
.ev .n{font-size:15px;font-weight:600}.ev .n i{font-style:normal;font-weight:400;color:#476788;font-size:13px}.ev .t{color:#476788;font-size:13px;margin-top:3px}
.ev .c{margin-left:auto;text-align:right;font-size:13px;color:#476788}.ev .c b{display:block;font-size:15px;color:#0b3558}
.ev.sel{outline:2px solid #006bff;outline-offset:-2px;background:#f2f7ff}.ev.past{opacity:.45}.tag{font-size:11px;color:#476788;font-weight:600}
.dp{padding:18px 22px}.k{font-size:12px;color:#476788;font-weight:600;letter-spacing:.3px;text-transform:uppercase}
.st{color:#006bff;font-weight:600;font-size:13px}.dp h2{font-size:20px;margin:6px 0 4px}.m{color:#476788;line-height:1.6}
.cd{display:flex;align-items:baseline;gap:10px;margin:12px 0;padding:12px 14px;border:1px solid #d4e0ed;border-radius:8px}.cd b{font-size:34px;color:#006bff;font-variant-numeric:tabular-nums}
.tabs{display:flex;gap:22px;border-bottom:1px solid #e7edf3}.tabs span{padding:8px 0;color:#476788;cursor:pointer}.tabs .a{color:#0b3558;border-bottom:3px solid #006bff;font-weight:600}
.ih{display:flex;align-items:center;margin:12px 0 6px}.ih b{font-size:15px}.ih span{margin-left:8px;color:#476788;font-size:12px}
.p{display:flex;align-items:center;gap:10px;padding:7px 0;border-bottom:1px solid #f0f3f7}.av{width:28px;height:28px;flex:none;border-radius:50%;display:grid;place-items:center;font-size:11px;font-weight:700;background:#e6efff;color:#006bff}
.p small{color:#476788;display:block;font-size:11px}.x{margin-left:auto;font-size:11px;padding:2px 8px;border-radius:10px}
.trial{background:#fff8e6}.trial .av{background:#ffe8a3;color:#8a5a00}.x.tr{background:#ffb800;color:#fff;font-weight:700}.x.wl{border:1px solid #d4e0ed;color:#476788}
.x.att{background:#e3f6ea;color:#1a7f45;font-weight:600}.x.no{border:1px solid #d4e0ed;color:#94a3b8}
.wk{display:flex;align-items:center;gap:6px;padding:10px 20px 0;font-size:13px}.wk button{border:1px solid #d4e0ed;background:#fff;color:#0b3558;border-radius:6px;padding:4px 10px;font:inherit;cursor:pointer}.wk button:hover{background:#f0f3f7}.wk button.a{background:#006bff;border-color:#006bff;color:#fff}.wk span{margin-left:auto;color:#476788}
.tk{height:52px;flex:none;margin:0 14px;display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:12px;font-size:14px;color:#476788;min-width:0}
.tk .it{display:flex;align-items:center;gap:10px;background:#fff;border:1px solid #e7edf3;border-radius:8px;padding:5px 12px;min-width:0;height:44px}
.tqh{display:flex;align-items:center;gap:6px;flex:none;white-space:nowrap}.tqh .k{margin:0}.ks{display:none}
.tq{display:flex;align-items:center;gap:6px;padding-left:10px;border-left:1px solid #e7edf3;flex:1 1 0;min-width:0}.tq img{width:30px;height:30px;border-radius:6px;object-fit:cover;flex:none}
.tq .lb{background:#e6efff;color:#006bff;border-radius:4px;padding:1px 6px;font-size:11px;font-weight:700;flex:none}.tt{min-width:0;flex:1}
.tq b,.tq small{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.tq b{line-height:1.2;color:#0b3558}.tq small{font-size:11px;color:#476788;line-height:1.15}
.evc{max-width:clamp(200px,24vw,320px);white-space:nowrap}.evc .et{overflow:hidden;text-overflow:ellipsis;min-width:0;flex:1}.evc .ed{flex:none}.tk b{color:#0b3558}
.btn{background:#006bff;color:#fff;border:0;border-radius:40px;padding:9px 18px;font-weight:600;font-size:14px;cursor:pointer}.btn2{background:#fff;border:1px solid #476788;border-radius:40px;padding:8px 14px;font-size:13px;color:#0b3558;cursor:pointer}
.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;padding:14px 20px}.s{border:1px solid #e7edf3;border-radius:8px;padding:10px 14px}.s b{font-size:26px;display:block;margin-top:2px}.s small{color:#476788}
.pg{display:grid;grid-template-columns:1fr 1fr;gap:6px 18px;padding:0 20px 16px}
.row{display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid #f0f3f7}.row .r{margin-left:auto;font-size:13px;white-space:nowrap}.row .sub{color:#476788;font-size:12px}
.red{color:#c8372d}.grn{color:#1a8754}.bar{height:12px;border-radius:6px;background:#e7edf3;margin:6px 0 10px}.bar i{display:block;height:12px;border-radius:6px}
.ov{position:fixed;inset:0;background:#0b355833;z-index:10;display:none;align-items:flex-start;justify-content:center;padding-top:70px}.ov.on{display:flex}
.modal{background:#fff;border-radius:12px;border:1px solid #d4e0ed;box-shadow:0 12px 40px #0b355840;padding:22px;width:520px}
.al{width:640px;border-left:6px solid #006bff;display:flex;gap:16px}.al.urgent{border-left-color:#c8372d}.al.warn{border-left-color:#ffb800}
.al .ic{width:42px;height:42px;flex:none;border-radius:50%;background:#e6efff;display:grid;place-items:center;font-size:22px}.al h3{font-size:17px;margin:2px 0 4px}
.pin{display:flex;gap:10px;justify-content:center;margin:16px 0}.pin i{width:16px;height:16px;border-radius:50%;border:2px solid #476788}.pin i.f{background:#006bff;border-color:#006bff}
.kp{display:grid;grid-template-columns:repeat(3,1fr);gap:10px}.kp button{height:56px;font-size:22px;border:1px solid #d4e0ed;border-radius:10px;background:#fff;color:#0b3558}
.fm{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:12px}.fm label{font-size:12px;color:#476788;font-weight:600}.fm input,.fm select,.fm textarea{width:100%;margin-top:4px;border:1px solid #d4e0ed;border-radius:8px;padding:9px;font-size:15px;color:#0b3558;font-family:inherit}.fm .w{grid-column:1/3}
.err{color:#c8372d;min-height:18px;margin-top:8px;font-size:13px}
.toast{position:fixed;bottom:56px;left:50%;transform:translateX(-50%);background:#0b3558;color:#fff;padding:10px 18px;border-radius:30px;z-index:30;display:none}
.hide{display:none!important}
.top b,.top .lg{flex:none}#viewname{white-space:nowrap}.top{min-width:0}.sp{min-width:0}
.ch .r{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;min-width:0}.ch .btn,.ch .btn2{flex:none;white-space:nowrap}
.stats .s,.row>div{min-width:0}.row b,.row .sub{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
@media (max-width:1150px){.kl{display:none}.ks{display:inline}.top{padding:0 14px;gap:10px}.sp{gap:8px}.chip{padding:5px 8px;font-size:12px}.clk{font-size:20px}
 .main{gap:10px;padding:10px 10px 0}.tk{margin:0 10px;gap:10px}.ch{padding:12px 14px}.list{padding:4px 14px 14px}.dp{padding:14px 16px}
 .stats{padding:12px 14px;gap:8px}.s b{font-size:22px}.pg{padding:0 14px 14px;gap:4px 14px}.cd b{font-size:28px}.dp h2{font-size:18px}
 .ch .btn,.ch .btn2{padding:7px 12px;font-size:13px}#idle{font-size:12px}}
@media (max-width:900px){#viewname{display:none}.tqh{display:none}}
/* belt colours from app/member-update */
.bw{background:#f1f5f9;border:1px solid #cbd5e1}.b-blue{background:#3b82f6}.b-purple{background:#a855f7}.b-brown{background:#92400e}.b-black{background:#1e293b}.b-yellow{background:#facc15}.b-orange{background:#f97316}.b-green{background:#22c55e}.b-grey,.b-gray{background:#94a3b8}
.b-grey-white{background:linear-gradient(90deg,#94a3b8 50%,#f1f5f9 50%)}.b-grey-black{background:linear-gradient(90deg,#94a3b8 50%,#0f172a 50%)}.b-yellow-white{background:linear-gradient(90deg,#facc15 50%,#f1f5f9 50%)}.b-yellow-black{background:linear-gradient(90deg,#facc15 50%,#0f172a 50%)}
.b-green-white{background:linear-gradient(90deg,#22c55e 50%,#f1f5f9 50%)}.b-green-black{background:linear-gradient(90deg,#22c55e 50%,#0f172a 50%)}.b-orange-white{background:linear-gradient(90deg,#f97316 50%,#f1f5f9 50%)}.b-orange-black{background:linear-gradient(90deg,#f97316 50%,#0f172a 50%)}
.belt{display:inline-flex;align-items:stretch;width:64px;height:12px;border-radius:3px;overflow:hidden;vertical-align:middle;box-shadow:inset 0 0 0 1px #0b355822;flex:none}.belt .bc{flex:1}.belt .tab{width:22px;background:#111827;display:flex;gap:2px;align-items:stretch;justify-content:flex-end;padding:0 2px}.belt.blk .tab{background:#c8372d}.belt .tab i{width:3px;background:#fff}
.belt.lg{width:120px;height:20px;border-radius:4px}.belt.lg .tab{width:40px;gap:4px;padding:0 4px}.belt.lg .tab i{width:5px}
.bl{display:inline-flex;align-items:center;gap:6px;color:#476788;font-size:12px}
.ava{width:32px;height:32px;flex:none;border-radius:50%;padding:2px;background:var(--rc,#d4e0ed)}.ava img,.ava span{width:100%;height:100%;border-radius:50%;object-fit:cover;display:grid;place-items:center;background:#e6efff;color:#006bff;font-size:11px;font-weight:700;border:2px solid #fff}
.ava.lg{width:64px;height:64px;padding:3px}.ava.lg span{font-size:20px}
.kc{display:inline-block;border-radius:10px;padding:1px 8px;font-size:11px;font-weight:700;background:#fff4d6;color:#8a5a00;border:1px solid #f5d27a}
.cl-bar{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:10px}.cl-bar button{border:1px solid #d4e0ed;background:#fff;border-radius:8px;padding:6px 12px;color:#0b3558;cursor:pointer;font-size:13px}.cl-bar button.a{background:#006bff;border-color:#006bff;color:#fff}.cl-bar .lbl{margin-left:auto;font-weight:600}
.cl-st{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin-bottom:10px}.cl-st div{border:1px solid #e7edf3;border-radius:8px;padding:8px 10px}.cl-st small{display:block;color:#476788;font-size:11px;font-weight:600;text-transform:uppercase}.cl-st b{font-size:18px}.cl-st span{display:block;font-size:12px;color:#476788}.cl-st .w b{color:#c2410c}
.cl-leg{display:flex;gap:14px;font-size:12px;color:#476788;margin:4px 0}.cl-leg i{display:inline-block;width:14px;height:3px;vertical-align:middle;margin-right:4px}
#clchart svg{width:100%;height:auto;display:block}.cl-empty{padding:40px 0;text-align:center;color:#476788}
.cl-cal{display:grid;grid-template-columns:repeat(7,1fr);gap:4px;margin-top:12px}.cl-cal .h{font-size:11px;color:#476788;text-align:center;font-weight:600}.cl-cal .d{border-radius:6px;padding:4px 6px;min-height:52px;font-size:11px;cursor:pointer;border:1px solid #e7edf3}.cl-cal .d b{font-size:13px}.cl-cal .d.nd{background:#f8f9fb;color:#9aaabb;cursor:default}.cl-cal .d.td{outline:2px solid #006bff}
#gym{cursor:pointer}
.ctabs{display:flex;gap:20px}.ctabs span{padding:4px 0;color:#476788;font-weight:500;cursor:pointer;font-size:16px}.ctabs .a{color:#0b3558;font-weight:600;border-bottom:3px solid #006bff}
.cnt{background:#e6efff;color:#006bff;border-radius:10px;padding:0 7px;font-size:12px;margin-left:4px}
.nadd{display:flex;gap:8px;padding:12px 20px;border-bottom:1px solid #e7edf3}.nadd input{border:1px solid #d4e0ed;border-radius:8px;padding:9px 10px;font-size:15px;color:#0b3558;font-family:inherit}
.note{display:flex;gap:12px;align-items:flex-start;border:1px solid #d4e0ed;border-left:6px solid #ffb800;border-radius:8px;padding:10px 12px;margin-top:10px;background:#fff}
.note.done{opacity:.5;border-left-color:#2fb36d}.note.done .tx{text-decoration:line-through}.note .tx{font-size:15px;white-space:pre-wrap;word-break:break-word}.note small{color:#476788;font-size:12px}
.note .acts{margin-left:auto;display:flex;gap:6px;flex:none}.ib{border:1px solid #d4e0ed;background:#fff;border-radius:8px;width:34px;height:34px;font-size:15px;cursor:pointer}
.srch{width:100%;border:1px solid #d4e0ed;border-radius:8px;padding:11px 12px;font-size:16px;color:#0b3558;font-family:inherit}
.res{max-height:560px;overflow-y:auto;margin-top:10px}.mr{display:flex;align-items:center;gap:10px;padding:9px 6px;border-bottom:1px solid #f0f3f7;cursor:pointer}.mr:hover,.mr.sel{background:#f2f7ff}
.mr .r{margin-left:auto;text-align:right;font-size:12px;color:#476788}.pill{display:inline-block;border-radius:10px;padding:1px 8px;font-size:11px;font-weight:700}
.p-Active{background:#e3f5ea;color:#1a8754}.p-Expired{background:#fde8e6;color:#c8372d}.p-Frozen{background:#e6efff;color:#006bff}.p-No{background:#f0f3f7;color:#476788}
.mdet{margin-top:12px;border:1px solid #d4e0ed;border-radius:10px;padding:14px 16px}.mdet .g{display:grid;grid-template-columns:1fr 1fr;gap:8px 18px;margin-top:10px}.mdet .g div{font-size:14px}.mdet .g small{display:block;color:#476788;font-size:11px;font-weight:600;text-transform:uppercase}
</style></head><body>
<div class="top"><div class="lg">CJJ</div><b>Catch Jiu Jitsu</b><span style="color:#476788" id="viewname">· Front desk</span>
 <div class="sp"><span class="chip" id="wx">Kaohsiung …</span><span class="chip" id="gym">🌡 Mat room …</span><span style="color:#476788" id="date"></span><span class="clk" id="clk"></span><button class="lock" id="lockbtn">🔒</button></div></div>

<div class="main" id="pub">
 <div class="card"><div class="ch"><div class="ctabs"><span id="tb-s" class="a" onclick="ltab('s')">Class schedule</span><span id="tb-n" onclick="ltab('n')">Desk notes<span class="cnt" id="ncnt">0</span></span><span id="tb-c" onclick="ltab('c')">Mat climate</span></div><span class="r" id="upd"></span></div>
  <div class="scroll" id="pane-s"><div class="wk"><button onclick="wk(WEEK-1)">‹ Prev week</button><button id="wk0" onclick="wk(0)">This week</button><button onclick="wk(WEEK+1)">Next week ›</button><span id="wkl"></span></div><div class="list" id="sched"></div></div>
  <div class="hide" id="pane-n" style="display:flex;flex-direction:column;flex:1;min-height:0"><form class="nadd" id="nf" autocomplete="off"><input name="text" id="ntext" placeholder="Handover note, e.g. Kevin paid cash NT$600, receipt in drawer" style="flex:1" maxlength="500"><input name="author" id="nauth" placeholder="Name" style="width:120px" maxlength="40"><button class="btn" type="submit">Add</button></form>
  <div class="scroll"><div class="list" id="nlist"></div></div></div>
  <div class="scroll hide" id="pane-c" style="padding:12px 20px"><div class="cl-bar"><button id="cr-day" onclick="clRange('day')">Day</button><button id="cr-week" onclick="clRange('week')">Week</button><button id="cr-month" onclick="clRange('month')">Month</button><button id="cr-year" onclick="clRange('year')">Year</button>
   <button onclick="clGo(CL.prev)">‹</button><button onclick="clGo(null)">Now</button><button onclick="clGo(CL.next)">›</button><span class="lbl" id="cllbl"></span></div>
   <div class="cl-st" id="clst"></div><div class="cl-leg"><span><i style="background:#ef4444"></i>Temp °C</span><span><i style="background:#f59e0b"></i>Feels like °C</span><span><i style="background:#006bff"></i>Humidity %</span><span><i style="background:#fde8e6;height:10px"></i>Above alert limit</span></div>
   <div id="clchart"></div><div id="clcal"></div></div></div>
 <div class="card dp" id="detail"></div>
</div>

<div class="main hide" id="priv">
 <div class="card"><div class="ch" style="white-space:nowrap"><span style="flex:none">Owner view</span><span class="r" id="idle"></span><button class="btn2" onclick="openFind()">🔍 Find member</button><button class="btn" onclick="openTrial()">+ Add trial</button></div>
  <div class="scroll"><div class="stats" id="pstats"></div><div class="pg" id="plists"></div></div></div>
 <div class="card dp"><div class="scroll" id="pmoney"></div></div>
</div>

<div class="tk" id="tkr"></div>

<div class="ov" id="pinov"><div class="modal" style="width:340px;text-align:center"><div class="k">Owner view</div><h3 style="margin-top:6px">Enter PIN</h3>
 <div class="pin" id="dots"></div><div class="kp" id="kp"></div><div class="err" id="pinerr"></div><button class="btn2" onclick="closeOv('pinov')">Cancel</button></div></div>

<div class="ov" id="trialov"><div class="modal"><div style="display:flex;align-items:center"><h3>Add trial member</h3><button class="btn2" style="margin-left:auto" onclick="closeOv('trialov')">✕</button></div>
 <form id="tf" class="fm" autocomplete="off">
  <div><label>First name *<input name="first_name" required></label></div><div><label>Last name *<input name="last_name" required></label></div>
  <div><label>Email *<input name="email" type="email" required></label></div><div><label>Phone *<input name="phone_number" type="tel" required></label></div>
  <div><label>Age<input name="age" type="number" min="3" max="99"></label></div><div><label>LINE ID<input name="line_id"></label></div>
  <div><label>Type<select name="member_type"><option value="adult">Adult</option><option value="child">Child</option><option value="girls">Girls</option></select></label></div>
  <div><label>Book into class (optional)<select name="slot" id="slot"><option value="">— no class yet —</option></select></label></div>
  <div class="w"><label>Notes<textarea name="notes" rows="2"></textarea></label></div>
  <div class="w" style="display:flex;gap:10px;align-items:center"><button class="btn" type="submit">Save trial</button><span class="err" id="terr"></span></div>
 </form></div></div>

<div class="ov" id="findov"><div class="modal" style="width:640px"><div style="display:flex;align-items:center"><h3>Find member</h3><button class="btn2" style="margin-left:auto" onclick="closeOv('findov')">✕</button></div>
 <input class="srch" id="fq" placeholder="Name, 中文名, email or phone" style="margin-top:12px" autocomplete="off"><div class="res" id="fres"><div class="m" style="padding:8px 0">Type at least 2 characters</div></div></div></div>
<div class="ov" id="memov" style="z-index:12;align-items:center;padding-top:0"><div class="modal" id="memcard" style="width:600px;padding:0;overflow:hidden;border-radius:14px;box-shadow:0 20px 60px #0b355855"></div></div>
<div class="ov" id="alov"><div class="modal al" id="albox"><div class="ic">🤖</div><div style="flex:1"><div class="k" id="alk" style="color:#c8372d">Grok Bot alert</div><h3 id="alt"></h3><div class="m" id="alm"></div>
 <div style="display:flex;gap:10px;margin-top:14px"><button class="btn" onclick="ackAlert(0)">Got it</button><button class="btn2" onclick="ackAlert(15)">Remind me in 15 min</button></div></div></div></div>
<div class="toast" id="toast"></div>

<script>
const SELF=<?= json_encode($self) ?>, CSRF=<?= json_encode($CSRF) ?>, ESP=<?= json_encode(DASH_ESP_URL) ?>, ENV_API=<?= json_encode(DASH_ENV_API) ?>, ENV_HIST=<?= json_encode(DASH_ENV_HIST) ?>, IDLE=<?= (int) DASH_IDLE_LOCK ?>;
const $=id=>document.getElementById(id), esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const ini=n=>(String(n||'?').split(/\s+/).filter(w=>/^\p{L}/u.test(w)).slice(0,2).map(w=>[...w][0]).join('')||'?').toUpperCase();
const COL={no_gi:'#e55cff',bjj:'#006bff',junior:'#2fb36d',youth:'#2fb36d',judo:'#f59e0b',mixed:'#14b8a6'};
let WEEK=0, DET={}, CUR=null, D=null, sel=null, tab='booked', P=null, lastAct=Date.now(), skew=0, curAlert=null;
async function api(a,body){const o=body?{method:'POST',body:new URLSearchParams({...body,csrf:CSRF})}:{};const r=await fetch(SELF+'?action='+a+'&_='+Date.now(),{credentials:'same-origin',...o});
 if(r.status===401){location.reload();throw 'login'}return r.json()}
function toast(t){const e=$('toast');e.textContent=t;e.style.display='block';clearTimeout(e._t);e._t=setTimeout(()=>e.style.display='none',4000)}
function closeOv(id){$(id).classList.remove('on')}
function nowS(){return Date.now()/1000+skew}
function fmtCd(s){s=Math.max(0,Math.floor(s));const h=Math.floor(s/3600),m=Math.floor(s%3600/60),x=s%60;return(h?h+':'+String(m).padStart(2,'0'):m)+':'+String(x).padStart(2,'0')}

function clock(){const d=new Date(nowS()*1000);$('clk').textContent=d.toLocaleTimeString('en-GB',{hour:'2-digit',minute:'2-digit',timeZone:'Asia/Taipei'});
 $('date').textContent=d.toLocaleDateString('en-GB',{weekday:'short',day:'numeric',month:'short',timeZone:'Asia/Taipei'});
 const c=document.querySelector('#cd');if(c&&c.dataset.t){const left=c.dataset.t-nowS();c.textContent=fmtCd(left>0?left:c.dataset.e-nowS())}
 if(!$('priv').classList.contains('hide')){const left=IDLE-Math.floor((Date.now()-lastAct)/1000);$('idle').textContent='returns to front desk in 0:'+String(Math.max(0,left)).padStart(2,'0');if(left<=0)lock()}}

async function load(){try{const d=await api('data&week='+WEEK);skew=d.now-Date.now()/1000;D=d;renderPub()}catch(e){$('upd').textContent='offline · retrying'}}
function wk(w){WEEK=w;sel=null;DET={};$('sched').innerHTML='<div class="m" style="padding:8px 0">Loading…</div>';load()}
function renderPub(){const t=nowS();let h='';const td=new Date(t*1000).toLocaleDateString('en-CA',{timeZone:'Asia/Taipei'});
 $('wk0').classList.toggle('a',WEEK==0);$('wkl').textContent=WEEK==0?'Today + 2 days':D.days.length?D.days[0].label+' – '+D.days[D.days.length-1].label+(WEEK<0?' · '+(-WEEK)+' week'+(WEEK<-1?'s':'')+' ago':''):'';
 D.days.forEach((day,i)=>{h+=`<div class="day">${day.dow} <span>${day.label}</span>${day.date==td?'<span class="today">Today</span>':WEEK==0&&i==1?' <span style="font-size:12px">· Tomorrow</span>':''}</div>`;
  if(!day.classes.length){h+='<div class="grp"><div class="empty">No classes</div></div>';return}
  h+='<div class="grp">'+day.classes.map(c=>{const past=c.end_ts<t, isNext=D.next&&D.next.id==c.id&&D.next.date==c.date, live=c.start_ts<=t&&c.end_ts>t;
   const key=c.id+'|'+c.date, tag=past?'Finished':live?'In progress':isNext?'Next':'';const tr=c.trials?` · ${c.trials} trial${c.trials>1?'s':''}`:'';
   return `<div class="ev ${past?'past':''} ${(sel?sel==key:isNext)?'sel':''}" style="border-left-color:${past?'#94a3b8':COL[c.type]||'#2fb36d'}" onclick="pick('${key}')">
   <div>${tag||tr?`<div class="tag">${tag}${tr}</div>`:''}<div class="n">${esc(c.name)}${c.coach?` <i>with ${esc(c.coach)}</i>`:''}</div><div class="t">${c.start} – ${c.end}${c.waitlist?` · ${c.waitlist} waitlist`:''}</div></div>
   <div class="c"><b>${c.booked+c.trials}/${c.capacity}</b>booked</div></div>`}).join('')+'</div>'});
 $('sched').innerHTML=h;$('upd').textContent='updated '+new Date().toLocaleTimeString('en-GB',{hour:'2-digit',minute:'2-digit'});
 renderDetail();

 let r='';if(D.technique&&D.technique.length)r+=`<div class="it tqw"><span class="tqh">🥋 <span class="k"><span class="kl">Technique of the week</span><span class="ks">Technique</span></span></span>${D.technique.map(t=>`<span class="tq">${t.image?`<img src="${esc(t.image)}" alt="">`:''}${t.label?`<span class="lb">${t.label}</span>`:''}<span class="tt"><b>${esc(t.en||t.zh)}</b>${t.en&&t.zh?`<small>${esc(t.zh)}</small>`:''}</span></span>`).join('')}</div>`;
 if(D.upcoming[0]){const u=D.upcoming[0],days=Math.round((new Date(u.date+'T00:00:00+08:00')-new Date(new Date(nowS()*1000).toLocaleDateString('en-CA',{timeZone:'Asia/Taipei'})+'T00:00:00+08:00'))/864e5);
  r+=`<div class="it evc"><span>${u.kind=='competition'?'🏆':'📅'}</span><span class="et" title="${esc(u.title)}">${esc(u.title)}</span><span class="ed">${days<=0?'<b>today</b>':days==1?'<b>tomorrow</b>':`in <b>${days} days</b>`}</span></div>`}
 $('tkr').innerHTML=r}
function pick(k){sel=(D.next&&k==D.next.id+'|'+D.next.date)?null:k;tab='booked';renderPub();if(sel)fetchDet(sel)}
async function fetchDet(k){const [id,dt]=k.split('|');try{const r=await api('class&id='+id+'&date='+dt);if(r.success){DET[k]=r.detail;if(sel==k)renderDetail()}}catch(e){}}
function renderDetail(){const el=$('detail');let c=D.next,isNext=true;CUR=null;
 if(sel){const [id,dt]=sel.split('|');c=null;D.days.forEach(d=>d.classes.forEach(x=>{if(x.id==id&&x.date==dt)c=x}));if(!c)c=DET[sel]||null;isNext=!!(c&&D.next&&c.id==D.next.id&&c.date==D.next.date);if(isNext)c=D.next;else if(c&&DET[sel])c={...c,...DET[sel]}}
 if(!c){el.innerHTML=WEEK==0?'<div class="st">● Schedule</div><h2>No more classes</h2><div class="m">Nothing scheduled in the next 3 days.</div>':'<div class="st">● Schedule</div><h2>Pick a class</h2><div class="m">Click any class to see who was booked in.</div>';return}
 CUR=c;const done=c.end_ts<nowS(),na=c.members?c.members.filter(p=>p.attended).length:0;
 const t=nowS(),live=c.start_ts<=t;const d=new Date(c.date+'T12:00:00+08:00').toLocaleDateString('en-GB',{weekday:'long',day:'numeric',month:'long'});
 let h=`<div class="st">● ${isNext?(live?'In progress':'Next class'):'Selected class'}</div><h2>${esc(c.name)}</h2><div class="m">${d}<br>${c.start} – ${c.end}${c.coach?' · Coach '+esc(c.coach):''}</div>`;
 if(isNext)h+=`<div class="cd"><b id="cd" data-t="${live?0:c.start_ts}" data-e="${c.end_ts}">${fmtCd(live?c.end_ts-t:c.start_ts-t)}</b><span style="color:#476788">${live?'until class ends':'until start'}</span></div>`;
 else h+=`<div class="cd"><b>${c.booked+c.trials}/${c.capacity}</b><span style="color:#476788">booked${c.trials?' · '+c.trials+' trials':''}${c.waitlist?' · '+c.waitlist+' waitlist':''}</span></div>`;
 if(!c.members)h+='<div class="m" style="padding:8px 0">Loading bookings…</div>';
 if(c.members){const tw=`<div class="tabs"><span class="${tab=='booked'?'a':''}" onclick="tab='booked';renderDetail()">Booked (${c.members.length+c.trial_list.length})</span><span class="${tab=='wait'?'a':''}" onclick="tab='wait';renderDetail()">Waitlist (${c.wait_list.length})</span></div>`;
  h+=tw+'<div class="scroll" style="max-height:440px">';
  if(tab=='booked'){h+=`<div class="ih"><b>Members</b><span>${c.members.length+c.trial_list.length} of ${c.capacity} spots filled${c.trial_list.length?' · '+c.trial_list.length+' trial'+(c.trial_list.length>1?'s':''):''}${done&&c.members.length?' · '+na+' attended':''}</span></div>`;
   h+=c.trial_list.map(p=>`<div class="p trial"><div class="av">${ini(p.name)}</div><div><b>${esc(p.name)}</b><small>${esc(p.info)}</small></div><span class="x tr">TRIAL</span></div>`).join('');
   h+=c.members.map((p,i)=>`<div class="p" style="cursor:pointer" onclick="showBooked(${i})">${avaHtml(p)}<div><b>${esc(p.name)}</b> ${p.kid_cat?`<span class="kc">${esc(p.kid_cat)}</span>`:''}<div style="margin-top:2px">${beltLine(p.belt_color,p.stripes)}</div></div>${p.attended?'<span class="x att">✓ Attended</span>':done?'<span class="x no">No check-in</span>':''}</div>`).join('');
   if(!c.members.length&&!c.trial_list.length)h+='<div class="m" style="padding:8px 0">No bookings yet</div>'}
  else{h+=c.wait_list.length?c.wait_list.map((p,i)=>`<div class="p"><div class="av" style="background:#f0f3f7;color:#476788">${ini(p.name)}</div><b>${esc(p.name)}</b><span class="x wl">#${i+1}</span></div>`).join(''):'<div class="m" style="padding:8px 0">Nobody waiting</div>'}
  h+='</div>'}
 el.innerHTML=h}

/* weather + gym sensor */
const WX={0:'☀',1:'🌤',2:'⛅',3:'☁',45:'🌫',48:'🌫',51:'🌦',53:'🌦',55:'🌦',61:'🌧',63:'🌧',65:'🌧',80:'🌦',81:'🌧',82:'⛈',95:'⛈',96:'⛈',99:'⛈'};
async function weather(){try{const r=await fetch('https://api.open-meteo.com/v1/forecast?latitude=22.6273&longitude=120.3014&current=temperature_2m,weather_code&timezone=Asia%2FTaipei');const j=await r.json();
 $('wx').textContent=`${WX[j.current.weather_code]||'🌡'} ${Math.round(j.current.temperature_2m)}° Kaohsiung`}catch(e){$('wx').textContent='Kaohsiung —'}}
async function gym(){const g=$('gym');try{const c=new AbortController();setTimeout(()=>c.abort(),6000);const j=await (await fetch(ENV_API,{cache:'no-store',signal:c.signal})).json();
 const l=j&&j.latest;if(!l||j.stale||l.temp_c==null){g.style.display='none';return}
 const hi=l.heat_index_c!=null?Math.round(l.heat_index_c):null;g.style.display='';g.style.opacity=1;
 g.textContent=`🌡 Mat room ${Math.round(l.temp_c)}° · 💧 ${Math.round(l.humidity)}%`+(hi!=null?` · feels ${hi}°`:'');
 g.style.color=(l.temp_c>30||l.humidity>75)?'#c2410c':''}catch(e){g.style.display='none'}}

/* PIN + private */
let pin='';function drawPin(){$('dots').innerHTML=[0,1,2,3].map(i=>`<i class="${i<pin.length?'f':''}"></i>`).join('')}
$('kp').innerHTML=[1,2,3,4,5,6,7,8,9,'⌫',0,'✓'].map(k=>`<button onclick="kp('${k}')">${k}</button>`).join('');
async function kp(k){if(k=='⌫')pin=pin.slice(0,-1);else if(k=='✓'||pin.length>=8){}else pin+=k;drawPin();
 if(k=='✓'||pin.length==4&&k!='⌫'){const r=await api('unlock',{pin});pin='';drawPin();if(r.success){closeOv('pinov');$('pinerr').textContent='';showPriv()}else $('pinerr').textContent=r.message||'Wrong PIN'}}
$('lockbtn').onclick=()=>{if(!$('priv').classList.contains('hide'))lock();else{pin='';drawPin();$('pinerr').textContent='';$('pinov').classList.add('on')}};
async function lock(){$('priv').classList.add('hide');$('pub').classList.remove('hide');$('lockbtn').textContent='🔒';$('viewname').textContent='· Front desk';closeOv('trialov');closeOv('findov');closeOv('memov');P=null;api('lock',{}).catch(()=>{})}
async function showPriv(){lastAct=Date.now();const r=await api('private');if(!r.success){lock();return}P=r;
 $('pub').classList.add('hide');$('priv').classList.remove('hide');$('lockbtn').textContent='🔓';$('viewname').textContent='· Owner view';renderPriv()}
function rows(l,empty){return l.length?l.map(x=>`<div class="row"><div class="av">${ini(x.name)}</div><div><b>${esc(x.name)}</b><div class="sub">${esc(x.sub)}</div></div><span class="r ${x.cls||''}">${esc(x.right)}</span></div>`).join(''):`<div class="m" style="padding:8px 0">${empty}</div>`}
function renderPriv(){const p=P;$('pstats').innerHTML=`<div class="s"><small>Expiring in 7 days</small><b>${p.expiring.length}</b></div><div class="s"><small>Payments due / failed</small><b class="${p.payments_due?'red':''}">${p.payments_due}</b></div><div class="s"><small>Orders waiting</small><b>${p.orders.length}</b></div><div class="s"><small>Frozen</small><b>${p.freezes.length}</b></div>`;
 $('plists').innerHTML=`<div><div class="k" style="margin:4px 0">Expiring memberships</div>${rows(p.expiring,'None this week')}</div><div><div class="k" style="margin:4px 0">Payments</div>${rows(p.payments,'Nothing to show')}</div>
 <div><div class="k" style="margin:10px 0 4px">Orders waiting</div>${rows(p.orders,'No open orders')}</div><div><div class="k" style="margin:10px 0 4px">Freezes</div>${rows(p.freezes,'No active freezes')}</div>`;
 const m=p.month,mx=Math.max(m.income,m.expenses,1),net=m.income-m.expenses,nt=v=>'NT$'+Math.round(v).toLocaleString('en-US');
 $('pmoney').innerHTML=`<div class="st">● ${esc(m.label)} so far</div><h2>Income vs expenses</h2><div class="m">Completed payments vs active expenses (recurring counted once)</div>
 <div style="margin-top:16px"><div style="display:flex"><b>Income</b><b class="grn" style="margin-left:auto">${nt(m.income)}</b></div><div class="bar"><i style="width:${m.income/mx*100}%;background:#006bff"></i></div>
 <div style="display:flex"><b>Expenses</b><b class="red" style="margin-left:auto">${nt(m.expenses)}</b></div><div class="bar"><i style="width:${m.expenses/mx*100}%;background:#c8372d"></i></div>
 <div class="cd" style="justify-content:space-between"><span style="color:#476788">Net</span><b style="color:${net>=0?'#1a8754':'#c8372d'}">${net>=0?'+':'−'}${nt(Math.abs(net))}</b></div></div>
 <div class="k" style="margin-top:12px">Last month (${esc(p.last_month.label)})</div><div class="m">Income ${nt(p.last_month.income)} · Expenses ${nt(p.last_month.expenses)}</div>
 <div class="k" style="margin-top:16px">Top expenses</div>${rows(p.top_expenses,'No expenses logged')}
 <div style="display:flex;gap:10px;margin-top:16px"><button class="btn" onclick="openTrial()">+ Add trial</button><button class="btn2" onclick="lock()">🔒 Lock now</button></div>`;
 $('slot').innerHTML='<option value="">— no class yet —</option>'+p.class_options.map(o=>`<option value="${o.class_id}|${o.date}">${esc(o.label)}</option>`).join('')}
function openTrial(){lastAct=Date.now();$('tf').reset();$('terr').textContent='';$('trialov').classList.add('on')}
$('tf').onsubmit=async e=>{e.preventDefault();lastAct=Date.now();const f=Object.fromEntries(new FormData($('tf')));const [cid,dt]=(f.slot||'|').split('|');delete f.slot;f.class_id=cid||'';f.booking_date=dt||'';
 let r=await api('add_trial',f);if(r.locked){lock();toast('Locked, enter the PIN again');return}
 if(r.needs_override && confirm((r.message||'This class already has 2 scheduled trials.')+'\nAdd another trial anyway?')){f.override='1';r=await api('add_trial',f);if(r.locked){lock();toast('Locked, enter the PIN again');return}}
 if(!r.success){$('terr').textContent=r.message;return}closeOv('trialov');toast(r.message);load();showPriv()};
['pointerdown','keydown'].forEach(ev=>document.addEventListener(ev,()=>{if(!$('priv').classList.contains('hide')){if(Date.now()-lastAct>20000)api('ping').then(r=>{if(!r.success)lock()});lastAct=Date.now()}},true));
setInterval(()=>{if(!$('priv').classList.contains('hide'))api('private').then(r=>{if(r.success){P=r;renderPriv()}else lock()}).catch(()=>{})},45000);

/* Grok Bot alerts */
let AC=null;function chime(){try{AC=AC||new (window.AudioContext||window.webkitAudioContext)();[0,.18,.36].forEach((d,i)=>{const o=AC.createOscillator(),g=AC.createGain();o.frequency.value=[880,1175,1568][i];o.connect(g);g.connect(AC.destination);const t=AC.currentTime+d;g.gain.setValueAtTime(.0001,t);g.gain.exponentialRampToValueAtTime(.4,t+.02);g.gain.exponentialRampToValueAtTime(.0001,t+.5);o.start(t);o.stop(t+.55)})}catch(e){}}
async function alerts(){try{const r=await api('alerts');const a=r.alerts[0];if(!a){if(curAlert){closeOv('alov');curAlert=null}return}
 if(curAlert&&curAlert.id==a.id)return;curAlert=a;$('albox').className='modal al '+a.level;$('alk').textContent='Grok Bot alert · '+new Date(a.created*1000).toLocaleTimeString('en-GB',{hour:'2-digit',minute:'2-digit'})+(r.alerts.length>1?` · ${r.alerts.length} waiting`:'');
 $('alt').textContent=a.title;$('alm').textContent=a.message;$('alov').classList.add('on');chime()}catch(e){}}
async function ackAlert(snooze){if(!curAlert)return;const id=curAlert.id;curAlert=null;closeOv('alov');await api('alert_ack',{id,snooze});alerts()}

/* desk notes */
let NOTES=[],ME='';
function ltab(t){['s','n','c'].forEach(k=>{$('pane-'+k).classList.toggle('hide',t!=k);$('tb-'+k).classList.toggle('a',t==k)});if(t=='n')notes();if(t=='c')clLoad()}
/* Mat climate history */
let CL={range:'day',date:null,prev:null,next:null,data:null};
const tpeDate=()=>new Date(nowS()*1000).toLocaleDateString('en-CA',{timeZone:'Asia/Taipei'});
function clRange(r){CL.range=r;clLoad()}
function clGo(d){CL.date=d;clLoad()}
function clDay(d){CL.range='day';CL.date=d;clLoad()}
function fmtMin(m){m=+m||0;return m<60?m+' min':m<1440?(m/60).toFixed(m%60?1:0)+' h':(m/1440).toFixed(1)+' d'}
async function clLoad(){['day','week','month','year'].forEach(r=>$('cr-'+r).classList.toggle('a',CL.range==r));const date=CL.date||tpeDate();
 $('cllbl').textContent='Loading…';try{const j=await (await fetch(ENV_HIST+'?range='+CL.range+'&date='+date+'&_='+Date.now(),{cache:'no-store'})).json();if(!j.success)throw 0;CL.data=j;CL.prev=j.prev;CL.next=j.next;clRender()}
 catch(e){$('cllbl').textContent='Could not load';$('clchart').innerHTML='<div class="cl-empty">Climate history is offline. Try again shortly.</div>';$('clst').innerHTML='';$('clcal').innerHTML=''}}
function clLabel(j){const o={timeZone:'UTC'},d=s=>new Date(s+'T00:00:00Z');
 if(j.range=='day')return d(j.from).toLocaleDateString('en-GB',{...o,weekday:'short',day:'numeric',month:'short',year:'numeric'});
 if(j.range=='week')return d(j.from).toLocaleDateString('en-GB',{...o,day:'numeric',month:'short'})+' – '+d(j.to).toLocaleDateString('en-GB',{...o,day:'numeric',month:'short',year:'numeric'});
 if(j.range=='month')return d(j.from).toLocaleDateString('en-GB',{...o,month:'long',year:'numeric'});return j.from.slice(0,4)}
function clRender(){const j=CL.data,s=j.stats,L=j.limits;$('cllbl').textContent=clLabel(j);
 if(!s){$('clst').innerHTML='';$('clchart').innerHTML='<div class="cl-empty">No readings for this period.</div>';$('clcal').innerHTML=j.range=='month'?clCal(j):'';return}
 const box=(t,v,u,mn,mx,w)=>`<div class="${w?'w':''}"><small>${t}</small><b>${v??'—'}${u}</b><span>min ${mn??'—'} · max ${mx??'—'}</span></div>`;
 $('clst').innerHTML=box('Temp avg',s.t_avg,'°',s.t_min,s.t_max,s.t_max>L.temp_c)+box('Feels like avg',s.f_avg,'°',s.f_min,s.f_max,0)+box('Humidity avg',s.h_avg,'%',s.h_min,s.h_max,s.h_max>L.humidity)
  +`<div class="${s.hot_min||s.humid_min?'w':''}"><small>Above limits</small><b>${fmtMin(s.hot_min)}</b><span>&gt;${L.temp_c}° · ${fmtMin(s.humid_min)} &gt;${L.humidity}%</span></div>`;
 $('clchart').innerHTML=clChart(j);$('clcal').innerHTML=j.range=='month'?clCal(j):''}
function clChart(j){const W=900,H=300,ml=40,mr=44,mt=10,mb=28,pw=W-ml-mr,ph=H-mt-mb,L=j.limits,S=j.series,bm=j.bucket_min*60000;
 const t0=Date.parse(j.from+'T00:00:00Z'),t1=Date.parse(j.to+'T00:00:00Z')+86400000,X=t=>ml+(Date.parse(t.replace(' ','T')+'Z')+bm/2-t0)/(t1-t0)*pw;
 const tv=[];S.forEach(p=>{['t_min','t_max','f_max'].forEach(k=>p[k]!=null&&tv.push(p[k]))});tv.push(L.temp_c);let lo=Math.floor(Math.min(...tv)-1),hi=Math.ceil(Math.max(...tv)+1);
 const YT=v=>mt+ph-(v-lo)/(hi-lo)*ph,YH=v=>mt+ph-v/100*ph;let g='';
 for(let i=0;i<=4;i++){const v=lo+(hi-lo)*i/4,y=YT(v);g+=`<line x1="${ml}" x2="${W-mr}" y1="${y}" y2="${y}" stroke="#eef2f6"/><text x="${ml-6}" y="${y+4}" text-anchor="end" font-size="11" fill="#ef4444">${v.toFixed(0)}°</text><text x="${W-mr+6}" y="${YH(i*25)+4}" font-size="11" fill="#006bff">${i*25}%</text>`}
 const w=Math.max(1,pw*bm/(t1-t0));S.forEach(p=>{if(p.t_max>L.temp_c||p.h_max>L.humidity)g+=`<rect x="${X(p.t)-w/2}" y="${mt}" width="${w}" height="${ph}" fill="#fde8e6" opacity=".8"><title>${p.t}: above alert limit</title></rect>`});
 g+=`<line x1="${ml}" x2="${W-mr}" y1="${YT(L.temp_c)}" y2="${YT(L.temp_c)}" stroke="#ef4444" stroke-dasharray="4 4" opacity=".6"/><line x1="${ml}" x2="${W-mr}" y1="${YH(L.humidity)}" y2="${YH(L.humidity)}" stroke="#006bff" stroke-dasharray="4 4" opacity=".5"/>`;
 // break the line when buckets are missing (no readings)
 const line=(k,Y,c,wd)=>{let d='',pt=null;S.forEach(p=>{if(p[k]==null){pt=null;return}const t=Date.parse(p.t.replace(' ','T')+'Z'),x=X(p.t).toFixed(1),y=Y(p[k]).toFixed(1);d+=(pt!=null&&t-pt<=bm*2.5?'L':'M')+x+' '+y;pt=t});return `<path d="${d}" fill="none" stroke="${c}" stroke-width="${wd}" stroke-linejoin="round"/>`};
 if(j.range=='year'||j.range=='month'){let d='';S.forEach(p=>{if(p.t_min!=null)d+=`<line x1="${X(p.t)}" x2="${X(p.t)}" y1="${YT(p.t_min)}" y2="${YT(p.t_max)}" stroke="#ef4444" opacity=".25" stroke-width="${Math.max(1,w*.6)}"/>`});g+=d}
 g+=line('h_avg',YH,'#006bff',2)+line('f_avg',YT,'#f59e0b',1.5)+line('t_avg',YT,'#ef4444',2.5);
 const tk=[],td=new Date(t0);const fmt={day:d=>String(d.getUTCHours()).padStart(2,'0')+':00',week:d=>d.toLocaleDateString('en-GB',{timeZone:'UTC',weekday:'short',day:'numeric'}),month:d=>d.getUTCDate(),year:d=>d.toLocaleDateString('en-GB',{timeZone:'UTC',month:'short'})}[j.range];
 for(let d=new Date(t0);d<t1;){tk.push(new Date(d));if(j.range=='day')d.setUTCHours(d.getUTCHours()+3);else if(j.range=='week')d.setUTCDate(d.getUTCDate()+1);else if(j.range=='month')d.setUTCDate(d.getUTCDate()+(d.getUTCDate()==1?4:5));else d.setUTCMonth(d.getUTCMonth()+1)}
 tk.forEach(d=>{const x=ml+(d-t0)/(t1-t0)*pw;g+=`<line x1="${x}" x2="${x}" y1="${mt+ph}" y2="${mt+ph+4}" stroke="#9aaabb"/><text x="${x+2}" y="${H-8}" font-size="11" fill="#476788">${fmt(d)}</text>`});
 return `<svg viewBox="0 0 ${W} ${H}" role="img" aria-label="Mat climate chart">${g}</svg>`}
function clHeat(v){if(v==null)return '#f8f9fb';const k=Math.max(0,Math.min(1,(v-18)/(34-18)));const h=210-k*210;return `hsl(${h},75%,${88-k*18}%)`}
function clCal(j){const days={};(j.days||[]).forEach(p=>days[p.t.slice(0,10)]=p);const f=new Date(j.from+'T00:00:00Z'),n=new Date(Date.UTC(f.getUTCFullYear(),f.getUTCMonth()+1,0)).getUTCDate(),td=tpeDate();
 let h=['Mon','Tue','Wed','Thu','Fri','Sat','Sun'].map(x=>`<div class="h">${x}</div>`).join('')+'<div></div>'.repeat((f.getUTCDay()+6)%7);
 for(let i=1;i<=n;i++){const ds=j.from.slice(0,8)+String(i).padStart(2,'0'),p=days[ds];
  h+=p?`<div class="d ${ds==td?'td':''}" style="background:${clHeat(p.t_max)}" onclick="clDay('${ds}')" title="avg ${p.t_avg}° · ${p.h_avg}%"><b>${i}</b><div>▲ ${p.t_max}°</div><div>▼ ${p.t_min}°</div><div>💧 ${Math.round(p.h_avg)}%</div></div>`:`<div class="d nd ${ds==td?'td':''}"><b>${i}</b><div>no data</div></div>`}
 return `<div style="font-size:12px;color:#476788;margin-top:14px">Daily max temp · tap a day for detail</div><div class="cl-cal">${h}</div>`}
function ago(ts){const m=Math.round((nowS()-ts)/60);return m<1?'just now':m<60?m+' min ago':m<1440?Math.round(m/60)+' h ago':new Date(ts*1000).toLocaleDateString('en-GB',{day:'numeric',month:'short'})}
function drawNotes(){const open=NOTES.filter(n=>!n.done).length;$('ncnt').textContent=open;
 const l=[...NOTES].sort((a,b)=>(a.done-b.done)||(b.created-a.created));
 $('nlist').innerHTML=l.length?l.map(n=>`<div class="note ${n.done?'done':''}"><div style="flex:1"><div class="tx">${esc(n.text)}</div><small>${esc(n.author)} · ${ago(n.created)}${n.done?' · done by '+esc(n.done_by):''}</small></div>
 <div class="acts"><button class="ib" title="Done" onclick="noteAct('note_done','${n.id}')">${n.done?'↺':'✓'}</button><button class="ib" title="Delete" onclick="noteDel('${n.id}')">🗑</button></div></div>`).join(''):'<div class="m" style="padding:14px 0">No notes. Add one above for the next shift.</div>'}
async function notes(){try{const r=await api('notes');NOTES=r.notes;ME=r.me;if(!$('nauth').value)$('nauth').placeholder=ME||'Name';drawNotes()}catch(e){}}
async function noteAct(a,id){const r=await api(a,{id});if(r.success){NOTES=r.notes;drawNotes()}}
function noteDel(id){if(confirm('Delete this note?'))noteAct('note_delete',id)}
$('nf').onsubmit=async e=>{e.preventDefault();const text=$('ntext').value.trim();if(!text)return;const r=await api('note_add',{text,author:$('nauth').value.trim()});
 if(r.success){$('ntext').value='';NOTES=r.notes;drawNotes()}else toast(r.message)};

/* belt / avatar helpers (modelled on app/member-update) */
const normBelt=b=>(b||'white').toLowerCase().replace(/\s+belt$/i,'').trim().replace(/[\s_]+/g,'-');
const RING={white:'#cbd5e1',blue:'#3b82f6',purple:'#a855f7',brown:'#92400e',black:'#1e293b',yellow:'#facc15',orange:'#f97316',green:'#22c55e',grey:'#94a3b8',gray:'#94a3b8'};
const ringClr=b=>RING[normBelt(b).split('-')[0]]||'#d4e0ed';
const beltName=b=>normBelt(b).split('-').map(w=>w[0].toUpperCase()+w.slice(1)).join('-');
function beltHtml(b,st,lg){const n=normBelt(b),k=Math.min(Math.max(+st||0,0),4);return `<span class="belt ${lg?'lg':''} ${n=='black'?'blk':''}" title="${esc(beltName(b))} · ${k} stripe${k==1?'':'s'}"><span class="bc ${n=='white'?'bw':'b-'+n}"></span><span class="tab">${'<i></i>'.repeat(k)}</span></span>`}
function beltLine(b,st){const k=+st||0;return b?`<span class="bl">${beltHtml(b,k)}${esc(beltName(b))}${k?` · ${k} stripe${k>1?'s':''}`:''}</span>`:''}
function avaHtml(m,lg){const fb=`<span>${ini(m.name)}</span>`;return `<div class="ava ${lg?'lg':''}" style="--rc:${m.belt_color?ringClr(m.belt_color):'#d4e0ed'}">${m.pic?`<img src="${esc(m.pic)}" alt="" loading="lazy" onerror="this.outerHTML='${fb.replace(/'/g,"\\'")}'">`:fb}</div>`}
function ageChip(m){if(m.kid_cat)return `<span class="kc">${esc(m.kid_cat)}${m.kid_year?' · '+esc(m.kid_year):''}</span>`;const t={adult:'Adult',child:'Child',student:'Student',girls:'Girls',both:'Both'}[m.mtype];return t?`<span class="pill p-No">${t}</span>`:''}

/* member lookup */
let FR=[],fT=null,fSeq=0;
function openFind(){lastAct=Date.now();$('fq').value='';$('fres').innerHTML='<div class="m" style="padding:8px 0">Type at least 2 characters</div>';$('findov').classList.add('on');setTimeout(()=>$('fq').focus(),50)}
const dfmt=d=>d?new Date(d+'T12:00:00+08:00').toLocaleDateString('en-GB',{day:'numeric',month:'short',year:'numeric'}):'—';
$('fq').oninput=()=>{lastAct=Date.now();clearTimeout(fT);const q=$('fq').value.trim();if(q.length<2){$('fres').innerHTML='<div class="m" style="padding:8px 0">Type at least 2 characters</div>';return}
 fT=setTimeout(async()=>{const my=++fSeq;$('fres').innerHTML='<div class="m" style="padding:8px 0">Searching…</div>';
  const r=await (await fetch(SELF+'?action=member_search&q='+encodeURIComponent(q),{credentials:'same-origin'})).json();if(my!=fSeq)return;
  if(r.locked){closeOv('findov');lock();toast('Locked, enter the PIN again');return}FR=r.results||[];
  $('fres').innerHTML=FR.length?FR.map((m,i)=>`<div class="mr" onclick="showMember(${i})">${avaHtml(m)}<div><b>${esc(m.name)}</b>${m.zh?' <span style="color:#476788">'+esc(m.zh)+'</span>':''} ${ageChip(m)}<div style="margin-top:3px">${m.family?`<small style="color:#476788;font-size:12px">Family of ${esc(m.parent||'?')}</small>`:beltLine(m.belt_color,m.stripes)}</div></div>
  <div class="r"><span class="pill p-${m.status.split(' ')[0]}">${esc(m.status)}</span><br>${m.last?'last visit '+dfmt(m.last):'no visits'}</div></div>`).join(''):'<div class="m" style="padding:8px 0">No matches</div>'},350)};
function memModal(m,priv){lastAct=Date.now();
 const g=(l,v)=>`<div><small>${l}</small>${v}</div>`;let rows='';
 if(priv){rows+=g('Plan',esc(m.plan||'—'))+g(m.status=='Expired'?'Expired':'Expires',dfmt(m.end))
  +g('Payment',`<span class="${m.pay=='overdue'?'red':m.pay=='paid'?'grn':''}">${esc(m.pay||'—')}</span>${m.due&&m.pay!='paid'?' · due '+dfmt(m.due):''}`)+g('Credits',m.credits??'—')
  +g('Last visit',dfmt(m.last))+g('Visits',`${m.d30} in last 30 days · ${m.visits} total`)
  +(m.frozen?g('Frozen until',dfmt(m.freeze_until))+g('Freeze reason',esc(m.freeze_reason||'—')):'')
  +g('Phone',esc(m.phone||'—'))+g('Email',esc(m.email||'—'))+(m.line?g('LINE',esc(m.line)):'')+g(m.family?'Born':'Training since',dfmt(m.family?m.dob:m.since))}
 else rows+=g('Belt',m.belt_color?esc(beltName(m.belt_color))+' · '+(+m.stripes||0)+' stripes':'—')+g('Age category',m.kid_cat?esc(m.kid_cat):'—')+(D&&D.next?g('Booked into',esc(D.next.name)+' · '+D.next.start):'');
 $('memcard').innerHTML=`<div style="display:flex;align-items:center;gap:18px;padding:22px 24px;border-bottom:1px solid #e7edf3">${avaHtml(m,true)}
  <div style="flex:1;min-width:0"><h3 style="font-size:20px">${esc(m.name)} ${m.zh?'<span style="color:#476788;font-weight:400">'+esc(m.zh)+'</span>':''}</h3>
  <div style="display:flex;align-items:center;gap:10px;margin-top:8px;flex-wrap:wrap">${m.family?`<span class="m">Family of ${esc(m.parent||'?')}</span>`:(m.belt_color?`${beltHtml(m.belt_color,m.stripes,true)}<span class="m">${esc(beltName(m.belt_color))} · ${+m.stripes||0} stripe${(+m.stripes)==1?'':'s'}</span>`:'')}${ageChip(m)}</div></div>
  ${priv&&m.status?`<span class="pill p-${m.status.split(' ')[0]}">${esc(m.status)}</span>`:''}<button class="btn2" style="width:36px;height:36px;padding:0;margin-left:6px" onclick="closeOv('memov')">✕</button></div>
  <div class="mdet" style="border:0;margin:0;padding:18px 24px 24px"><div class="g" style="margin:0;gap:14px 24px">${rows}</div></div>`;
 $('memov').classList.add('on')}
function showMember(i){document.querySelectorAll('.mr').forEach((e,j)=>e.classList.toggle('sel',j==i));memModal(FR[i],true)}
function showBooked(i){const p=CUR&&CUR.members&&CUR.members[i];if(p)memModal({...p,mtype:'',stripes:p.stripes},false)}

$('gym').addEventListener('click',()=>{CL.range='day';CL.date=null;ltab('c')});
$('memov').addEventListener('click',e=>{if(e.target.id=='memov')closeOv('memov')});
$('findov').addEventListener('click',e=>{if(e.target.id=='findov')closeOv('findov')});
document.addEventListener('keydown',e=>{if(e.key=='Escape'){if($('memov').classList.contains('on'))closeOv('memov');else ['findov','trialov','pinov'].forEach(closeOv)}});
drawPin();clock();load();notes();setInterval(()=>notes(),60000);weather();gym();alerts();
setInterval(clock,1000);setInterval(load,45000);setInterval(weather,15*60000);setInterval(gym,60000);setInterval(alerts,15000);
setInterval(()=>{if(D)renderPub()},60000);
</script>
</body></html>
