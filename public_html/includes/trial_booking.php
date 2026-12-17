<?php
declare(strict_types=1);

require_once __DIR__ . '/class_type_helpers.php';
require_once __DIR__ . '/trial_time.php';
require_once __DIR__ . '/trial_db.php';

const TRIAL_MAX_PER_CLASS_DATE = 2;
const TRIAL_CANCEL_HOURS = 2;
const TRIAL_BOOKING_WINDOW_DAYS = 14;

/** Girls Program trials use adult jiu jitsu classes unless a class lists girls. */
function trial_girls_fallback_to_adult(): bool
{
    return true;
}

function trial_class_is_invite_only(array $row): bool
{
    $blob = strtolower((string) ($row['name'] ?? '') . ' ' . (string) ($row['name_zh'] ?? ''));
    return (bool) preg_match('/invite[-\s]?only|邀請限定|僅限邀請/u', $blob);
}

function trial_class_is_jiu_jitsu(array $row): bool
{
    if (homepage_schedule_is_judo_class($row)) {
        return false;
    }
    return true;
}

function trial_class_is_bookable_for(array $row, string $memberType): bool
{
    if (isset($row['is_active']) && (int) $row['is_active'] === 0) {
        return false;
    }
    if (!empty($row['is_comp'])) {
        return false;
    }
    if (!trial_class_is_jiu_jitsu($row) || trial_class_is_invite_only($row)) {
        return false;
    }

    $isKids = homepage_schedule_is_kids_class($row);
    $isMixed = homepage_schedule_is_mixed_ages_class($row);
    $day = homepage_schedule_normalize_day((string) ($row['day_of_week'] ?? ''));
    $members = homepage_schedule_row_member_types($row);
    $type = strtolower($memberType);

    if ($type === 'child') {
        if (!$isKids && !$isMixed) {
            return false;
        }
        return homepage_is_kids_trial_day($day);
    }

    if ($type === 'girls') {
        if ($isKids && !$isMixed) {
            return false;
        }
        if ($members !== [] && in_array('girls', $members, true)) {
            return true;
        }
        $blob = strtolower((string) ($row['name'] ?? '') . ' ' . (string) ($row['name_zh'] ?? ''));
        if ((bool) preg_match('/girls?|女子/u', $blob)) {
            return true;
        }
        if (!trial_girls_fallback_to_adult()) {
            return false;
        }
        // Girls are adult women: same adult jiu jitsu classes.
        $type = 'adult';
    }

    // adult
    if ($isKids && !$isMixed) {
        return false;
    }
    if ($members !== []) {
        return in_array('adult', $members, true) || in_array('both', $members, true);
    }
    return true;
}

function trial_booking_date_in_window(string $bookingDate): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $bookingDate)) {
        return false;
    }
    $today = trial_now()->setTime(0, 0);
    $end = $today->modify('+' . (TRIAL_BOOKING_WINDOW_DAYS - 1) . ' days');
    return $bookingDate >= $today->format('Y-m-d') && $bookingDate <= $end->format('Y-m-d');
}

function trial_slot_is_future(string $bookingDate, string $startTime): bool
{
    return trial_class_start($bookingDate, $startTime) > trial_now();
}

function trial_can_cancel_slot(string $bookingDate, string $startTime): bool
{
    $cutoff = trial_class_start($bookingDate, $startTime)->modify('-' . TRIAL_CANCEL_HOURS . ' hours');
    return trial_now() < $cutoff;
}

function trial_existing_non_cancelled(mysqli $link, int $trialMemberId): ?array
{
    $in = trial_sql_int_in(trial_member_ids_sharing_email($link, $trialMemberId));
    $sql = "SELECT tb.*, c.name, c.name_zh, c.start_time, c.end_time, c.day_of_week
            FROM trial_bookings tb
            JOIN classes c ON c.id = tb.class_id
            WHERE tb.trial_member_id IN ({$in['placeholders']}) AND tb.status <> 'cancelled'
            ORDER BY tb.booking_date ASC, c.start_time ASC
            LIMIT 1";
    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        return null;
    }
    mysqli_stmt_bind_param($stmt, $in['types'], ...$in['ids']);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row ?: null;
}

