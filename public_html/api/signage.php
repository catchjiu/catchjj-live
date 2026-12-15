<?php
/**
 * Public read-only board for the gym TV.
 *
 * Reads (counts, public class/event labels, and member FIRST NAMES + photos for shout-outs only — no member names):
 *   classes.name, name_zh, day_of_week, start_time, end_time, capacity, is_active, coach_id
 *   users.first_name (the coach on the class, joined by coach_id)
 *   bookings.class_id, booking_date, status  → COUNT, status not cancelled/waitlist
 *   trial_bookings.class_id, booking_date, status → COUNT, status not cancelled
 *   events.title, title_zh, event_date, event_time, is_active, location, location_zh (if those columns exist)
 *   competitions.name, date, start_time, location, status
 *   upcoming_competitions.name, start_date, end_date, is_active, location, location_zh (if those columns exist)
 *   ticker_items.message, message_zh, icon, is_active, expires_at
 *   signage_technique (kids and adults), when that table exists, incl. video_id
 *   users.first_name, dob (month/day only), profile_picture_url, signage_opt_out -> shoutouts
 *   bookings.user_id, booking_date, attended/status -> 50-class milestones
 *
 * Optional ?now=2026-11-02T18:30 is interpreted as Asia/Taipei.
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/../db_config.php';
require_once __DIR__ . '/../includes/signage_shoutouts.php';

date_default_timezone_set('Asia/Taipei');

function signage_fail(): void
{
    http_response_code(500);
    echo json_encode([
        'now' => null,
        'nextClass' => null,
        'followingClass' => null,
        'week' => null,
        'events' => null,
    ]);
    exit;
}

function signage_now(): DateTimeImmutable
{
    $tz = new DateTimeZone('Asia/Taipei');
    $raw = isset($_GET['now']) ? trim((string) $_GET['now']) : '';
    if ($raw !== '' && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(?::\d{2})?$/', $raw)) {
        $stamp = strlen($raw) === 16 ? $raw . ':00' : $raw;
        $dt = DateTimeImmutable::createFromFormat('Y-m-d\TH:i:s', $stamp, $tz);
        $errors = DateTimeImmutable::getLastErrors();
        $clean = $errors === false || (empty($errors['warning_count']) && empty($errors['error_count']));
        if ($dt instanceof DateTimeImmutable && $clean) {
            return $dt;
        }
    }
    return new DateTimeImmutable('now', $tz);
}

function signage_columns(mysqli $link, string $table): array
{
    $allowed = [
        'classes' => true,
        'users' => true,
        'bookings' => true,
        'trial_bookings' => true,
        'events' => true,
        'competitions' => true,
        'upcoming_competitions' => true,
        'ticker_items' => true,
        'signage_technique' => true,
    ];
    if (!isset($allowed[$table])) {
        return [];
    }
    try {
        $res = mysqli_query($link, "SHOW COLUMNS FROM `{$table}`");
    } catch (mysqli_sql_exception $e) {
        return [];
    }
    if (!$res) {
        return [];
    }
    $cols = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $cols[$row['Field']] = true;
    }
    mysqli_free_result($res);
    return $cols;
}

function signage_select(mysqli $link, string $sql, string $types, array $params): ?array
{
    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        return null;
    }
    if ($types !== '') {
        $bind = [$types];
        foreach ($params as $i => $_) {
            $bind[] = &$params[$i];
        }
        if (!call_user_func_array([$stmt, 'bind_param'], $bind)) {
            mysqli_stmt_close($stmt);
            return null;
        }
    }
    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        return null;
    }
    $result = mysqli_stmt_get_result($stmt);
    if (!$result) {
        mysqli_stmt_close($stmt);
        return null;
    }
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    mysqli_free_result($result);
    mysqli_stmt_close($stmt);
    return $rows;
}

function signage_hhmm(?string $time): string
{
    $time = trim((string) $time);
    if ($time === '') {
        return '';
    }
    if (preg_match('/^(\d{2}:\d{2})/', $time, $m)) {
        return $m[1];
    }
    return '';
}

function signage_iso(DateTimeImmutable $dt): string
{
    return $dt->format('Y-m-d\TH:i:sP');
}

function signage_span(DateTimeImmutable $day, string $start, string $end): array
{
    $tz = $day->getTimezone();
    $date = $day->format('Y-m-d');
    $start = strlen($start) === 5 ? $start . ':00' : $start;
    $end = strlen($end) === 5 ? $end . ':00' : $end;
    $s = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $date . ' ' . $start, $tz);
    $e = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $date . ' ' . $end, $tz);
    if (!$s || !$e) {
        return [null, null, 0];
    }
    if ($e <= $s) {
        $e = $e->modify('+1 day');
    }
    $mins = (int) round(($e->getTimestamp() - $s->getTimestamp()) / 60);
    return [$s, $e, max(1, $mins)];
}

function signage_kind(string $source, string $title, string $titleZh): string
{
    $hay = function_exists('mb_strtolower')
        ? mb_strtolower($title . ' ' . $titleZh, 'UTF-8')
        : strtolower($title . ' ' . $titleZh);
    if (preg_match('/open\s*mat|openmat|自由練|公開課|開放練習/u', $hay)) {
        return 'open_mat';
    }
    if ($source !== 'event' || preg_match('/competi|tournament|比賽|錦標賽|公開賽/u', $hay)) {
        return 'competition';
    }
    return 'seminar';
}

function signage_display_name(string $name): string
{
    $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');
    if ($name === '') {
        return '';
    }
    $name = preg_replace('/no[\s\-]*gi/iu', 'No-Gi', $name) ?? $name;
    $name = preg_replace('/(?<![\p{L}\-])gi(?![\p{L}])/iu', 'Gi', $name) ?? $name;
    $acronyms = ['BJJ' => true, 'JJ' => true, 'MMA' => true, 'ADCC' => true, 'IBJJF' => true, 'ASJJF' => true, 'SJJIF' => true, 'AJP' => true, 'UFC' => true, 'NAGA' => true];
    $parts = preg_split('/(\s+|&|\/)/u', $name, -1, PREG_SPLIT_DELIM_CAPTURE);
    if ($parts === false) {
        return $name;
    }
    $out = '';
    foreach ($parts as $part) {
        if ($part === '' || preg_match('/^\s+$/u', $part) || $part === '&' || $part === '/') {
            $out .= $part;
            continue;
        }
        if (preg_match('/^No-Gi$/iu', $part)) {
            $out .= 'No-Gi';
            continue;
        }
        if (preg_match('/^Gi$/iu', $part)) {
            $out .= 'Gi';
            continue;
        }
        $letters = preg_replace('/[^A-Za-z]/', '', $part) ?? '';
        $upper = strtoupper($letters);
        if ($letters !== '' && (isset($acronyms[$upper]) || preg_match('/JJ/i', $letters))) {
            $out .= preg_replace('/[A-Za-z]+/', $upper, $part, 1) ?? $part;
            continue;
        }
        $out .= preg_replace_callback('/[A-Za-z][A-Za-z\']*/', function ($m) {
            return ucfirst(strtolower($m[0]));
        }, $part) ?? $part;
    }
    $out = trim(preg_replace('/\s+/u', ' ', $out) ?? '');
    $out = preg_replace('/\(\s+/u', '(', $out) ?? $out;
    $out = preg_replace('/\s+\)/u', ')', $out) ?? $out;
    return $out;
}

