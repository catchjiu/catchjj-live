<?php
declare(strict_types=1);

require_once __DIR__ . '/class_type_helpers.php';
require_once __DIR__ . '/trial_time.php';
require_once __DIR__ . '/trial_db.php';
require_once __DIR__ . '/trial_siblings.php';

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

function trial_booking_has_sibling_column(mysqli $link): bool
{
    return trial_column_exists($link, 'trial_bookings', 'trial_sibling_id');
}

/**
 * Active (non-cancelled) bookings for this trial account, including sibling rows.
 *
 * @return list<array<string,mixed>>
 */
function trial_list_active_bookings(mysqli $link, int $trialMemberId): array
{
    $joinSibling = trial_booking_has_sibling_column($link) && trial_siblings_ready($link);
    $sql = 'SELECT tb.*, c.name, c.name_zh, c.start_time, c.end_time, c.day_of_week';
    if ($joinSibling) {
        $sql .= ', ts.name AS sibling_name, ts.age AS sibling_age';
    }
    $sql .= ' FROM trial_bookings tb
            JOIN classes c ON c.id = tb.class_id';
    if ($joinSibling) {
        $sql .= ' LEFT JOIN trial_siblings ts ON ts.id = tb.trial_sibling_id';
    }
    // Same scope as before siblings: every trial record sharing this email.
    $in = trial_sql_int_in(trial_member_ids_sharing_email($link, $trialMemberId));
    $sql .= " WHERE tb.trial_member_id IN ({$in['placeholders']}) AND tb.status <> 'cancelled'
            ORDER BY tb.booking_date ASC, c.start_time ASC, tb.id ASC";
    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        return [];
    }
    mysqli_stmt_bind_param($stmt, $in['types'], ...$in['ids']);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $rows = [];
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $rows[] = $row;
        }
    }
    mysqli_stmt_close($stmt);
    return $rows;
}

function trial_existing_non_cancelled(mysqli $link, int $trialMemberId): ?array
{
    $rows = trial_list_active_bookings($link, $trialMemberId);
    return $rows[0] ?? null;
}

function trial_main_has_active_booking(mysqli $link, int $trialMemberId): bool
{
    $in = trial_sql_int_in(trial_member_ids_sharing_email($link, $trialMemberId));
    $siblingCol = trial_booking_has_sibling_column($link);
    $sql = "SELECT id FROM trial_bookings
            WHERE trial_member_id IN ({$in['placeholders']}) AND status <> 'cancelled'";
    if ($siblingCol) {
        $sql .= ' AND trial_sibling_id IS NULL';
    }
    $sql .= ' LIMIT 1';
    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, $in['types'], ...$in['ids']);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return (bool) $row;
}

function trial_sibling_has_active_booking(mysqli $link, int $siblingId): bool
{
    if ($siblingId <= 0 || !trial_booking_has_sibling_column($link)) {
        return false;
    }
    $stmt = mysqli_prepare(
        $link,
        "SELECT id FROM trial_bookings WHERE trial_sibling_id = ? AND status <> 'cancelled' LIMIT 1"
    );
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'i', $siblingId);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return (bool) $row;
}

/**
 * @return list<int>
 */
function trial_party_booking_ids(mysqli $link, int $trialMemberId, int $classId, string $bookingDate): array
{
    $stmt = mysqli_prepare(
        $link,
        "SELECT id FROM trial_bookings
         WHERE trial_member_id = ? AND class_id = ? AND booking_date = ? AND status IN ('scheduled', 'attended')"
    );
    if (!$stmt) {
        return [];
    }
    mysqli_stmt_bind_param($stmt, 'iis', $trialMemberId, $classId, $bookingDate);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $ids = [];
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $ids[] = (int) $row['id'];
        }
    }
    mysqli_stmt_close($stmt);
    return $ids;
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
 * @param list<array{kind:string,id?:int}> $attendees
 * @return array{ok:bool,message:string,booking_id?:int,booking_ids?:list<int>,cancel_token?:string}
 */