function trial_load_class(mysqli $link, int $classId): ?array
{
    $sql = 'SELECT id, name, name_zh, day_of_week, start_time, end_time, capacity,
                   member_types, program, class_type, is_comp, is_active
            FROM classes WHERE id = ? LIMIT 1';
    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        return null;
    }
    mysqli_stmt_bind_param($stmt, 'i', $classId);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row ?: null;
}

/**
 * @return array{ok:bool,message:string,booking_id?:int,cancel_token?:string}
 */
function trial_book_class(mysqli $link, int $trialMemberId, int $classId, string $bookingDate, string $lang = 'en'): array
{
    $fail = static function (string $en, string $zh) use ($lang): array {
        return ['ok' => false, 'message' => $lang === 'zh' ? $zh : $en];
    };

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $bookingDate)) {
        return $fail('Invalid date.', '日期無效。');
    }

    $class = trial_load_class($link, $classId);
    if (!$class) {
        return $fail('Class not found.', '找不到課程。');
    }

    $member = trial_fetch_member($link, $trialMemberId);
    if (!$member) {
        return $fail('Trial account not found.', '找不到體驗帳戶。');
    }
    $memberType = (string) ($member['member_type'] ?? 'adult');

    if (!trial_class_is_bookable_for($class, $memberType)) {
        return $fail('That class is not available for a free trial.', '該課程無法預約免費體驗。');
    }
    if (!trial_slot_is_future($bookingDate, (string) $class['start_time'])) {
        return $fail('Please choose a class in the future.', '請選擇未來的課程。');
    }
    if (!trial_booking_date_in_window($bookingDate)) {
        return $fail('Please choose a class in the next two weeks.', '請選擇未來兩週內的課程。');
    }

    $expectedDay = homepage_schedule_normalize_day((string) $class['day_of_week']);
    $actualDay = (new DateTimeImmutable($bookingDate, trial_taipei_tz()))->format('l');
    if ($expectedDay !== '' && $actualDay !== $expectedDay) {
        return $fail('That class does not run on the selected date.', '該日期沒有這堂課。');
    }

    mysqli_begin_transaction($link);
    try {
        $memberLock = mysqli_prepare($link, 'SELECT id FROM trial_members WHERE id = ? FOR UPDATE');
        mysqli_stmt_bind_param($memberLock, 'i', $trialMemberId);
        mysqli_stmt_execute($memberLock);
        $lockedMember = mysqli_fetch_assoc(mysqli_stmt_get_result($memberLock));
        mysqli_stmt_close($memberLock);
        if (!$lockedMember) {
            throw new RuntimeException('member');
        }

        $lock = mysqli_prepare($link, 'SELECT id, capacity FROM classes WHERE id = ? FOR UPDATE');
        mysqli_stmt_bind_param($lock, 'i', $classId);
        mysqli_stmt_execute($lock);
        $locked = mysqli_fetch_assoc(mysqli_stmt_get_result($lock));
        mysqli_stmt_close($lock);
        if (!$locked) {
            throw new RuntimeException('class');
        }

        $related = trial_sql_int_in(trial_member_ids_sharing_email($link, $trialMemberId));
        $exist = mysqli_prepare(
            $link,
            "SELECT id FROM trial_bookings
             WHERE trial_member_id IN ({$related['placeholders']}) AND status <> 'cancelled'
             FOR UPDATE"
        );
        mysqli_stmt_bind_param($exist, $related['types'], ...$related['ids']);
        mysqli_stmt_execute($exist);
        $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($exist));
        mysqli_stmt_close($exist);
        if ($existing) {
            mysqli_rollback($link);
            return $fail('You already have a trial class booked.', '您已經預約過一堂體驗課。');
        }

        $trialCountStmt = mysqli_prepare(
            $link,
            "SELECT id FROM trial_bookings
             WHERE class_id = ? AND booking_date = ? AND status = 'scheduled'
             FOR UPDATE"
        );
        mysqli_stmt_bind_param($trialCountStmt, 'is', $classId, $bookingDate);
        mysqli_stmt_execute($trialCountStmt);
        $trialRes = mysqli_stmt_get_result($trialCountStmt);
        $trialCount = $trialRes ? mysqli_num_rows($trialRes) : 0;
        mysqli_stmt_close($trialCountStmt);
        if ($trialCount >= TRIAL_MAX_PER_CLASS_DATE) {
            mysqli_rollback($link);
            return $fail('This class already has two trial students.', '這堂課的體驗名額已滿（最多 2 位）。');
        }

        $memberCountStmt = mysqli_prepare(
            $link,
            'SELECT COUNT(*) AS c FROM bookings WHERE class_id = ? AND booking_date = ?'
        );
        mysqli_stmt_bind_param($memberCountStmt, 'is', $classId, $bookingDate);
        mysqli_stmt_execute($memberCountStmt);
        $memberRow = mysqli_fetch_assoc(mysqli_stmt_get_result($memberCountStmt));
        mysqli_stmt_close($memberCountStmt);
        $capacity = (int) ($locked['capacity'] ?? 0);
        $occupied = (int) ($memberRow['c'] ?? 0) + $trialCount;
        if ($capacity > 0 && $occupied >= $capacity) {
            mysqli_rollback($link);
            return $fail('This class is full.', '這堂課已經額滿。');
        }

        $token = bin2hex(random_bytes(32));
        $saved = trial_insert_or_revive_scheduled($link, $trialMemberId, $classId, $bookingDate, $token);
        if (!$saved['ok']) {
            mysqli_rollback($link);
            if (($saved['duplicate'] ?? false) === true) {
                return $fail('You already have a trial class booked.', '您已經預約過一堂體驗課。');
            }
            return $fail('Could not save the booking.', '無法儲存預約。');
        }
        $bookingId = (int) $saved['booking_id'];

        $upd = mysqli_prepare($link, "UPDATE trial_members SET status = 'scheduled' WHERE id = ?");
        if ($upd) {
            mysqli_stmt_bind_param($upd, 'i', $trialMemberId);
            mysqli_stmt_execute($upd);
            mysqli_stmt_close($upd);
        }

        mysqli_commit($link);
        return ['ok' => true, 'message' => '', 'booking_id' => $bookingId, 'cancel_token' => $token];
    } catch (Throwable $e) {
        mysqli_rollback($link);
        error_log('trial_book_class: ' . $e->getMessage());
        return $fail('Could not save the booking.', '無法儲存預約。');
    }
}