function signage_gi_style(string $name): ?string
{
    if (preg_match('/no[\s\-]*gi/iu', $name)) {
        return 'No-Gi';
    }
    if (preg_match('/(?<![\p{L}\-])gi(?![\p{L}])/iu', $name)) {
        return 'Gi';
    }
    return null;
}

function signage_strip_event_tail(string $name): string
{
    $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');
    $prev = null;
    while ($name !== '' && $name !== $prev) {
        $prev = $name;
        $name = preg_replace('/[\s.]+$/u', '', $name) ?? $name;
        $name = preg_replace('/\s*(?:\(\s*no[\s\-]*gi\s*\)|\(\s*gi\s*\)|no[\s\-]*gi|(?<![\p{L}\-])gi(?![\p{L}])|event)\s*$/iu', '', $name) ?? $name;
    }
    return trim($name, " \t.");
}

function signage_event_key(string $name): string
{
    $base = signage_strip_event_tail($name);
    $base = function_exists('mb_strtolower') ? mb_strtolower($base, 'UTF-8') : strtolower($base);
    return trim(preg_replace('/\s+/u', ' ', $base) ?? '');
}

function signage_clean_title(string $name): string
{
    $stripped = signage_strip_event_tail($name);
    $clean = signage_display_name($stripped !== '' ? $stripped : $name);
    return $clean !== '' ? $clean : signage_display_name($name);
}