function trial_book_attendees(
    mysqli $link,
    int $trialMemberId,
    int $classId,
    string $bookingDate,
    string $lang,
    array $attendees
): array {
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

    if ($attendees === []) {
        return $fail('Select who is attending.', '請選擇要上課的人。');
    }

    $resolved = [];
    $seen = [];
    foreach ($attendees as $att) {
        $kind = (string) ($att['kind'] ?? '');
        if ($kind === 'main') {
            if (isset($seen['main'])) {
                continue;
            }
            $seen['main'] = true;
            $resolved[] = [
                'kind' => 'main',
                'sibling_id' => null,
                'member_type' => (string) ($member['member_type'] ?? 'adult'),
                'label' => trial_attendee_label($member, null, $lang),
            ];
            continue;
        }
        if ($kind !== 'sibling') {
            continue;
        }
        $sid = (int) ($att['id'] ?? 0);
        if ($sid <= 0 || isset($seen['s' . $sid])) {
            continue;
        }
        $sib = trial_fetch_sibling($link, $sid, $trialMemberId);
        if (!$sib) {
            return $fail('Sibling not found.', '找不到該兄弟姐妹。');
        }
        $seen['s' . $sid] = true;
        $resolved[] = [
            'kind' => 'sibling',
            'sibling_id' => $sid,
            'member_type' => trial_sibling_member_type((int) ($sib['age'] ?? 0)),
            'label' => trial_attendee_label($member, $sib, $lang),
        ];
    }
    if ($resolved === []) {
        return $fail('Select who is attending.', '請選擇要上課的人。');
    }
    if (count($resolved) > TRIAL_SIBLING_MAX + 1) {
        return $fail('Too many attendees.', '人數過多。');
    }

    $needsSiblingCol = false;
    foreach ($resolved as $row) {
        if ($row['kind'] === 'sibling') {
            $needsSiblingCol = true;
        }
        if (!trial_class_is_bookable_for($class, (string) $row['member_type'])) {
            $who = (string) $row['label'];
            return $fail(
                $who . ' cannot book this class (kids: Wednesday, Friday and Saturday kids classes only; jiu jitsu only).',
                $who . ' 無法預約這堂課（兒童僅限週三、週五、週六的兒童柔術課）。'
            );
        }
    }
    if ($needsSiblingCol && !trial_booking_has_sibling_column($link)) {
        return $fail('Sibling booking is not available yet.', '兄弟姐妹預約尚未啟用。');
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

    $need = count($resolved);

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

        foreach ($resolved as $row) {
            if ($row['kind'] === 'main') {
                $related = trial_sql_int_in(trial_member_ids_sharing_email($link, $trialMemberId));
                $sql = "SELECT id FROM trial_bookings
                        WHERE trial_member_id IN ({$related['placeholders']}) AND status <> 'cancelled'";
                if (trial_booking_has_sibling_column($link)) {
                    $sql .= ' AND trial_sibling_id IS NULL';
                }
                $sql .= ' FOR UPDATE';
                $exist = mysqli_prepare($link, $sql);
                mysqli_stmt_bind_param($exist, $related['types'], ...$related['ids']);
                mysqli_stmt_execute($exist);
                $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($exist));
                mysqli_stmt_close($exist);
                if ($existing) {
                    mysqli_rollback($link);
                    return $fail('You already have a trial class booked.', '您已經預約過一堂體驗課。');
                }
            } else {
                $sid = (int) $row['sibling_id'];
                $exist = mysqli_prepare(
                    $link,
                    "SELECT id FROM trial_bookings
                     WHERE trial_sibling_id = ? AND status <> 'cancelled'
                     FOR UPDATE"
                );
                mysqli_stmt_bind_param($exist, 'i', $sid);
                mysqli_stmt_execute($exist);
                $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($exist));
                mysqli_stmt_close($exist);
                if ($existing) {
                    mysqli_rollback($link);
                    $who = (string) $row['label'];
                    return $fail(
                        $who . ' already has a trial class booked.',
                        $who . ' 已經預約過一堂體驗課。'
                    );
                }
            }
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
        $spotsLeft = TRIAL_MAX_PER_CLASS_DATE - $trialCount;
        if ($spotsLeft < $need) {
            mysqli_rollback($link);
            return $fail(
                'Not enough trial spots. This class has ' . max(0, $spotsLeft)
                    . ' of ' . TRIAL_MAX_PER_CLASS_DATE . ' spots left, and you selected '
                    . $need . ' attendee(s).',
                '體驗名額不足。這堂課最多 ' . TRIAL_MAX_PER_CLASS_DATE . ' 位體驗學員，目前剩 '
                    . max(0, $spotsLeft) . ' 個名額，您選擇了 ' . $need . ' 人。'
            );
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
        if ($capacity > 0 && ($occupied + $need) > $capacity) {
            mysqli_rollback($link);
            return $fail('This class is full.', '這堂課已經額滿。');
        }

        $bookingIds = [];
        $firstToken = '';
        foreach ($resolved as $row) {
            $token = bin2hex(random_bytes(32));
            if ($firstToken === '') {
                $firstToken = $token;
            }
            $saved = trial_insert_or_revive_scheduled(
                $link,
                $trialMemberId,
                $classId,
                $bookingDate,
                $token,
                '',
                $row['sibling_id']
            );
            if (!$saved['ok']) {
                mysqli_rollback($link);
                if (($saved['duplicate'] ?? false) === true) {
                    return $fail('You already have a trial class booked.', '您已經預約過一堂體驗課。');
                }
                return $fail('Could not save the booking.', '無法儲存預約。');
            }
            $bookingIds[] = (int) $saved['booking_id'];
        }

        $upd = mysqli_prepare($link, "UPDATE trial_members SET status = 'scheduled' WHERE id = ?");
        if ($upd) {
            mysqli_stmt_bind_param($upd, 'i', $trialMemberId);
            mysqli_stmt_execute($upd);
            mysqli_stmt_close($upd);
        }

        mysqli_commit($link);
        return [
            'ok' => true,
            'message' => '',
            'booking_id' => $bookingIds[0],
            'booking_ids' => $bookingIds,
            'cancel_token' => $firstToken,
        ];
    } catch (Throwable $e) {
        mysqli_rollback($link);
        error_log('trial_book_attendees: ' . $e->getMessage());
        return $fail('Could not save the booking.', '無法儲存預約。');
    }
}