/**
 * @return array{ok:bool,message:string}
 */
function trial_cancel_booking(mysqli $link, int $bookingId, int $trialMemberId, string $lang = 'en'): array
{
    $fail = static function (string $en, string $zh) use ($lang): array {
        return ['ok' => false, 'message' => $lang === 'zh' ? $zh : $en];
    };

    $related = trial_sql_int_in(trial_member_ids_sharing_email($link, $trialMemberId));
    $sql = "SELECT tb.*, c.start_time
            FROM trial_bookings tb
            JOIN classes c ON c.id = tb.class_id
            WHERE tb.id = ? AND tb.trial_member_id IN ({$related['placeholders']}) LIMIT 1";
    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, 'i' . $related['types'], $bookingId, ...$related['ids']);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$row) {
        return $fail('Booking not found.', '找不到預約。');
    }
    if (($row['status'] ?? '') === 'cancelled') {
        return $fail('This booking is already cancelled.', '此預約已取消。');
    }
    if (!trial_can_cancel_slot((string) $row['booking_date'], (string) $row['start_time'])) {
        return $fail(
            'Cancellations close 2 hours before class. Please message us on LINE @catchjiujitsu instead.',
            '開課前 2 小時無法線上取消。請改用 LINE @catchjiujitsu 聯絡我們。'
        );
    }

    $now = trial_now()->format('Y-m-d H:i:s');
    $ownerId = (int) $row['trial_member_id'];
    if (trial_column_exists($link, 'trial_bookings', 'cancelled_at')) {
        $upd = mysqli_prepare(
            $link,
            "UPDATE trial_bookings SET status = 'cancelled', cancelled_at = ? WHERE id = ? AND trial_member_id = ?"
        );
        mysqli_stmt_bind_param($upd, 'sii', $now, $bookingId, $ownerId);
    } else {
        $upd = mysqli_prepare(
            $link,
            "UPDATE trial_bookings SET status = 'cancelled' WHERE id = ? AND trial_member_id = ?"
        );
        mysqli_stmt_bind_param($upd, 'ii', $bookingId, $ownerId);
    }
    mysqli_stmt_execute($upd);
    mysqli_stmt_close($upd);

    $left = trial_existing_non_cancelled($link, $trialMemberId);
    if (!$left) {
        $st = mysqli_prepare($link, "UPDATE trial_members SET status = 'pending' WHERE id = ? AND status = 'scheduled'");
        if ($st) {
            mysqli_stmt_bind_param($st, 'i', $ownerId);
            mysqli_stmt_execute($st);
            mysqli_stmt_close($st);
        }
    }

    return ['ok' => true, 'message' => $lang === 'zh' ? '預約已取消。' : 'Booking cancelled.'];
}

