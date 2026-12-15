<?php
/**
 * Catch Jiu Jitsu — matside aid (admin/matside.php)
 * Landscape board in the same shape as admin/dash-cal.php, for a tablet on the mat.
 *
 * Coaches do not sign in. An admin signs in once on this tablet; a long-lived
 * device cookie restores that admin session if the PHP session is gone.
 * No-show and add-to-class use the same endpoints as the staff schedule:
 *   api/booking-action.php      no_show  → missed-class reminder
 *   api/add-member-booking.php  add      → forgot-to-sign-up reminder
 */

require_once dirname(__DIR__) . '/db_config.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/admin_auth.php';
require_once __DIR__ . '/class_type_lib.php';

date_default_timezone_set('Asia/Taipei');
if (function_exists('mysqli_report')) mysqli_report(MYSQLI_REPORT_OFF);

$action = $_GET['action'] ?? '';

function mat_json($data, int $code = 200): void {
    while (ob_get_level() > 0) { ob_end_clean(); }
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function mat_q(string $sql, string $types = '', array $params = []): array {
    global $link;
    try {
        $st = mysqli_prepare($link, $sql);
        if (!$st) return [];
        if ($types !== '') mysqli_stmt_bind_param($st, $types, ...$params);
        if (!mysqli_stmt_execute($st)) { mysqli_stmt_close($st); return []; }
        $res = mysqli_stmt_get_result($st);
        $rows = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
        mysqli_stmt_close($st);
        return $rows;
    } catch (Throwable $e) {
        return [];
    }
}
function mat_q1(string $sql, string $types = '', array $params = []) {
    $r = mat_q($sql, $types, $params);
    return $r[0] ?? null;
}
function mat_name(array $r): string {
    $n = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));
    if (!empty($r['nickname'])) $n .= ' "' . $r['nickname'] . '"';
    if ($n !== '') return $n;
    return !empty($r['user_id']) ? ('Member #' . $r['user_id']) : 'Member';
}
function mat_pic($pic): string {
    $pic = trim((string) $pic);
    if ($pic === '') return '';
    if (stripos($pic, 'http') === 0) return $pic;
    return '../' . ltrim($pic, '/');
}
function mat_kid($dob, $memberType): string {
    if (strtolower((string) $memberType) !== 'child') return '';
    if (!preg_match('/(\d{4})/', (string) $dob, $mm)) return '';
    $by = (int) $mm[1];
    $Y = (int) date('Y');
    for ($n = 1; $n <= 6; $n++) {
        if ($by === $Y - (2 * $n + 2)) return "Kid $n · 1st Year";
        if ($by === $Y - (2 * $n + 3)) return "Kid $n · 2nd Year";
    }
    return '';
}
function mat_me_id(): int {
    return (int) ($_SESSION['id'] ?? 0);
}

const MAT_KEEP_COOKIE = 'matside_keep';
const MAT_KEEP_TTL = 86400 * 365 * 5;