function signage_text_len(string $text): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($text, 'UTF-8');
    }
    return preg_match_all('/./u', $text) ?: strlen($text);
}

function signage_place(string $en, string $zh): string
{
    $en = trim($en);
    $zh = trim($zh);
    if ($en !== '' && $zh !== '' && $en !== $zh) {
        return $en . ' · ' . $zh;
    }
    return $en !== '' ? $en : $zh;
}

function signage_better_place(string $current, string $next): string
{
    if ($current === '') {
        return $next;
    }
    if ($next === '') {
        return $current;
    }
    $currentBoth = strpos($current, '·') !== false;
    $nextBoth = strpos($next, '·') !== false;
    if ($nextBoth && !$currentBoth) {
        return $next;
    }
    return $current;
}

function signage_ordinal(int $n): string
{
    $mod100 = $n % 100;
    if ($mod100 >= 11 && $mod100 <= 13) {
        return $n . 'th';
    }
    return match ($n % 10) {
        1 => $n . 'st',
        2 => $n . 'nd',
        3 => $n . 'rd',
        default => $n . 'th',
    };
}

function signage_coach_lines(string $name, string $belt, int $degree): array
{
    $name = trim($name);
    if ($name === '') {
        return ['Catch', ''];
    }
    $isBlack = preg_match('/black/i', $belt) === 1;
    if (!$isBlack) {
        return ['Coach ' . $name, ''];
    }
    // Degree lives on belt_stripes. Daniel's profile is Black with no number saved.
    if ($degree <= 0 && strcasecmp($name, 'Daniel') === 0) {
        $degree = 3;
    }
    $rank = $degree > 0 ? signage_ordinal($degree) . ' degree black belt' : '';
    return ['Professor ' . $name, $rank];
}

function signage_coach_photo(string $coach, string $profileUrl): ?string
{
    $profileUrl = trim($profileUrl);
    if ($profileUrl !== '' && stripos($profileUrl, 'placehold.co') === false) {
        if (preg_match('#^https?://#i', $profileUrl)) {
            return $profileUrl;
        }
        $rel = $profileUrl;
        if (strpos($rel, '../') === 0) {
            $rel = substr($rel, 3);
        }
        $rel = ltrim(str_replace('\\', '/', $rel), '/');
        if (strpos($rel, 'uploads/') === 0 && strpos($rel, '..') === false) {
            $file = dirname(__DIR__) . '/' . $rel;
            if (is_file($file)) {
                return '../' . $rel;
            }
        }
    }
    $coach = trim($coach);
    if ($coach === '') {
        return null;
    }
    $slug = strtolower($coach);
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    $slug = trim($slug, '-');
    if ($slug === '') {
        return null;
    }
    $file = dirname(__DIR__) . '/signage/img/coaches/' . $slug . '.webp';
    if (!is_file($file)) {
        return null;
    }
    return 'img/coaches/' . $slug . '.webp';
}