function trial_booking_by_cancel_token(mysqli $link, string $token): ?array
{
    if ($token === '' || !trial_column_exists($link, 'trial_bookings', 'cancel_token')) {
        return null;
    }
    $stmt = mysqli_prepare(
        $link,
        "SELECT tb.*, c.name, c.name_zh, c.start_time, c.end_time, c.day_of_week
         FROM trial_bookings tb
         JOIN classes c ON c.id = tb.class_id
         WHERE tb.cancel_token = ? LIMIT 1"
    );
    if (!$stmt) {
        return null;
    }
    mysqli_stmt_bind_param($stmt, 's', $token);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row ?: null;
}

function trial_cancel_by_token(mysqli $link, string $token, string $lang = 'en'): array
{
    if ($token === '' || !trial_column_exists($link, 'trial_bookings', 'cancel_token')) {
        return ['ok' => false, 'message' => $lang === 'zh' ? '連結無效。' : 'Invalid link.'];
    }
    $stmt = mysqli_prepare($link, 'SELECT id, trial_member_id FROM trial_bookings WHERE cancel_token = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 's', $token);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$row) {
        return ['ok' => false, 'message' => $lang === 'zh' ? '連結無效。' : 'Invalid link.'];
    }
    return trial_cancel_booking($link, (int) $row['id'], (int) $row['trial_member_id'], $lang);
}

/**
 * Bookable classes for this week and next week (Taipei).
 *
 * @return list<array<string,mixed>>
 */