/**
 * @return array{ok:bool,message:string,booking_id?:int,cancel_token?:string}
 */
function trial_book_class(mysqli $link, int $trialMemberId, int $classId, string $bookingDate, string $lang = 'en'): array
{
    return trial_book_attendees($link, $trialMemberId, $classId, $bookingDate, $lang, [['kind' => 'main']]);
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

    $left = trial_list_active_bookings($link, $ownerId);
    if ($left === []) {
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
    $bookingId = (int) $row['id'];
    $ownerId = (int) $row['trial_member_id'];
    $result = trial_cancel_booking($link, $bookingId, $ownerId, $lang);
    if (empty($result['ok'])) {
        return $result;
    }
    // The email covers everyone booked together (parent + siblings, same class and date),
    // so its cancel link cancels that whole party. Per-attendee cancel is on the dashboard.
    $full = trial_booking_by_cancel_token($link, $token);
    if (is_array($full)) {
        foreach (trial_party_booking_ids($link, $ownerId, (int) $full['class_id'], (string) $full['booking_date']) as $otherId) {
            if ($otherId !== $bookingId) {
                trial_cancel_booking($link, $otherId, $ownerId, $lang);
            }
        }
    }
    return $result;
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
    string $notes = '',
    ?int $trialSiblingId = null
): array {
    $hasSiblingCol = trial_booking_has_sibling_column($link);
    $siblingId = ($trialSiblingId !== null && $trialSiblingId > 0) ? $trialSiblingId : null;
    if ($hasSiblingCol && $siblingId !== null) {
        $find = mysqli_prepare(
            $link,
            'SELECT id, status FROM trial_bookings
             WHERE trial_member_id = ? AND class_id = ? AND booking_date = ? AND trial_sibling_id = ?
             FOR UPDATE'
        );
        if (!$find) {
            return ['ok' => false];
        }
        mysqli_stmt_bind_param($find, 'iisi', $trialMemberId, $classId, $bookingDate, $siblingId);
    } elseif ($hasSiblingCol) {
        $find = mysqli_prepare(
            $link,
            'SELECT id, status FROM trial_bookings
             WHERE trial_member_id = ? AND class_id = ? AND booking_date = ? AND trial_sibling_id IS NULL
             FOR UPDATE'
        );
        if (!$find) {
            return ['ok' => false];
        }
        mysqli_stmt_bind_param($find, 'iis', $trialMemberId, $classId, $bookingDate);
    } else {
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
    }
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
        if ($hasSiblingCol) {
            if ($siblingId !== null) {
                $sets .= ', trial_sibling_id = ?';
                $types .= 'i';
                $params[] = $siblingId;
            } else {
                $sets .= ', trial_sibling_id = NULL';
            }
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
    if ($hasSiblingCol && $siblingId !== null) {
        if ($hasToken) {
            $ins = mysqli_prepare(
                $link,
                "INSERT INTO trial_bookings (trial_member_id, class_id, booking_date, status, cancel_token, notes, trial_sibling_id)
                 VALUES (?, ?, ?, 'scheduled', ?, ?, ?)"
            );
            if (!$ins) {
                return ['ok' => false];
            }
            mysqli_stmt_bind_param($ins, 'iisssi', $trialMemberId, $classId, $bookingDate, $token, $notes, $siblingId);
        } else {
            $ins = mysqli_prepare(
                $link,
                "INSERT INTO trial_bookings (trial_member_id, class_id, booking_date, status, notes, trial_sibling_id)
                 VALUES (?, ?, ?, 'scheduled', ?, ?)"
            );
            if (!$ins) {
                return ['ok' => false];
            }
            mysqli_stmt_bind_param($ins, 'iissi', $trialMemberId, $classId, $bookingDate, $notes, $siblingId);
        }
    } elseif ($hasSiblingCol) {
        if ($hasToken) {
            $ins = mysqli_prepare(
                $link,
                "INSERT INTO trial_bookings (trial_member_id, class_id, booking_date, status, cancel_token, notes, trial_sibling_id)
                 VALUES (?, ?, ?, 'scheduled', ?, ?, NULL)"
            );
            if (!$ins) {
                return ['ok' => false];
            }
            mysqli_stmt_bind_param($ins, 'iisss', $trialMemberId, $classId, $bookingDate, $token, $notes);
        } else {
            $ins = mysqli_prepare(
                $link,
                "INSERT INTO trial_bookings (trial_member_id, class_id, booking_date, status, notes, trial_sibling_id)
                 VALUES (?, ?, ?, 'scheduled', ?, NULL)"
            );
            if (!$ins) {
                return ['ok' => false];
            }
            mysqli_stmt_bind_param($ins, 'iiss', $trialMemberId, $classId, $bookingDate, $notes);
        }
    } elseif ($hasToken) {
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

function trial_claim_party_column(mysqli $link, array $booking, string $column): bool
{
    $id = (int) ($booking['id'] ?? 0);
    if ($id <= 0 || !trial_claim_booking_column($link, $id, $column)) {
        return false;
    }
    $memberId = (int) ($booking['trial_member_id'] ?? 0);
    $classId = (int) ($booking['class_id'] ?? 0);
    $date = (string) ($booking['booking_date'] ?? '');
    if ($memberId <= 0 || $classId <= 0 || $date === '') {
        return true;
    }
    foreach (trial_party_booking_ids($link, $memberId, $classId, $date) as $otherId) {
        if ($otherId !== $id) {
            trial_claim_booking_column($link, $otherId, $column);
        }
    }
    return true;
}

function trial_unclaim_party_column(mysqli $link, array $booking, string $column): void
{
    $memberId = (int) ($booking['trial_member_id'] ?? 0);
    $classId = (int) ($booking['class_id'] ?? 0);
    $date = (string) ($booking['booking_date'] ?? '');
    if ($memberId <= 0 || $classId <= 0 || $date === '') {
        $id = (int) ($booking['id'] ?? 0);
        if ($id > 0) {
            trial_unclaim_booking_column($link, $id, $column);
        }
        return;
    }
    foreach (trial_party_booking_ids($link, $memberId, $classId, $date) as $id) {
        trial_unclaim_booking_column($link, $id, $column);
    }
}

/**
 * @return list<array{kind:string,id:int,name:string,age:?int,member_type:string,label:string}>
 */
function trial_remaining_attendees(mysqli $link, array $member, string $lang = 'en'): array
{
    $out = [];
    foreach (trial_account_attendees($link, $member, $lang) as $att) {
        if ($att['kind'] === 'main') {
            if (!trial_main_has_active_booking($link, (int) $member['id'])) {
                $out[] = $att;
            }
        } elseif (!trial_sibling_has_active_booking($link, (int) $att['id'])) {
            $out[] = $att;
        }
    }
    return $out;
}

/**
 * @return list<array{kind:string,id?:int}>
 */
function trial_parse_book_attendees_from_post(mysqli $link, array $member, array $post, string $lang): array
{
    $account = trial_account_attendees($link, $member, $lang);
    $hasSiblings = count($account) > 1;
    if (!$hasSiblings) {
        return [['kind' => 'main']];
    }

    $chosen = [];
    $attendMain = !empty($post['attend_main']);
    if ($attendMain) {
        $chosen[] = ['kind' => 'main'];
    }
    $ids = $post['sibling_ids'] ?? [];
    if (!is_array($ids)) {
        $ids = [$ids];
    }
    foreach ($ids as $raw) {
        $sid = (int) $raw;
        if ($sid > 0) {
            $chosen[] = ['kind' => 'sibling', 'id' => $sid];
        }
    }
    return $chosen;
}

/**
 * @param list<array{member_type:string}> $attendees
 * @return list<array<string,mixed>>
 */
function trial_list_bookable_slots_for_attendees(mysqli $link, array $attendees): array
{
    $types = [];
    foreach ($attendees as $att) {
        $t = strtolower((string) ($att['member_type'] ?? 'adult'));
        if ($t === '') {
            $t = 'adult';
        }
        $types[$t] = $t;
    }
    if ($types === []) {
        return [];
    }
    $merged = [];
    foreach ($types as $type) {
        foreach (trial_list_bookable_slots($link, $type) as $slot) {
            $key = (int) $slot['class_id'] . '|' . (string) $slot['booking_date'];
            if (!isset($merged[$key])) {
                $slot['ok_types'] = [];
                $merged[$key] = $slot;
            }
            $merged[$key]['ok_types'][] = $type;
        }
    }
    return array_values($merged);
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

/**
 * True if staff chose "Don't send follow-up" on any row of this party
 * (same trial_member_id + class_id + booking_date, siblings included, any status).
 */
function trial_party_followup_skipped(mysqli $link, array $booking): bool
{
    if (!trial_column_exists($link, 'trial_bookings', 'skip_followup')) {
        return false;
    }
    $memberId = (int) ($booking['trial_member_id'] ?? 0);
    $classId = (int) ($booking['class_id'] ?? 0);
    $date = (string) ($booking['booking_date'] ?? '');
    if ($memberId <= 0 || $classId <= 0 || $date === '') {
        return !empty($booking['skip_followup']);
    }
    $stmt = mysqli_prepare(
        $link,
        'SELECT COUNT(*) AS c FROM trial_bookings
         WHERE trial_member_id = ? AND class_id = ? AND booking_date = ? AND skip_followup = 1'
    );
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'iis', $memberId, $classId, $date);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return ((int) ($row['c'] ?? 0)) > 0;
}

/**
 * Set or clear skip_followup for the whole party of a trial booking.
 *
 * @return array{ok:bool,booking_id:int,skip_followup:int,followup_sent:bool,party_ids:list<int>,error?:string}
 */
function trial_set_party_followup_skip(mysqli $link, int $bookingId, bool $skip): array
{
    $fail = static fn(string $e): array => ['ok' => false, 'booking_id' => $bookingId, 'skip_followup' => 0, 'followup_sent' => false, 'party_ids' => [], 'error' => $e];
    if (!trial_column_exists($link, 'trial_bookings', 'skip_followup')) {
        return $fail('not_migrated');
    }
    $stmt = mysqli_prepare($link, 'SELECT id, trial_member_id, class_id, booking_date FROM trial_bookings WHERE id = ? LIMIT 1');
    if (!$stmt) {
        return $fail('db');
    }
    mysqli_stmt_bind_param($stmt, 'i', $bookingId);
    mysqli_stmt_execute($stmt);
    $b = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$b) {
        return $fail('not_found');
    }
    $memberId = (int) $b['trial_member_id'];
    $classId = (int) $b['class_id'];
    $date = (string) $b['booking_date'];

    $sentStmt = mysqli_prepare(
        $link,
        'SELECT COUNT(*) AS c FROM trial_bookings
         WHERE trial_member_id = ? AND class_id = ? AND booking_date = ? AND followup_sent_at IS NOT NULL'
    );
    mysqli_stmt_bind_param($sentStmt, 'iis', $memberId, $classId, $date);
    mysqli_stmt_execute($sentStmt);
    $sentRow = mysqli_fetch_assoc(mysqli_stmt_get_result($sentStmt));
    mysqli_stmt_close($sentStmt);
    $alreadySent = ((int) ($sentRow['c'] ?? 0)) > 0;

    if ($skip) {
        $at = trial_now()->format('Y-m-d H:i:s');
        $sql = 'UPDATE trial_bookings SET skip_followup = 1, followup_skipped_at = ?
                WHERE trial_member_id = ? AND class_id = ? AND booking_date = ?';
        $up = mysqli_prepare($link, $sql);
        mysqli_stmt_bind_param($up, 'siis', $at, $memberId, $classId, $date);
    } else {
        if ($alreadySent) {
            return $fail('already_sent');
        }
        $sql = 'UPDATE trial_bookings SET skip_followup = 0, followup_skipped_at = NULL
                WHERE trial_member_id = ? AND class_id = ? AND booking_date = ?';
        $up = mysqli_prepare($link, $sql);
        mysqli_stmt_bind_param($up, 'iis', $memberId, $classId, $date);
    }
    if (!$up || !mysqli_stmt_execute($up)) {
        return $fail('db');
    }
    mysqli_stmt_close($up);

    $ids = [];
    $idStmt = mysqli_prepare($link, 'SELECT id FROM trial_bookings WHERE trial_member_id = ? AND class_id = ? AND booking_date = ?');
    mysqli_stmt_bind_param($idStmt, 'iis', $memberId, $classId, $date);
    mysqli_stmt_execute($idStmt);
    $res = mysqli_stmt_get_result($idStmt);
    while ($r = mysqli_fetch_assoc($res)) {
        $ids[] = (int) $r['id'];
    }
    mysqli_stmt_close($idStmt);

    return ['ok' => true, 'booking_id' => $bookingId, 'skip_followup' => $skip ? 1 : 0, 'followup_sent' => $alreadySent, 'party_ids' => $ids];
}