function signage_group_events(array $events): array
{
    foreach ($events as &$ev) {
        $raw = (string) ($ev['name'] ?? '');
        $ev['_key'] = signage_event_key($raw);
        $ev['_clean'] = signage_clean_title($raw);
        $ev['_place'] = signage_place((string) ($ev['location'] ?? ''), (string) ($ev['locationZh'] ?? ''));
    }
    unset($ev);
    usort($events, function ($a, $b) {
        $cmp = strcmp($a['_key'], $b['_key']);
        if ($cmp !== 0) {
            return $cmp;
        }
        return strcmp($a['date'] . ' ' . ($a['time'] ?? ''), $b['date'] . ' ' . ($b['time'] ?? ''));
    });

    $grouped = [];
    foreach ($events as $ev) {
        $style = signage_gi_style((string) $ev['name']);
        $session = [
            'date' => (string) $ev['date'],
            'style' => $style,
            'time' => (string) ($ev['time'] ?? ''),
        ];
        $last = $grouped[count($grouped) - 1] ?? null;
        $join = false;
        if ($last && $ev['_key'] !== '' && $last['key'] === $ev['_key']) {
            $cur = DateTimeImmutable::createFromFormat('Y-m-d', (string) $ev['date']);
            $anchors = array_column($last['sessions'], 'date');
            if (!empty($last['endDate'])) {
                $anchors[] = $last['endDate'];
            }
            if ($cur) {
                foreach ($anchors as $anchor) {
                    $prev = DateTimeImmutable::createFromFormat('Y-m-d', (string) $anchor);
                    if (!$prev) {
                        continue;
                    }
                    $days = abs((int) $prev->diff($cur)->format('%r%a'));
                    if ($days <= 1) {
                        $join = true;
                        break;
                    }
                }
            }
        }
        if ($join) {
            $idx = count($grouped) - 1;
            $grouped[$idx]['sessions'][] = $session;
            $clean = (string) $ev['_clean'];
            if ($clean !== '' && ($grouped[$idx]['name'] === '' || signage_text_len($clean) < signage_text_len($grouped[$idx]['name']))) {
                $grouped[$idx]['name'] = $clean;
            }
            if ($grouped[$idx]['nameZh'] === '' && !empty($ev['nameZh'])) {
                $grouped[$idx]['nameZh'] = $ev['nameZh'];
            }
            $grouped[$idx]['location'] = signage_better_place($grouped[$idx]['location'], (string) $ev['_place']);
            $end = (string) ($ev['endDate'] ?? '');
            if ($end !== '' && ($grouped[$idx]['endDate'] === null || $end > $grouped[$idx]['endDate'])) {
                $grouped[$idx]['endDate'] = $end;
            }
            continue;
        }
        $grouped[] = [
            'name' => (string) $ev['_clean'],
            'nameZh' => (string) ($ev['nameZh'] ?? ''),
            'date' => (string) $ev['date'],
            'endDate' => $ev['endDate'] ?? null,
            'time' => (string) ($ev['time'] ?? ''),
            'location' => (string) $ev['_place'],
            'kind' => (string) ($ev['kind'] ?? 'seminar'),
            'sessions' => [$session],
            'key' => (string) $ev['_key'],
        ];
    }

    foreach ($grouped as &$card) {
        $seen = [];
        $sessions = [];
        foreach ($card['sessions'] as $session) {
            $token = $session['date'] . '|' . ($session['style'] ?? '') . '|' . ($session['time'] ?? '');
            if (isset($seen[$token])) {
                continue;
            }
            $seen[$token] = true;
            $sessions[] = $session;
        }
        usort($sessions, function ($a, $b) {
            $cmp = strcmp($a['date'], $b['date']);
            if ($cmp !== 0) {
                return $cmp;
            }
            return strcmp((string) ($a['style'] ?? ''), (string) ($b['style'] ?? ''));
        });
        $dates = array_column($sessions, 'date');
        if (!empty($card['endDate'])) {
            $dates[] = $card['endDate'];
        }
        sort($dates);
        $card['date'] = $dates[0] ?? $card['date'];
        $lastDate = $dates[count($dates) - 1] ?? $card['date'];
        $card['endDate'] = ($lastDate !== '' && $lastDate !== $card['date']) ? $lastDate : null;
        $onePlain = count($sessions) === 1 && $sessions[0]['style'] === null && $sessions[0]['time'] === '';
        $card['sessions'] = $onePlain ? [] : $sessions;
        unset($card['key'], $card['time']);
    }
    unset($card);

    usort($grouped, function ($a, $b) {
        return strcmp($a['date'] . $a['name'], $b['date'] . $b['name']);
    });
    return $grouped;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['now' => null, 'nextClass' => null, 'week' => null, 'events' => null]);
    exit;
}

if (empty($link) || !($link instanceof mysqli)) {
    signage_fail();
}

$now = signage_now();
$tz = $now->getTimezone();
$weekdayIndex = (int) $now->format('N');
$monday = $now->setTime(0, 0)->modify('-' . ($weekdayIndex - 1) . ' days');
$rangeStart = $monday->format('Y-m-d');
$rangeEnd = $monday->modify('+13 days')->format('Y-m-d');