function trial_insert_or_revive_scheduled(
    mysqli $link,
    int $trialMemberId,
    int $classId,
    string $bookingDate,
    string $token,
    string $notes = ''
): array {
    $find = mysqli_prepare(
        $link,
        'SELECT id, status FROM trial_bookings
         WHERE trial_member_id = ? AND class_id = ? AND booking_date = ?
         FOR UPDATE'
    );
    if (!$find) {
        return ['ok' => false];
    }
    mysqli_stmt_bind_param($find, 'iis', $trialMemberId, $classId, $bookingDate);
    mysqli_stmt_execute($find);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($find));
    mysqli_stmt_close($find);

    if ($row && ($row['status'] ?? '') !== 'cancelled') {
        return ['ok' => false, 'duplicate' => true];
    }

    if ($row) {
        $id = (int) $row['id'];
        $sets = "status = 'scheduled'";
        $types = '';
        $params = [];
        if (trial_column_exists($link, 'trial_bookings', 'cancel_token')) {
            $sets .= ', cancel_token = ?';
            $types .= 's';
            $params[] = $token;
        }
        foreach (['confirmation_sent_at', 'reminder_sent_at', 'followup_sent_at', 'cancelled_at'] as $col) {
            if (trial_column_exists($link, 'trial_bookings', $col)) {
                $sets .= ", {$col} = NULL";
            }
        }
        if ($notes !== '' && trial_column_exists($link, 'trial_bookings', 'notes')) {
            $sets .= ', notes = ?';
            $types .= 's';
            $params[] = $notes;
        }
        $types .= 'i';
        $params[] = $id;
        $upd = mysqli_prepare($link, "UPDATE trial_bookings SET {$sets} WHERE id = ?");
        if (!$upd) {
            return ['ok' => false];
        }
        mysqli_stmt_bind_param($upd, $types, ...$params);
        $ok = mysqli_stmt_execute($upd);
        mysqli_stmt_close($upd);
        return $ok ? ['ok' => true, 'booking_id' => $id] : ['ok' => false];
    }

    $hasToken = trial_column_exists($link, 'trial_bookings', 'cancel_token');
    if ($hasToken) {
        $ins = mysqli_prepare(
            $link,
            "INSERT INTO trial_bookings (trial_member_id, class_id, booking_date, status, cancel_token, notes)
             VALUES (?, ?, ?, 'scheduled', ?, ?)"
        );
        if (!$ins) {
            return ['ok' => false];
        }
        mysqli_stmt_bind_param($ins, 'iisss', $trialMemberId, $classId, $bookingDate, $token, $notes);
    } else {
        $ins = mysqli_prepare(
            $link,
            "INSERT INTO trial_bookings (trial_member_id, class_id, booking_date, status, notes)
             VALUES (?, ?, ?, 'scheduled', ?)"
        );
        if (!$ins) {
            return ['ok' => false];
        }
        mysqli_stmt_bind_param($ins, 'iiss', $trialMemberId, $classId, $bookingDate, $notes);
    }
    if (!mysqli_stmt_execute($ins)) {
        $err = mysqli_error($link);
        mysqli_stmt_close($ins);
        return ['ok' => false, 'duplicate' => stripos($err, 'duplicate') !== false];
    }
    $id = (int) mysqli_insert_id($link);
    mysqli_stmt_close($ins);
    return ['ok' => true, 'booking_id' => $id];
}

function trial_request_override_flag($value): bool
{
    if (is_bool($value)) {
        return $value;
    }
    $v = strtolower(trim((string) $value));
    return in_array($v, ['1', 'true', 'yes', 'on'], true);
}

function trial_admin_trial_cap_block(mysqli $link, int $classId, string $bookingDate, bool $override): ?array
{
    $cap = trial_slot_occupancy($link, $classId, $bookingDate);
    if ($cap['trials'] < TRIAL_MAX_PER_CLASS_DATE || $override) {
        return null;
    }
    return [
        'message' => 'This class already has 2 scheduled trials. Confirm to add another.',
        'can_override' => true,
        'trial_count' => $cap['trials'],
    ];
}

function trial_claim_booking_column(mysqli $link, int $bookingId, string $column): bool
{
    $allowed = ['confirmation_sent_at', 'reminder_sent_at', 'followup_sent_at'];
    if (!in_array($column, $allowed, true) || !trial_column_exists($link, 'trial_bookings', $column)) {
        return false;
    }
    $sentAt = trial_now()->format('Y-m-d H:i:s');
    $sql = "UPDATE trial_bookings SET {$column} = ? WHERE id = ? AND {$column} IS NULL";
    $st = mysqli_prepare($link, $sql);
    if (!$st) {
        return false;
    }
    mysqli_stmt_bind_param($st, 'si', $sentAt, $bookingId);
    mysqli_stmt_execute($st);
    $ok = mysqli_stmt_affected_rows($st) === 1;
    mysqli_stmt_close($st);
    return $ok;
}

function trial_unclaim_booking_column(mysqli $link, int $bookingId, string $column): void
{
    $allowed = ['confirmation_sent_at', 'reminder_sent_at', 'followup_sent_at'];
    if (!in_array($column, $allowed, true) || !trial_column_exists($link, 'trial_bookings', $column)) {
        return;
    }
    $sql = "UPDATE trial_bookings SET {$column} = NULL WHERE id = ?";
    $st = mysqli_prepare($link, $sql);
    if (!$st) {
        return;
    }
    mysqli_stmt_bind_param($st, 'i', $bookingId);
    mysqli_stmt_execute($st);
    mysqli_stmt_close($st);
}

