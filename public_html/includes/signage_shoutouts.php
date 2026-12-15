<?php
/**
 * Birthday + class-milestone shout-outs for the gym TV (round 4).
 * Members: FIRST NAME + profile photo. Coaches (role = 'coach'): first + last name, because some
 * coach rows have first_name 'Coach'; 'Coach' with no last name falls back to nickname.
 * Never returns DOB or age.
 * Eligible: role = 'coach' (any status), OR role member/competitor with
 * account_status = 'active' AND payment_status = 'active' AND not frozen today.
 * admin (unless also coach), parent and editor are never shown.
 * Members with users.signage_opt_out = 1 are skipped when that column exists.
 *
 * Birthdays: users.dob month/day falls Monday..Sunday of the current week (Asia/Taipei).
 * Milestones: attended-class count crossed a multiple of 50 during the last 7 days.
 * Attended = bookings.attended = 1 OR bookings.status = 'attended' (same rule as admin_dashboard).
 */

function signage_shoutouts(mysqli $link, DateTimeImmutable $now, array $userCols, array $bookingCols, callable $photo): array
{
    $out = ['birthdays' => [], 'milestones' => []];
    if (empty($userCols['first_name'])) {
        return $out;
    }
    $photoCol = !empty($userCols['profile_picture_url']) ? "TRIM(COALESCE(u.profile_picture_url, ''))" : "''";
    $optOut = !empty($userCols['signage_opt_out']) ? ' AND COALESCE(u.signage_opt_out, 0) = 0' : '';
    $activeSql = signage_shoutout_eligible_sql($userCols);
    $roleCol = !empty($userCols['role']) ? 'u.role' : "''";
    $lastCol = !empty($userCols['last_name']) ? "TRIM(COALESCE(u.last_name, ''))" : "''";
    $nickCol = !empty($userCols['nickname']) ? "TRIM(COALESCE(u.nickname, ''))" : "''";
    $nameCols = "TRIM(u.first_name) AS first_name, $lastCol AS last_name, $nickCol AS nickname, $roleCol AS role";
    $monday = $now->setTime(0, 0)->modify('-' . ((int) $now->format('N') - 1) . ' days');

    // ---- Birthdays this week
    if (!empty($userCols['dob'])) {
        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $days[] = $monday->modify("+{$i} days");
        }
        $keys = array_map(function ($d) { return $d->format('md'); }, $days);
        $in = "'" . implode("','", $keys) . "'"; // safe: built from dates only
        $rows = signage_select(
            $link,
            "SELECT u.id, $nameCols, $photoCol AS photo, DATE_FORMAT(u.dob, '%m%d') AS md
             FROM users u
             WHERE u.dob IS NOT NULL AND u.dob > '1900-01-01'
               AND DATE_FORMAT(u.dob, '%m%d') IN ($in)
               AND TRIM(COALESCE(u.first_name, '')) <> ''$optOut$activeSql
             ORDER BY md, u.first_name
             LIMIT 12",
            '',
            []
        ) ?? [];
        $todayMd = $now->format('md');
        foreach ($rows as $r) {
            $date = null;
            foreach ($days as $d) {
                if ($d->format('md') === $r['md']) { $date = $d; break; }
            }
            if (!$date) { continue; }
            $out['birthdays'][] = [
                'name' => signage_shoutout_name($r),
                'photo' => $photo((string) $r['first_name'], (string) $r['photo']),
                'date' => $date->format('Y-m-d'),
                'isToday' => $r['md'] === $todayMd,
            ];
        }
    }

    // ---- Milestones (every 50 classes) crossed in the last 7 days
    if (!empty($bookingCols['user_id']) && !empty($bookingCols['booking_date'])) {
        $att = [];
        if (!empty($bookingCols['attended'])) { $att[] = 'b.attended = 1'; }
        if (!empty($bookingCols['status'])) { $att[] = "b.status = 'attended'"; }
        if ($att) {
            $attSql = '(' . implode(' OR ', $att) . ')';
            if (!empty($bookingCols['status'])) {
                $attSql .= " AND b.status NOT IN ('cancelled', 'no_show', 'waitlist')";
            }
            $since = $now->setTime(0, 0)->modify('-6 days')->format('Y-m-d');
            $today = $now->format('Y-m-d');
            $rows = signage_select(
                $link,
                "SELECT u.id, $nameCols, $photoCol AS photo,
                        SUM(b.booking_date <= ?) AS total,
                        SUM(b.booking_date < ?) AS before_total
                 FROM bookings b
                 JOIN users u ON u.id = b.user_id
                 WHERE $attSql AND b.booking_date <= ?
                   AND TRIM(COALESCE(u.first_name, '')) <> ''$optOut$activeSql
                 GROUP BY u.id
                 HAVING FLOOR(total / 50) > FLOOR(before_total / 50)
                 ORDER BY total DESC
                 LIMIT 12",
                'sss',
                [$today, $since, $today]
            ) ?? [];
            foreach ($rows as $r) {
                $out['milestones'][] = [
                    'name' => signage_shoutout_name($r),
                    'photo' => $photo((string) $r['first_name'], (string) $r['photo']),
                    'count' => (int) (floor(((int) $r['total']) / 50) * 50),
                ];
            }
        }
    }
    return $out;
}

/** WHERE fragment (starts with ' AND ') for who may appear on the TV. Column-guarded. */
function signage_shoutout_eligible_sql(array $userCols): string
{
    if (empty($userCols['role'])) {
        return '';
    }
    $member = ["u.role IN ('member', 'competitor')"];
    if (!empty($userCols['account_status'])) {
        $member[] = "LOWER(COALESCE(u.account_status, 'active')) = 'active'";
    }
    if (!empty($userCols['payment_status'])) {
        $member[] = "u.payment_status = 'active'";
    }
    if (!empty($userCols['freeze_start_date']) && !empty($userCols['freeze_end_date'])) {
        $member[] = "NOT (u.freeze_start_date IS NOT NULL AND u.freeze_end_date IS NOT NULL
                     AND CURDATE() BETWEEN u.freeze_start_date AND u.freeze_end_date)";
    }
    return " AND (u.role = 'coach' OR (" . implode(' AND ', $member) . '))';
}

function signage_shoutout_name(array $r): string
{
    $first = trim((string) ($r['first_name'] ?? ''));
    if (($r['role'] ?? '') !== 'coach') {
        return signage_display_name($first);
    }
    $last = trim((string) ($r['last_name'] ?? ''));
    $nick = trim((string) ($r['nickname'] ?? ''));
    if (strcasecmp($first, 'Coach') === 0 && $last === '') {
        return signage_display_name($nick !== '' ? $nick : $first);
    }
    return signage_display_name(trim($first . ' ' . $last));
}