$classCols = signage_columns($link, 'classes');
$userCols = signage_columns($link, 'users');
if (empty($classCols['name']) || empty($classCols['day_of_week']) || empty($classCols['start_time']) || empty($classCols['end_time'])) {
    signage_fail();
}

$coachSql = "'' AS coach";
$photoSql = "'' AS coach_photo";
$beltSql = "'' AS coach_belt";
$degreeSql = '0 AS coach_degree';
$join = '';
if (!empty($classCols['coach_id']) && !empty($userCols['first_name'])) {
    $coachSql = "TRIM(COALESCE(u.first_name, '')) AS coach";
    $photoSql = !empty($userCols['profile_picture_url'])
        ? "TRIM(COALESCE(u.profile_picture_url, '')) AS coach_photo"
        : "'' AS coach_photo";
    $beltSql = !empty($userCols['belt_color'])
        ? "TRIM(COALESCE(u.belt_color, '')) AS coach_belt"
        : "'' AS coach_belt";
    if (!empty($userCols['belt_stripes'])) {
        $degreeSql = 'COALESCE(u.belt_stripes, 0) AS coach_degree';
    } elseif (!empty($userCols['stripes'])) {
        $degreeSql = 'COALESCE(u.stripes, 0) AS coach_degree';
    } else {
        $degreeSql = '0 AS coach_degree';
    }
    $join = 'LEFT JOIN users u ON u.id = c.coach_id';
}
$nameZhSql = !empty($classCols['name_zh']) ? 'c.name_zh' : "''";
$capacitySql = !empty($classCols['capacity']) ? 'c.capacity' : '0';
$where = !empty($classCols['is_active']) ? 'WHERE c.is_active = 1' : '';

$classRows = signage_select(
    $link,
    "SELECT c.id, c.name, {$nameZhSql} AS name_zh, c.day_of_week, c.start_time, c.end_time, {$capacitySql} AS capacity, {$coachSql}, {$photoSql}, {$beltSql}, {$degreeSql}
     FROM classes c
     {$join}
     {$where}
     ORDER BY c.start_time, c.id",
    '',
    []
);
if ($classRows === null) {
    signage_fail();
}

$counts = [];
$bookCols = signage_columns($link, 'bookings');
if (!empty($bookCols['class_id']) && !empty($bookCols['booking_date'])) {
    $statusSql = !empty($bookCols['status']) ? "AND status NOT IN ('cancelled', 'waitlist')" : '';
    $bookRows = signage_select(
        $link,
        "SELECT class_id, booking_date, COUNT(*) AS n
         FROM bookings
         WHERE booking_date BETWEEN ? AND ? {$statusSql}
         GROUP BY class_id, booking_date",
        'ss',
        [$rangeStart, $rangeEnd]
    );
    if ($bookRows === null) {
        signage_fail();
    }
    foreach ($bookRows as $row) {
        $key = (int) $row['class_id'] . '|' . $row['booking_date'];
        $counts[$key] = ($counts[$key] ?? 0) + (int) $row['n'];
    }
}

$trialCols = signage_columns($link, 'trial_bookings');
if (!empty($trialCols['class_id']) && !empty($trialCols['booking_date'])) {
    $statusSql = !empty($trialCols['status']) ? "AND status <> 'cancelled'" : '';
    $trialRows = signage_select(
        $link,
        "SELECT class_id, booking_date, COUNT(*) AS n
         FROM trial_bookings
         WHERE booking_date BETWEEN ? AND ? {$statusSql}
         GROUP BY class_id, booking_date",
        'ss',
        [$rangeStart, $rangeEnd]
    );
    if ($trialRows === null) {
        signage_fail();
    }
    foreach ($trialRows as $row) {
        $key = (int) $row['class_id'] . '|' . $row['booking_date'];
        $counts[$key] = ($counts[$key] ?? 0) + (int) $row['n'];
    }
}

$dayLabels = [
    'Monday' => ['Mon', 'M', '一'],
    'Tuesday' => ['Tue', 'T', '二'],
    'Wednesday' => ['Wed', 'W', '三'],
    'Thursday' => ['Thu', 'T', '四'],
    'Friday' => ['Fri', 'F', '五'],
    'Saturday' => ['Sat', 'S', '六'],
    'Sunday' => ['Sun', 'S', '日'],
];
$todayKey = $now->format('Y-m-d');
$tomorrowKey = $now->modify('+1 day')->format('Y-m-d');
$tomorrowClasses = [];