function trial_list_bookable_slots(mysqli $link, string $memberType): array
{
    $today = trial_now()->setTime(0, 0);
    $end = $today->modify('+' . (TRIAL_BOOKING_WINDOW_DAYS - 1) . ' days');
    $sql = 'SELECT id, name, name_zh, day_of_week, start_time, end_time, capacity,
                   member_types, program, class_type, is_comp, is_active
            FROM classes
            WHERE is_active = 1
            ORDER BY FIELD(day_of_week, \'Monday\',\'Tuesday\',\'Wednesday\',\'Thursday\',\'Friday\',\'Saturday\',\'Sunday\'), start_time';
    $res = mysqli_query($link, $sql);
    $classes = [];
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $classes[] = $row;
        }
        mysqli_free_result($res);
    }

    $slots = [];
    for ($d = clone $today; $d <= $end; $d = $d->modify('+1 day')) {
        $dateYmd = $d->format('Y-m-d');
        $dayName = $d->format('l');
        foreach ($classes as $class) {
            if (homepage_schedule_normalize_day((string) $class['day_of_week']) !== $dayName) {
                continue;
            }
            if (!trial_class_is_bookable_for($class, $memberType)) {
                continue;
            }
            if (!trial_slot_is_future($dateYmd, (string) $class['start_time'])) {
                continue;
            }
            $classId = (int) $class['id'];
            $cap = trial_slot_occupancy($link, $classId, $dateYmd);
            $slots[] = [
                'class' => $class,
                'class_id' => $classId,
                'booking_date' => $dateYmd,
                'day_name' => $dayName,
                'member_bookings' => $cap['members'],
                'trial_bookings' => $cap['trials'],
                'capacity' => (int) ($class['capacity'] ?? 0),
                'trial_spots_left' => max(0, TRIAL_MAX_PER_CLASS_DATE - $cap['trials']),
                'is_full' => ($cap['capacity'] > 0 && ($cap['members'] + $cap['trials']) >= $cap['capacity'])
                    || $cap['trials'] >= TRIAL_MAX_PER_CLASS_DATE,
            ];
        }
    }
    return $slots;
}

/**
 * @return array{members:int,trials:int,capacity:int}
 */
function trial_slot_occupancy(mysqli $link, int $classId, string $bookingDate): array
{
    static $cache = [];
    $key = $classId . '|' . $bookingDate;
    if (isset($cache[$key])) {
        return $cache[$key];
    }
    $members = 0;
    $trials = 0;
    $capacity = 0;
    $st = mysqli_prepare($link, 'SELECT capacity FROM classes WHERE id = ?');
    mysqli_stmt_bind_param($st, 'i', $classId);
    mysqli_stmt_execute($st);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    mysqli_stmt_close($st);
    $capacity = (int) ($row['capacity'] ?? 0);

    $st = mysqli_prepare($link, 'SELECT COUNT(*) AS c FROM bookings WHERE class_id = ? AND booking_date = ?');
    mysqli_stmt_bind_param($st, 'is', $classId, $bookingDate);
    mysqli_stmt_execute($st);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    mysqli_stmt_close($st);
    $members = (int) ($row['c'] ?? 0);

    $st = mysqli_prepare(
        $link,
        "SELECT COUNT(*) AS c FROM trial_bookings WHERE class_id = ? AND booking_date = ? AND status = 'scheduled'"
    );
    mysqli_stmt_bind_param($st, 'is', $classId, $bookingDate);
    mysqli_stmt_execute($st);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    mysqli_stmt_close($st);
    $trials = (int) ($row['c'] ?? 0);

    $cache[$key] = ['members' => $members, 'trials' => $trials, 'capacity' => $capacity];
    return $cache[$key];
}