function mat_keep_file(): string {
    static $f = null;
    if ($f !== null) return $f;
    $above = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'catchjj_private';
    if ((is_dir($above) || @mkdir($above, 0750, true)) && is_writable($above)) {
        return $f = $above . DIRECTORY_SEPARATOR . 'matside_keep.json';
    }
    $local = __DIR__ . DIRECTORY_SEPARATOR . 'data';
    if (!is_dir($local)) @mkdir($local, 0750, true);
    if (!is_file($local . '/.htaccess')) {
        @file_put_contents($local . '/.htaccess', "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
    }
    return $f = $local . DIRECTORY_SEPARATOR . 'matside_keep.json';
}
function mat_keep_update(callable $fn): array {
    $fh = @fopen(mat_keep_file(), 'c+');
    if (!$fh) return [];
    flock($fh, LOCK_EX);
    $data = json_decode(stream_get_contents($fh) ?: '{}', true);
    if (!is_array($data)) $data = [];
    $data = $fn($data);
    if (!isset($data['tokens']) || !is_array($data['tokens'])) $data['tokens'] = [];
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($data));
    fflush($fh);
    flock($fh, LOCK_UN);
    fclose($fh);
    return $data;
}
function mat_keep_cookie(string $token): void {
    if ($token === '' || headers_sent()) return;
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    setcookie(MAT_KEEP_COOKIE, $token, [
        'expires' => time() + MAT_KEEP_TTL,
        'path' => app_session_cookie_path(),
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}
function mat_slide_session(): void {
    if (headers_sent() || session_status() !== PHP_SESSION_ACTIVE || session_id() === '') return;
    $lifetime = (int) ini_get('session.cookie_lifetime');
    if ($lifetime <= 0) $lifetime = 60 * 60 * 24 * 30;
    $params = session_get_cookie_params();
    setcookie(session_name(), session_id(), [
        'expires' => time() + $lifetime,
        'path' => $params['path'] ?: '/',
        'domain' => $params['domain'] ?? '',
        'secure' => !empty($params['secure']),
        'httponly' => !empty($params['httponly']),
        'samesite' => $params['samesite'] ?? 'Lax',
    ]);
}
function mat_remember_admin(int $userId): void {
    if ($userId <= 0 || headers_sent()) return;
    $existing = (string) ($_COOKIE[MAT_KEEP_COOKIE] ?? '');
    $held = null;
    mat_keep_update(function ($data) use ($existing, $userId, &$held) {
        $tokens = $data['tokens'] ?? [];
        if (!is_array($tokens)) $tokens = [];
        if ($existing !== '' && isset($tokens[$existing]) && (int) ($tokens[$existing]['user_id'] ?? 0) === $userId) {
            if (time() - (int) ($tokens[$existing]['seen'] ?? 0) > 86400) $tokens[$existing]['seen'] = time();
            $data['tokens'] = $tokens;
            $held = $existing;
            return $data;
        }
        $token = bin2hex(random_bytes(32));
        $tokens[$token] = ['user_id' => $userId, 'seen' => time()];
        if (count($tokens) > 8) {
            uasort($tokens, fn($a, $b) => ($a['seen'] ?? 0) <=> ($b['seen'] ?? 0));
            $tokens = array_slice($tokens, -8, null, true);
        }
        $data['tokens'] = $tokens;
        $held = $token;
        return $data;
    });
    if (is_string($held) && $held !== '') mat_keep_cookie($held);
}
function mat_restore_admin(): void {
    if (hasAdminAccess(['admin', 'coach'])) return;
    $token = (string) ($_COOKIE[MAT_KEEP_COOKIE] ?? '');
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) return;
    $uid = 0;
    mat_keep_update(function ($data) use ($token, &$uid) {
        $tokens = $data['tokens'] ?? [];
        $row = (is_array($tokens) && isset($tokens[$token]) && is_array($tokens[$token])) ? $tokens[$token] : null;
        $uid = is_array($row) ? (int) ($row['user_id'] ?? 0) : 0;
        return $data;
    });
    if ($uid <= 0) return;
    $u = mat_q1('SELECT id, first_name, last_name, email, role FROM users WHERE id = ? AND role = \'admin\' LIMIT 1', 'i', [$uid]);
    if (!$u) return;
    $_SESSION['loggedin'] = true;
    $_SESSION['admin_loggedin'] = true;
    $_SESSION['id'] = (int) $u['id'];
    $_SESSION['full_name'] = trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? ''));
    $_SESSION['email'] = $u['email'];
    $_SESSION['role'] = 'admin';
    $_SESSION['last_activity'] = time();
    if (empty($_SESSION['login_time'])) $_SESSION['login_time'] = time();
}
function mat_gate(): void {
    global $action;
    mat_restore_admin();
    if (!hasAdminAccess(['admin', 'coach'])) {
        if ($action !== '') mat_json(['success' => false, 'message' => 'Not logged in', 'login' => true], 401);
        header('Location: admin_login.php?redirect=matside.php');
        exit;
    }
    mat_slide_session();
    if (($_SESSION['role'] ?? '') === 'admin') mat_remember_admin((int) ($_SESSION['id'] ?? 0));
}

function mat_board(int $shift): array {
    $shift = max(-14, min(14, $shift));
    $start = (new DateTimeImmutable('today'))->modify(sprintf('%+d days', $shift));
    $today = (new DateTimeImmutable('today'))->format('Y-m-d');
    $from = $start->format('Y-m-d');
    $to = $start->modify('+2 days')->format('Y-m-d');
    $hasType = classes_table_has_class_type($GLOBALS['link']);
    $typeCol = $hasType ? 'c.class_type' : "'bjj' AS class_type";
    $me = mat_me_id();
    $days = [];
    for ($i = 0; $i < 3; $i++) {
        $d = $start->modify("+$i days");
        $date = $d->format('Y-m-d');
        $rows = mat_q(
            "SELECT c.id, c.name, c.name_zh, c.start_time, c.end_time, c.capacity, $typeCol, c.coach_id,
                    u.first_name AS coach_first, u.nickname AS coach_nick
             FROM classes c
             LEFT JOIN users u ON u.id = c.coach_id
             WHERE c.is_active = 1 AND c.day_of_week = ?
             ORDER BY c.start_time",
            's',
            [$d->format('l')]
        );
        $classes = [];
        foreach ($rows as $r) {
            $meta = class_type_meta($r['class_type'] ?? 'bjj');
            $coachId = (int) ($r['coach_id'] ?? 0);
            $classes[] = [
                'id' => (int) $r['id'],
                'date' => $date,
                'name' => $r['name'],
                'name_zh' => $r['name_zh'] ?? '',
                'start' => substr((string) $r['start_time'], 0, 5),
                'end' => substr((string) $r['end_time'], 0, 5),
                'start_ts' => strtotime($date . ' ' . $r['start_time']),
                'end_ts' => strtotime($date . ' ' . $r['end_time']),
                'capacity' => (int) $r['capacity'],
                'type' => $meta['label'] ?? '',
                'color' => $meta['color'] ?? '#2fb36d',
                'coach' => $r['coach_nick'] ?: $r['coach_first'],
                'coach_id' => $coachId,
                'mine' => $me > 0 && $coachId === $me,
                'booked' => 0,
                'trials' => 0,
                'waitlist' => 0,
                'noshow' => 0,
            ];
        }
        $days[] = [
            'date' => $date,
            'dow' => $d->format('D'),
            'label' => $d->format('j M'),
            'today' => $date === $today,
            'classes' => $classes,
        ];
    }

    $cnt = [];
    $bump = function (string $k, string $field, int $n) use (&$cnt) {
        if (!isset($cnt[$k])) $cnt[$k] = ['b' => 0, 't' => 0, 'w' => 0, 'n' => 0];
        $cnt[$k][$field] += $n;
    };
    foreach (mat_q(
        "SELECT class_id, booking_date,
                SUM(status NOT IN ('cancelled','waitlist','no_show')) AS booked,
                SUM(status = 'waitlist') AS wl,
                SUM(status = 'no_show') AS ns
         FROM bookings WHERE booking_date BETWEEN ? AND ? GROUP BY class_id, booking_date",
        'ss',
        [$from, $to]
    ) as $r) {
        $k = $r['class_id'] . '|' . $r['booking_date'];
        $bump($k, 'b', (int) $r['booked']);
        $bump($k, 'w', (int) $r['wl']);
        $bump($k, 'n', (int) $r['ns']);
    }
    foreach (mat_q(
        "SELECT class_id, booking_date, COUNT(*) AS n FROM waitlist
         WHERE booking_date BETWEEN ? AND ? GROUP BY class_id, booking_date",
        'ss',
        [$from, $to]
    ) as $r) {
        $bump($r['class_id'] . '|' . $r['booking_date'], 'w', (int) $r['n']);
    }
    foreach (mat_q(
        "SELECT class_id, booking_date,
                SUM(status NOT IN ('cancelled','no_show')) AS n,
                SUM(status = 'no_show') AS ns
         FROM trial_bookings WHERE booking_date BETWEEN ? AND ? GROUP BY class_id, booking_date",
        'ss',
        [$from, $to]
    ) as $r) {
        $k = $r['class_id'] . '|' . $r['booking_date'];
        $bump($k, 't', (int) $r['n']);
        $bump($k, 'b', (int) $r['n']);
        $bump($k, 'n', (int) $r['ns']);
    }
    foreach ($days as &$day) {
        foreach ($day['classes'] as &$c) {
            $k = $c['id'] . '|' . $c['date'];
            if (!isset($cnt[$k])) continue;
            $c['booked'] = $cnt[$k]['b'];
            $c['trials'] = $cnt[$k]['t'];
            $c['waitlist'] = $cnt[$k]['w'];
            $c['noshow'] = $cnt[$k]['n'];
        }
    }
    unset($day, $c);

    return [
        'success' => true,
        'now' => time(),
        'today' => $today,
        'shift' => $shift,
        'from' => $from,
        'to' => $to,
        'me' => ['id' => $me, 'name' => (string) ($_SESSION['full_name'] ?? 'Coach')],
        'days' => $days,
    ];
}