$byDay = [];
foreach ($classRows as $row) {
    $dayName = (string) $row['day_of_week'];
    if (!isset($byDay[$dayName])) {
        $byDay[$dayName] = [];
    }
    $byDay[$dayName][] = $row;
}

$week = [];
$candidates = [];

for ($i = 0; $i < 14; $i++) {
    $day = $monday->modify('+' . $i . ' days');
    $dayName = $day->format('l');
    $dateKey = $day->format('Y-m-d');
    $classesOut = [];
    foreach ($byDay[$dayName] ?? [] as $row) {
        [$startAt, $endAt, $mins] = signage_span($day, (string) $row['start_time'], (string) $row['end_time']);
        if (!$startAt || !$endAt) {
            continue;
        }
        $item = [
            'name' => signage_display_name((string) $row['name']),
            'nameZh' => trim((string) ($row['name_zh'] ?? '')),
            'start' => $startAt->format('H:i'),
            'end' => $endAt->format('H:i'),
            'startsAt' => signage_iso($startAt),
            'endsAt' => signage_iso($endAt),
            'durationMin' => $mins,
            'signedUp' => (int) ($counts[(int) $row['id'] . '|' . $dateKey] ?? 0),
            'capacity' => (int) $row['capacity'],
        ];
        if ($i < 7) {
            $classesOut[] = $item;
        }
        if ($dateKey === $tomorrowKey) {
            $tomorrowClasses[] = $item;
        }
        if ($startAt <= $now) {
            continue;
        }
        $cand = $item;
        $cand['coach'] = trim((string) ($row['coach'] ?? ''));
        $cand['coachPhoto'] = signage_coach_photo($cand['coach'], (string) ($row['coach_photo'] ?? ''));
        [$cand['coachLabel'], $cand['coachRank']] = signage_coach_lines(
            $cand['coach'],
            (string) ($row['coach_belt'] ?? ''),
            (int) ($row['coach_degree'] ?? 0)
        );
        $candidates[] = ['score' => $startAt->getTimestamp(), 'name' => $cand['name'], 'item' => $cand];
    }
    if ($i < 7) {
        $labels = $dayLabels[$dayName] ?? [$dayName, substr($dayName, 0, 1), ''];
        $week[] = [
            'date' => $dateKey,
            'weekday' => $labels[0],
            'letter' => $labels[1],
            'letterZh' => $labels[2],
            'dayNum' => (int) $day->format('j'),
            'isToday' => $dateKey === $todayKey,
            'classes' => $classesOut,
        ];
    }
}

usort($candidates, function ($a, $b) {
    if ($a['score'] === $b['score']) {
        return strcmp($a['name'], $b['name']);
    }
    return $a['score'] < $b['score'] ? -1 : 1;
});
$next = $candidates[0]['item'] ?? null;
$following = $candidates[1]['item'] ?? null;

$events = [];
$seenEvents = [];

$pushEvent = function (array $event) use (&$events, &$seenEvents): void {
    $key = function_exists('mb_strtolower')
        ? mb_strtolower($event['name'], 'UTF-8') . '|' . $event['date']
        : strtolower($event['name']) . '|' . $event['date'];
    if (isset($seenEvents[$key])) {
        return;
    }
    $seenEvents[$key] = true;
    $events[] = $event;
};

$eventCols = signage_columns($link, 'events');
if (!empty($eventCols['title']) && !empty($eventCols['event_date'])) {
    $zhSql = !empty($eventCols['title_zh']) ? 'title_zh' : "'' AS title_zh";
    $timeSql = !empty($eventCols['event_time']) ? 'event_time' : "'' AS event_time";
    $locSql = !empty($eventCols['location']) ? 'location' : "'' AS location";
    $locZhSql = !empty($eventCols['location_zh']) ? 'location_zh' : "'' AS location_zh";
    $activeSql = !empty($eventCols['is_active']) ? 'AND is_active = 1' : '';
    $order = !empty($eventCols['event_time']) ? 'ORDER BY event_date ASC, event_time ASC' : 'ORDER BY event_date ASC';
    $eventRows = signage_select(
        $link,
        "SELECT title, {$zhSql}, event_date, {$timeSql}, {$locSql}, {$locZhSql}
         FROM events
         WHERE event_date >= ? {$activeSql}
         {$order}
         LIMIT 24",
        's',
        [$todayKey]
    );
    if ($eventRows === null) {
        signage_fail();
    }
    foreach ($eventRows as $row) {
        $name = trim((string) $row['title']);
        $nameZh = trim((string) ($row['title_zh'] ?? ''));
        $pushEvent([
            'name' => $name,
            'nameZh' => $nameZh,
            'date' => (string) $row['event_date'],
            'endDate' => null,
            'time' => signage_hhmm($row['event_time'] ?? ''),
            'location' => trim((string) ($row['location'] ?? '')),
            'locationZh' => trim((string) ($row['location_zh'] ?? '')),
            'kind' => signage_kind('event', $name, $nameZh),
        ]);
    }
}