function mat_person(array $r, string $type): array {
    $trial = $type === 'trial';
    $kid = $trial ? '' : mat_kid($r['dob'] ?? '', $r['member_type'] ?? '');
    $info = '';
    if ($trial) {
        $info = 'Trial';
        if (!empty($r['member_type'])) $info .= ' · ' . $r['member_type'];
        if (!empty($r['age'])) $info .= ' · age ' . $r['age'];
    }
    return [
        'booking_id' => (int) $r['booking_id'],
        'booking_type' => $type,
        'status' => (string) ($r['status'] ?? ''),
        'user_id' => $trial ? 0 : (int) ($r['user_id'] ?? 0),
        'name' => mat_name($r),
        'zh' => $trial ? '' : (string) ($r['chinese_name'] ?? ''),
        'belt_color' => $trial ? '' : (string) ($r['belt_color'] ?? ''),
        'stripes' => $trial ? 0 : (int) ($r['belt_stripes'] ?? 0),
        'pic' => $trial ? '' : mat_pic($r['profile_picture_url'] ?? ''),
        'kid' => $kid,
        'info' => $info,
    ];
}

function mat_roster(int $id, string $date): array {
    if ($id <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return ['success' => false, 'message' => 'Bad class or date'];
    }
    $hasType = classes_table_has_class_type($GLOBALS['link']);
    $typeCol = $hasType ? 'c.class_type' : "'bjj' AS class_type";
    $c = mat_q1(
        "SELECT c.id, c.name, c.name_zh, c.start_time, c.end_time, c.capacity, $typeCol, c.coach_id,
                u.first_name AS coach_first, u.nickname AS coach_nick
         FROM classes c LEFT JOIN users u ON u.id = c.coach_id WHERE c.id = ? LIMIT 1",
        'i',
        [$id]
    );
    if (!$c) return ['success' => false, 'message' => 'Class not found'];

    $people = [];
    foreach (mat_q(
        "SELECT b.id AS booking_id, b.status, b.user_id, u.first_name, u.last_name, u.nickname, u.chinese_name,
                u.belt_color, u.belt_stripes, u.profile_picture_url, u.member_type, u.dob
         FROM bookings b
         LEFT JOIN users u ON u.id = b.user_id
         WHERE b.class_id = ? AND b.booking_date = ? AND b.status NOT IN ('cancelled','waitlist')",
        'is',
        [$id, $date]
    ) as $r) {
        $people[] = mat_person($r, 'regular');
    }
    foreach (mat_q(
        "SELECT tb.id AS booking_id, tb.status, tm.first_name, tm.last_name, tm.member_type, tm.age
         FROM trial_bookings tb
         JOIN trial_members tm ON tm.id = tb.trial_member_id
         WHERE tb.class_id = ? AND tb.booking_date = ? AND tb.status <> 'cancelled'",
        'is',
        [$id, $date]
    ) as $r) {
        $people[] = mat_person($r, 'trial');
    }
    usort($people, function ($a, $b) {
        $rank = function ($p) {
            if (($p['status'] ?? '') === 'no_show') return 2;
            if (($p['booking_type'] ?? '') === 'trial') return 1;
            return 0;
        };
        $d = $rank($a) - $rank($b);
        return $d !== 0 ? $d : strcasecmp($a['name'], $b['name']);
    });

    $meta = class_type_meta($c['class_type'] ?? 'bjj');
    $coachId = (int) ($c['coach_id'] ?? 0);
    return [
        'success' => true,
        'class' => [
            'id' => (int) $c['id'],
            'date' => $date,
            'name' => $c['name'],
            'name_zh' => $c['name_zh'] ?? '',
            'start' => substr((string) $c['start_time'], 0, 5),
            'end' => substr((string) $c['end_time'], 0, 5),
            'capacity' => (int) $c['capacity'],
            'type' => $meta['label'] ?? '',
            'color' => $meta['color'] ?? '#2fb36d',
            'coach' => $c['coach_nick'] ?: $c['coach_first'],
            'mine' => mat_me_id() > 0 && $coachId === mat_me_id(),
        ],
        'people' => $people,
    ];
}