$compCols = signage_columns($link, 'competitions');
if (!empty($compCols['name']) && !empty($compCols['date'])) {
    $zhSql = !empty($compCols['name_zh']) ? 'name_zh' : "'' AS name_zh";
    $timeSql = !empty($compCols['start_time']) ? 'start_time' : "'' AS start_time";
    $locSql = !empty($compCols['location']) ? 'location' : "'' AS location";
    $locZhSql = !empty($compCols['location_zh']) ? 'location_zh' : "'' AS location_zh";
    $statusSql = !empty($compCols['status']) ? "AND status IN ('upcoming', 'active')" : '';
    $compRows = signage_select(
        $link,
        "SELECT name, {$zhSql}, date, {$timeSql}, {$locSql}, {$locZhSql}
         FROM competitions
         WHERE date >= ? {$statusSql}
         ORDER BY date ASC
         LIMIT 24",
        's',
        [$todayKey]
    );
    if ($compRows === null) {
        signage_fail();
    }
    foreach ($compRows as $row) {
        $name = trim((string) $row['name']);
        $pushEvent([
            'name' => $name,
            'nameZh' => trim((string) ($row['name_zh'] ?? '')),
            'date' => (string) $row['date'],
            'endDate' => null,
            'time' => signage_hhmm($row['start_time'] ?? ''),
            'location' => trim((string) ($row['location'] ?? '')),
            'locationZh' => trim((string) ($row['location_zh'] ?? '')),
            'kind' => signage_kind('competition', $name, ''),
        ]);
    }
}

$upCols = signage_columns($link, 'upcoming_competitions');
if (!empty($upCols['name']) && !empty($upCols['start_date'])) {
    $zhSql = !empty($upCols['name_zh']) ? 'name_zh' : "'' AS name_zh";
    $endSql = !empty($upCols['end_date']) ? 'end_date' : 'start_date AS end_date';
    $locSql = !empty($upCols['location']) ? 'location' : "'' AS location";
    $locZhSql = !empty($upCols['location_zh']) ? 'location_zh' : "'' AS location_zh";
    $activeSql = !empty($upCols['is_active']) ? 'AND is_active = 1' : '';
    $endFilter = !empty($upCols['end_date']) ? 'end_date >= ?' : 'start_date >= ?';
    $upRows = signage_select(
        $link,
        "SELECT name, {$zhSql}, start_date, {$endSql}, {$locSql}, {$locZhSql}
         FROM upcoming_competitions
         WHERE {$endFilter} {$activeSql}
         ORDER BY start_date ASC
         LIMIT 24",
        's',
        [$todayKey]
    );
    if ($upRows === null) {
        signage_fail();
    }
    foreach ($upRows as $row) {
        $name = trim((string) $row['name']);
        $start = (string) $row['start_date'];
        $end = (string) ($row['end_date'] ?? $start);
        $pushEvent([
            'name' => $name,
            'nameZh' => trim((string) ($row['name_zh'] ?? '')),
            'date' => $start,
            'endDate' => ($end !== '' && $end !== $start) ? $end : null,
            'time' => '',
            'location' => trim((string) ($row['location'] ?? '')),
            'locationZh' => trim((string) ($row['location_zh'] ?? '')),
            'kind' => signage_kind('competition', $name, ''),
        ]);
    }
}

usort($events, function ($a, $b) {
    return strcmp($a['date'] . ' ' . ($a['time'] ?? '') . ' ' . $a['name'], $b['date'] . ' ' . ($b['time'] ?? '') . ' ' . $b['name']);
});
$events = array_slice(signage_group_events($events), 0, 4);

$news = [];
$tickerCols = signage_columns($link, 'ticker_items');
if (!empty($tickerCols['message'])) {
    $zhSql = !empty($tickerCols['message_zh']) ? 'message_zh' : "'' AS message_zh";
    $iconSql = !empty($tickerCols['icon']) ? 'icon' : "'⭐' AS icon";
    $activeSql = !empty($tickerCols['is_active']) ? 'AND is_active = 1' : '';
    $expireSql = !empty($tickerCols['expires_at']) ? 'AND (expires_at IS NULL OR expires_at >= CURDATE())' : '';
    $newsRows = signage_select(
        $link,
        "SELECT id, message, {$zhSql}, {$iconSql}
         FROM ticker_items
         WHERE message <> '' {$activeSql} {$expireSql}
         ORDER BY id DESC
         LIMIT 4",
        '',
        []
    );
    if ($newsRows === null) {
        signage_fail();
    }
    foreach ($newsRows as $row) {
        $message = trim((string) ($row['message'] ?? ''));
        $messageZh = trim((string) ($row['message_zh'] ?? ''));
        if ($message === '' && $messageZh === '') {
            continue;
        }
        $news[] = [
            'message' => $message,
            'messageZh' => $messageZh,
            'icon' => trim((string) ($row['icon'] ?? '')) ?: '⭐',
        ];
    }
}

$technique = ['kids' => null, 'adults' => null];
$techCols = signage_columns($link, 'signage_technique');
if (!empty($techCols['audience']) && !empty($techCols['title_en'])) {
    $videoSql = !empty($techCols['video_id']) ? 'video_id' : "'' AS video_id";
    $techRows = signage_select(
        $link,
        "SELECT audience, title_en, title_zh, desc_en, desc_zh, image, week_of, $videoSql
         FROM signage_technique
         WHERE audience IN ('kids', 'adults')",
        '',
        []
    );
    if ($techRows === null) {
        signage_fail();
    }
    foreach ($techRows as $row) {
        $audience = (string) ($row['audience'] ?? '');
        if ($audience !== 'kids' && $audience !== 'adults') {
            continue;
        }
        $titleEn = trim((string) ($row['title_en'] ?? ''));
        $titleZh = trim((string) ($row['title_zh'] ?? ''));
        $descEn = trim((string) ($row['desc_en'] ?? ''));
        $descZh = trim((string) ($row['desc_zh'] ?? ''));
        if ($titleEn === '' && $titleZh === '' && $descEn === '' && $descZh === '') {
            continue;
        }
        $image = trim((string) ($row['image'] ?? ''));
        $image = str_replace('\\', '/', $image);
        if ($image === '' || strpos($image, '..') !== false || strpos($image, 'img/technique/') !== 0 || !is_file(dirname(__DIR__) . '/signage/' . $image)) {
            $image = '';
        }
        $technique[$audience] = [
            'titleEn' => $titleEn,
            'titleZh' => $titleZh,
            'descEn' => $descEn,
            'descZh' => $descZh,
            'image' => $image,
            'videoId' => preg_match('/^[A-Za-z0-9_-]{11}$/', (string) ($row['video_id'] ?? '')) ? (string) $row['video_id'] : '',
            'weekOf' => !empty($row['week_of']) ? (string) $row['week_of'] : '',
        ];
    }
}

$shoutouts = ['birthdays' => [], 'milestones' => []];
try {
    $shoutouts = signage_shoutouts(
        $link,
        $now,
        signage_columns($link, 'users'),
        signage_columns($link, 'bookings'),
        function (string $first, string $url): ?string {
            return signage_coach_photo('', $url); // profile photo only, no coach-file fallback
        }
    );
} catch (Throwable $e) {
    error_log('signage shoutouts: ' . $e->getMessage());
}

echo json_encode([
    'now' => signage_iso($now),
    'nextClass' => $next,
    'followingClass' => $following,
    'tomorrow' => $tomorrowClasses,
    'week' => $week,
    'events' => $events,
    'technique' => $technique,
    'news' => $news,
    'shoutouts' => $shoutouts,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