mat_gate();

switch ($action) {
    case 'board':
        mat_json(mat_board((int) ($_GET['shift'] ?? 0)));
    case 'roster':
        $out = mat_roster((int) ($_GET['id'] ?? 0), (string) ($_GET['date'] ?? ''));
        mat_json($out, empty($out['success']) ? 422 : 200);
    case '':
        break;
    default:
        mat_json(['success' => false, 'message' => 'Unknown action'], 400);
}

$meName = (string) ($_SESSION['full_name'] ?? 'Coach');
$self = htmlspecialchars(basename(__FILE__), ENT_QUOTES, 'UTF-8');
header('Cache-Control: no-store');
?><!doctype html>
<html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<title>Matside · Catch Jiu Jitsu</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
html,body{height:100%}
body{font-family:Inter,"Noto Sans TC","Microsoft JhengHei",system-ui,Arial,sans-serif;background:#f8f9fb;color:#0b3558;font-size:14px;overflow:hidden;user-select:none;-webkit-tap-highlight-color:transparent;display:flex;flex-direction:column}
input{user-select:text}
.top{height:56px;flex:none;background:#fff;border-bottom:1px solid #e7edf3;display:flex;align-items:center;padding:0 20px;gap:14px}
.lg{width:30px;height:30px;border-radius:50%;background:#e6efff;color:#006bff;display:grid;place-items:center;font-weight:700;font-size:12px}
.top b{font-size:15px}
.sp{margin-left:auto;display:flex;gap:10px;align-items:center;color:#476788}
.clk{font-size:22px;font-weight:700;color:#0b3558;font-variant-numeric:tabular-nums}
.main{flex:1;display:grid;grid-template-columns:minmax(0,1fr) clamp(360px,40vw,520px);gap:14px;padding:14px;min-height:0}
.card{background:#fff;border:1px solid #e7edf3;border-radius:10px;overflow:hidden;display:flex;flex-direction:column;min-height:0}
.ch{padding:12px 16px;border-bottom:1px solid #e7edf3;display:flex;align-items:center;gap:8px;flex:none}
.ch b{font-size:16px}
.scroll{overflow-y:auto;flex:1;min-height:0}
.list{padding:4px 16px 16px}
.wk{display:flex;align-items:center;gap:6px;flex:1;min-width:0}
.wk button,.seg button{border:1px solid #d4e0ed;background:#fff;color:#0b3558;border-radius:8px;padding:6px 10px;font:inherit;cursor:pointer}
.wk button.a,.seg button.a{background:#006bff;border-color:#006bff;color:#fff}
.seg{display:flex;gap:4px;flex:none}
.range{margin-left:auto;color:#476788;font-size:13px;white-space:nowrap}
.day{margin:14px 0 8px;font-size:15px;font-weight:600}
.day span{color:#476788;font-weight:400}
.today{background:#e6efff;color:#006bff;border-radius:4px;padding:2px 8px;font-size:12px;margin-left:6px;font-weight:500}
.grp{border:1px solid #d4e0ed;border-radius:8px;overflow:hidden}
.empty{padding:14px;color:#476788}
.ev{display:flex;align-items:center;gap:10px;border-left:6px solid #2fb36d;padding:12px 14px;border-bottom:1px solid #e7edf3;cursor:pointer;min-height:64px}
.ev:last-child{border-bottom:0}
.ev .n{font-size:15px;font-weight:600}
.ev .n i{font-style:normal;font-weight:400;color:#476788;font-size:13px}
.ev .t{color:#476788;font-size:13px;margin-top:3px}
.ev .c{margin-left:auto;text-align:right;font-size:13px;color:#476788;flex:none}
.ev .c b{display:block;font-size:16px;color:#0b3558}
.ev.sel{outline:2px solid #006bff;outline-offset:-2px;background:#f2f7ff}
.ev.past{opacity:.5}
.tag{font-size:11px;color:#476788;font-weight:700}
.tag .y{color:#006bff}
.head{padding:16px 18px 10px;flex:none}
.k{font-size:12px;color:#476788;font-weight:600;letter-spacing:.3px;text-transform:uppercase}
.head h2{font-size:20px;margin:4px 0 2px}
.m{color:#476788;line-height:1.5}
.hint{font-size:12px;color:#476788;margin-top:8px}
.addbox{padding:0 18px 12px;border-bottom:1px solid #e7edf3;flex:none}
.srch{width:100%;border:1px solid #d4e0ed;border-radius:8px;padding:12px;font-size:16px;color:#0b3558;font-family:inherit}
.hits{max-height:220px;overflow-y:auto;margin-top:8px}
.err{color:#c8372d;font-size:13px;min-height:0;margin-top:6px}
.p{display:flex;align-items:center;gap:10px;padding:10px 18px;border-bottom:1px solid #f0f3f7;min-height:64px}
.p.trial{background:#fff8e6}
.p.ns{opacity:.55}
.p .who{min-width:0;flex:1}
.p .who b{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.p small{color:#476788;display:block;font-size:12px}
.acts{margin-left:auto;display:flex;align-items:center;gap:8px;flex:none}
.x{font-size:11px;padding:3px 8px;border-radius:10px;font-weight:700;white-space:nowrap}
.x.bk{background:#e6efff;color:#006bff}
.x.att{background:#e3f6ea;color:#1a7f45}
.x.tr{background:#ffb800;color:#fff}
.x.no{background:#fde8e6;color:#c8372d}
.nsbtn{border:1px solid #d97706;background:#fff;color:#b45309;border-radius:8px;padding:8px 12px;font-weight:700;font-size:13px;cursor:pointer;min-height:40px}
.nsbtn.arm{background:#c8372d;border-color:#c8372d;color:#fff}
.nsbtn:disabled{opacity:.45;cursor:default}
.addbtn{background:#006bff;color:#fff;border:0;border-radius:8px;padding:8px 14px;font-weight:700;min-height:40px;cursor:pointer}
.addbtn:disabled{background:#e7edf3;color:#94a3b8;cursor:default}
.hit{display:flex;align-items:center;gap:10px;padding:8px 4px;border-bottom:1px solid #f0f3f7}
.hit .who{min-width:0;flex:1}
.hit b{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.av{width:36px;height:36px;flex:none;border-radius:50%;display:grid;place-items:center;font-size:12px;font-weight:700;background:#e6efff;color:#006bff;overflow:hidden}
.av img{width:100%;height:100%;object-fit:cover}
.trial .av{background:#ffe8a3;color:#8a5a00}
.kc{display:inline-block;border-radius:10px;padding:1px 8px;font-size:11px;font-weight:700;background:#fff4d6;color:#8a5a00;border:1px solid #f5d27a}
.bw{background:#f1f5f9;border:1px solid #cbd5e1}.b-blue{background:#3b82f6}.b-purple{background:#a855f7}.b-brown{background:#92400e}.b-black{background:#1e293b}.b-yellow{background:#facc15}.b-orange{background:#f97316}.b-green{background:#22c55e}.b-grey,.b-gray{background:#94a3b8}
.b-grey-white{background:linear-gradient(90deg,#94a3b8 50%,#f1f5f9 50%)}.b-grey-black{background:linear-gradient(90deg,#94a3b8 50%,#0f172a 50%)}.b-yellow-white{background:linear-gradient(90deg,#facc15 50%,#f1f5f9 50%)}.b-yellow-black{background:linear-gradient(90deg,#facc15 50%,#0f172a 50%)}
.b-green-white{background:linear-gradient(90deg,#22c55e 50%,#f1f5f9 50%)}.b-green-black{background:linear-gradient(90deg,#22c55e 50%,#0f172a 50%)}.b-orange-white{background:linear-gradient(90deg,#f97316 50%,#f1f5f9 50%)}.b-orange-black{background:linear-gradient(90deg,#f97316 50%,#0f172a 50%)}
.belt{display:inline-flex;align-items:stretch;width:64px;height:12px;border-radius:3px;overflow:hidden;vertical-align:middle;box-shadow:inset 0 0 0 1px #0b355822;flex:none}
.belt .bc{flex:1}.belt .tab{width:22px;background:#111827;display:flex;gap:2px;align-items:stretch;justify-content:flex-end;padding:0 2px}
.belt.blk .tab{background:#c8372d}.belt .tab i{width:3px;background:#fff}
.bl{display:inline-flex;align-items:center;gap:6px;color:#476788;font-size:12px;margin-top:2px}
.toast{position:fixed;bottom:24px;left:50%;transform:translateX(-50%);background:#0b3558;color:#fff;padding:12px 18px;border-radius:30px;z-index:30;display:none;max-width:min(560px,92vw);text-align:center}
.hide{display:none!important}
@media (max-width:860px){
  body{overflow:auto}
  .main{grid-template-columns:1fr;overflow:visible}
  .card{min-height:70vh}
  .range{display:none}
}
</style></head><body>
<div class="top">
  <div class="lg">CJJ</div><b>Catch Jiu Jitsu</b><span style="color:#476788">· Matside</span>
  <div class="sp"><span id="who"></span><span id="date"></span><span class="clk" id="clk"></span></div>
</div>
<div class="main">
  <div class="card">
    <div class="ch">
      <div class="wk">
        <button type="button" id="prev">‹</button>
        <button type="button" id="today">Today</button>
        <button type="button" id="next">›</button>
        <span class="range" id="range"></span>
      </div>
    </div>
    <div class="scroll" id="pane"><div class="list" id="sched"></div></div>
  </div>
  <div class="card" id="detail">
    <div class="head" id="head"></div>
    <div class="addbox hide" id="addbox">
      <input class="srch" id="q" type="search" placeholder="Add a member who forgot to sign up" autocomplete="off">
      <div class="hits" id="hits"></div>
      <div class="err" id="addmsg"></div>
      <p class="hint">No-show sends the missed-class reminder. Adding someone sends the forgot-to-sign-up reminder. Same messages as the staff schedule.</p>
    </div>
    <div class="scroll" id="roster"></div>
  </div>
</div>
<div class="toast" id="toast"></div>
<script>
const SELF = <?= json_encode($self) ?>;
const ME = <?= json_encode($meName, JSON_UNESCAPED_UNICODE) ?>;
const $ = id => document.getElementById(id);
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const ini = n => (String(n || '?').split(/\s+/).filter(w => /^\p{L}/u.test(w)).slice(0, 2).map(w => [...w][0]).join('') || '?').toUpperCase();
const normBelt = b => (b || 'white').toLowerCase().replace(/\s+belt$/i, '').trim().replace(/[\s_]+/g, '-');
const beltName = b => normBelt(b).split('-').map(w => w ? w[0].toUpperCase() + w.slice(1) : '').join('-');
function beltHtml(b, st) {
  if (!b) return '';
  const n = normBelt(b), k = Math.min(Math.max(+st || 0, 0), 4);
  return `<span class="bl"><span class="belt ${n === 'black' ? 'blk' : ''}"><span class="bc ${n === 'white' ? 'bw' : 'b-' + n}"></span><span class="tab">${'<i></i>'.repeat(k)}</span></span>${esc(beltName(b))}${k ? ' · ' + k : ''}</span>`;
}
function ava(p, trial) {
  const letter = ini(p.name);
  const img = p.pic ? `<img src="${esc(p.pic)}" alt="" onerror="this.replaceWith(document.createTextNode('${letter.replace(/'/g, '')}'))">` : letter;
  return `<div class="av">${img}</div>`;
}

let SHIFT = 0, BOARD = null, sel = null, people = null, skew = 0;
let armKey = null, armTimer = null, busy = false, boardSeq = 0, rosterSeq = 0, searchSeq = 0, searchTimer = null, lastHits = [];

function toast(t) {
  const e = $('toast');
  e.textContent = t;
  e.style.display = 'block';
  clearTimeout(e._t);
  e._t = setTimeout(() => { e.style.display = 'none'; }, 4200);
}
function nowS() { return Date.now() / 1000 + skew; }
async function api(q) {
  const r = await fetch(SELF + '?action=' + q + '&_=' + Date.now(), { credentials: 'same-origin', cache: 'no-store' });
  if (r.status === 401) { location.reload(); throw new Error('login'); }
  return r.json();
}
function keyOf(c) { return c.id + '|' + c.date; }
function allClasses() {
  const out = [];
  (BOARD && BOARD.days || []).forEach(d => d.classes.forEach(c => out.push(c)));
  return out;
}
function visible() { return allClasses(); }
function findSel() { return allClasses().find(c => keyOf(c) === sel) || null; }
function clearArm() { armKey = null; clearTimeout(armTimer); }

function autoPick() {
  const t = nowS();
  const list = visible();
  let pick = list.find(c => c.start_ts <= t && c.end_ts > t) || list.find(c => c.end_ts > t) || list[list.length - 1] || null;
  sel = pick ? keyOf(pick) : null;
}

async function load(keep) {
  const my = ++boardSeq;
  try {
    const d = await api('board&shift=' + SHIFT);
    if (my !== boardSeq) return;
    skew = d.now - Date.now() / 1000;
    BOARD = d;
    if (!keep || !findSel()) autoPick();
    renderBoard();
    renderHead();
    if (sel) await loadRoster(!!keep);
    else { people = []; renderRoster(); }
  } catch (e) {
    if (e && e.message !== 'login') $('sched').innerHTML = '<div class="empty">Offline. Retrying…</div>';
  }
}

function renderBoard() {
  const pane = $('pane');
  const top = pane.scrollTop;
  const t = nowS();
  $('today').classList.toggle('a', SHIFT === 0);
  $('range').textContent = SHIFT === 0 ? 'Today + 2 days' : (BOARD ? BOARD.from + ' – ' + BOARD.to : '');
  const upcoming = visible().find(c => c.end_ts > t);
  const nextKey = upcoming ? keyOf(upcoming) : null;
  let h = '';
  (BOARD.days || []).forEach(day => {
    const classes = day.classes;
    h += `<div class="day">${day.dow} <span>${day.label}</span>${day.today ? '<span class="today">Today</span>' : ''}</div>`;
    if (!classes.length) {
      h += '<div class="grp"><div class="empty">No classes</div></div>';
      return;
    }
    h += '<div class="grp">' + classes.map(c => {
      const past = c.end_ts < t;
      const live = c.start_ts <= t && c.end_ts > t;
      const tags = [];
      if (past) tags.push('Finished');
      else if (live) tags.push('In progress');
      else if (nextKey === keyOf(c)) tags.push('Next');
      if (c.trials) tags.push(c.trials + ' trial' + (c.trials > 1 ? 's' : ''));
      if (c.noshow) tags.push(c.noshow + ' no-show');
      const extra = c.waitlist ? ` · ${c.waitlist} waitlist` : '';
      const zh = c.name_zh ? ` · ${esc(c.name_zh)}` : '';
      const coach = c.coach ? ` <i>${esc(c.coach)}</i>` : '';
      return `<div class="ev ${past ? 'past' : ''} ${sel === keyOf(c) ? 'sel' : ''}" style="border-left-color:${past ? '#94a3b8' : esc(c.color)}" data-pick="${c.id}|${c.date}">
        <div><div class="tag">${tags.join(' · ') || '&nbsp;'}</div><div class="n">${esc(c.name)}${coach}</div><div class="t">${c.start}–${c.end}${zh}${extra}</div></div>
        <div class="c"><b>${c.booked}/${c.capacity || '–'}</b>signed up</div></div>`;
    }).join('') + '</div>';
  });
  $('sched').innerHTML = h;
  pane.scrollTop = top;
}

function renderHead() {
  const c = findSel();
  $('addbox').classList.toggle('hide', !c);
  if (!c) {
    $('head').innerHTML = '<div class="k">Matside</div><h2>Pick a class</h2><p class="m">Tap a class to see who signed up. Mark a no-show, or add someone who forgot to book.</p>';
    return;
  }
  const when = new Date(c.date + 'T12:00:00+08:00').toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', timeZone: 'Asia/Taipei' });
  const active = people ? people.filter(p => p.status !== 'no_show').length : c.booked;
  const nos = people ? people.filter(p => p.status === 'no_show').length : c.noshow;
  $('head').innerHTML = `<div class="k">${esc(c.type || 'Class')}</div>
    <h2>${esc(c.name)}</h2>
    <p class="m">${when}<br>${c.start}–${c.end}${c.coach ? ' · ' + esc(c.coach) : ''}${c.name_zh ? '<br>' + esc(c.name_zh) : ''}</p>
    <p class="m" style="margin-top:6px"><b style="color:#0b3558">${active}</b> signed up${c.capacity ? ' · ' + c.capacity + ' spots' : ''}${nos ? ' · ' + nos + ' no-show' : ''}</p>`;
}

function statusPill(p) {
  if (p.status === 'no_show') return '<span class="x no">No-show</span>';
  if (p.booking_type === 'trial') return '<span class="x tr">Trial</span>';
  if (p.status === 'attended') return '<span class="x att">Attended</span>';
  return '<span class="x bk">Signed up</span>';
}

function renderRoster() {
  const el = $('roster');
  const top = el.scrollTop;
  if (!findSel()) { el.innerHTML = ''; return; }
  if (people === null) { el.innerHTML = '<div class="empty">Loading sign-ups…</div>'; return; }
  if (!people.length) { el.innerHTML = '<div class="empty">Nobody signed up yet.</div>'; return; }
  el.innerHTML = people.map(p => {
    const gone = p.status === 'no_show';
    const k = p.booking_id + ':' + p.booking_type;
    const armed = armKey === k;
    const sub = p.booking_type === 'trial'
      ? esc(p.info || 'Trial')
      : `${p.zh ? esc(p.zh) + ' ' : ''}${p.kid ? `<span class="kc">${esc(p.kid)}</span>` : ''}`;
    return `<div class="p ${p.booking_type === 'trial' && !gone ? 'trial' : ''} ${gone ? 'ns' : ''}">
      ${ava(p)}
      <div class="who"><b ${gone ? 'style="text-decoration:line-through"' : ''}>${esc(p.name)}</b>${beltHtml(p.belt_color, p.stripes)}${sub ? `<small>${sub}</small>` : ''}</div>
      <div class="acts">${statusPill(p)}${gone ? '' : `<button type="button" class="nsbtn ${armed ? 'arm' : ''}" data-noshow="${p.booking_id}" data-type="${p.booking_type}" ${busy ? 'disabled' : ''}>${armed ? 'Confirm' : 'No-show'}</button>`}</div>
    </div>`;
  }).join('');
  el.scrollTop = top;
}

function renderHits(members, note) {
  const box = $('hits');
  const q = $('q').value.trim();
  if (Array.isArray(members)) lastHits = members;
  if (note) { box.innerHTML = `<div class="empty">${esc(note)}</div>`; return; }
  if (q.length < 2) { lastHits = []; box.innerHTML = ''; return; }
  members = Array.isArray(members) ? members : lastHits;
  if (!members.length) { box.innerHTML = '<div class="empty">No matching members</div>'; return; }
  const onList = new Set((people || []).filter(p => p.booking_type === 'regular' && p.user_id).map(p => p.user_id));
  box.innerHTML = members.map(m => {
    const id = Number(m.id);
    const listed = onList.has(id);
    return `<div class="hit">${ava({ name: m.display_name, pic: m.profile_picture_url })}
      <div class="who"><b>${esc(m.display_name)}</b><small>${esc(m.chinese_name || m.belt_color || '')}</small></div>
      <button type="button" class="addbtn" data-add="${id}" ${(listed || busy) ? 'disabled' : ''}>${listed ? 'On list' : 'Add'}</button></div>`;
  }).join('');
}

async function loadRoster(silent) {
  const my = ++rosterSeq;
  const key = sel;
  const c = findSel();
  if (!c) { people = []; renderRoster(); return; }
  if (!silent) { people = null; renderRoster(); }
  try {
    const r = await api('roster&id=' + c.id + '&date=' + encodeURIComponent(c.date));
    if (my !== rosterSeq || sel !== key) return;
    if (!r.success) throw new Error(r.message || 'Could not load sign-ups');
    people = r.people || [];
    const active = people.filter(p => p.status !== 'no_show');
    c.booked = active.length;
    c.noshow = people.length - active.length;
    c.trials = active.filter(p => p.booking_type === 'trial').length;
    renderBoard();
    renderHead();
    renderRoster();
    if (lastHits.length) renderHits(lastHits);
  } catch (e) {
    if (my !== rosterSeq) return;
    if (!silent) { people = []; renderRoster(); }
    toast(e.message || 'Could not load sign-ups');
  }
}

function choose(key) {
  if (sel === key) return;
  sel = key;
  clearArm();
  searchSeq++;
  lastHits = [];
  $('q').value = '';
  $('addmsg').textContent = '';
  $('hits').innerHTML = '';
  renderBoard();
  renderHead();
  loadRoster();
}

function arm(id, type) {
  armKey = id + ':' + type;
  clearTimeout(armTimer);
  armTimer = setTimeout(() => { armKey = null; renderRoster(); }, 5000);
  renderRoster();
}

async function postJson(url, body) {
  const res = await fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    credentials: 'same-origin',
    body: JSON.stringify(body),
  });
  const data = await res.json().catch(() => ({}));
  if (!res.ok || data.success === false) throw new Error(data.message || 'Request failed');
  return data;
}

async function doNoShow(id, type) {
  if (busy) return;
  const row = (people || []).find(p => String(p.booking_id) === String(id) && p.booking_type === type);
  const prev = row ? row.status : '';
  busy = true;
  clearArm();
  if (row) row.status = 'no_show';
  renderRoster();
  try {
    await postJson('../api/booking-action.php', { booking_id: Number(id), booking_type: type, action: 'no_show' });
    toast(type === 'regular'
      ? 'Marked no-show. They’ll get the missed-class reminder.'
      : 'Trial marked no-show.');
    await load(true);
  } catch (e) {
    if (row) row.status = prev;
    toast(e.message || 'Could not mark no-show');
  } finally {
    busy = false;
    renderRoster();
  }
}

async function doAdd(userId) {
  const c = findSel();
  if (!c || busy) return;
  busy = true;
  $('addmsg').textContent = '';
  renderHits(lastHits);
  try {
    await postJson('../api/add-member-booking.php', { user_id: userId, class_id: c.id, date: c.date });
    $('q').value = '';
    lastHits = [];
    $('hits').innerHTML = '';
    toast('Added to class. They’ll get the forgot-to-sign-up reminder.');
    await load(true);
  } catch (e) {
    $('addmsg').textContent = e.message || 'Could not add this member';
  } finally {
    busy = false;
    renderRoster();
    if (lastHits.length) renderHits(lastHits);
  }
}

async function searchMembers() {
  const q = $('q').value.trim();
  const my = ++searchSeq;
  if (q.length < 2) { renderHits(); return; }
  renderHits(null, 'Searching…');
  try {
    const res = await fetch('../api/search-members.php?q=' + encodeURIComponent(q), { cache: 'no-store', credentials: 'same-origin' });
    const data = await res.json();
    if (my !== searchSeq) return;
    renderHits(data.members || []);
  } catch (e) {
    if (my !== searchSeq) return;
    renderHits(null, 'Search failed');
  }
}

function clock() {
  const d = new Date(nowS() * 1000);
  $('clk').textContent = d.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit', timeZone: 'Asia/Taipei' });
  $('date').textContent = d.toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short', timeZone: 'Asia/Taipei' });
}

$('who').textContent = ME;
function shiftTo(n) {
  SHIFT = n;
  sel = null;
  people = null;
  clearArm();
  $('sched').innerHTML = '<div class="empty">Loading…</div>';
  $('head').innerHTML = '';
  $('roster').innerHTML = '';
  $('addbox').classList.add('hide');
  load(false);
}
$('prev').onclick = () => shiftTo(SHIFT - 1);
$('next').onclick = () => shiftTo(SHIFT + 1);
$('today').onclick = () => shiftTo(0);
$('q').addEventListener('input', () => {
  $('addmsg').textContent = '';
  clearTimeout(searchTimer);
  searchTimer = setTimeout(searchMembers, 250);
});
document.body.addEventListener('click', e => {
  const pick = e.target.closest('[data-pick]');
  if (pick) { choose(pick.dataset.pick); return; }
  const ns = e.target.closest('[data-noshow]');
  if (ns) {
    const id = ns.dataset.noshow, type = ns.dataset.type;
    if (armKey === id + ':' + type) doNoShow(id, type);
    else arm(id, type);
    return;
  }
  const add = e.target.closest('[data-add]');
  if (add) doAdd(Number(add.dataset.add));
});

clock();
setInterval(clock, 1000);
load(false);
setInterval(() => { if (!busy && !armKey && document.activeElement !== $('q')) load(true); }, 30000);
</script>
</body></html>
