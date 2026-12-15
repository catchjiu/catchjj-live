<?php
/**
 * Catch 1-to-1 pack booking helpers.
 */

declare(strict_types=1);

date_default_timezone_set('Asia/Taipei');

if (!function_exists('oto_packs')) {
    function oto_packs(): array
    {
        return [
            1 => [
                'size' => 1,
                'price' => 2000,
                'months' => 1,
                'label_en' => '1 Class',
                'label_zh' => '1 堂課',
                'validity_en' => 'Use within 1 month',
                'validity_zh' => '1 個月內使用',
            ],
            5 => [
                'size' => 5,
                'price' => 9500,
                'months' => 3,
                'label_en' => '5 Classes',
                'label_zh' => '5 堂課',
                'validity_en' => 'Use within 3 months',
                'validity_zh' => '3 個月內使用',
            ],
            10 => [
                'size' => 10,
                'price' => 18000,
                'months' => 6,
                'label_en' => '10 Classes',
                'label_zh' => '10 堂課',
                'validity_en' => 'Use within 6 months',
                'validity_zh' => '6 個月內使用',
            ],
        ];
    }
}

if (!function_exists('oto_group_packs')) {
    function oto_group_packs(): array
    {
        return [
            [
                'weeks' => 1,
                'price' => 1500,
                'label_en' => '1 Week',
                'label_zh' => '1 週',
            ],
            [
                'weeks' => 2,
                'price' => 2000,
                'label_en' => '2 Weeks',
                'label_zh' => '2 週',
            ],
            [
                'weeks' => 4,
                'price' => 3500,
                'label_en' => '4 Weeks',
                'label_zh' => '4 週',
            ],
        ];
    }
}

if (!function_exists('oto_slot_hours')) {
    /** Hourly start times Mon–Fri: 09:00–17:00 (class ends by 18:00). */
    function oto_slot_hours(): array
    {
        return ['09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00'];
    }
}

if (!function_exists('oto_normalize_time')) {
    function oto_normalize_time(string $time): string
    {
        $time = substr(trim($time), 0, 5);
        if (preg_match('/^\d{2}:\d{2}$/', $time)) {
            return $time;
        }
        $ts = strtotime($time);
        return $ts ? date('H:i', $ts) : '';
    }
}

if (!function_exists('oto_end_time_for_start')) {
    function oto_end_time_for_start(string $start): string
    {
        $start = oto_normalize_time($start);
        $ts = strtotime($start . ':00');
        return $ts ? date('H:i', $ts + 3600) : '';
    }
}

if (!function_exists('oto_is_valid_slot')) {
    function oto_is_valid_slot(string $date, string $start_time): bool
    {
        $start = oto_normalize_time($start_time);
        if (!in_array($start, oto_slot_hours(), true)) {
            return false;
        }
        $dt = DateTime::createFromFormat('Y-m-d', $date);
        if (!$dt || $dt->format('Y-m-d') !== $date) {
            return false;
        }
        $dow = (int) $dt->format('N'); // 1=Mon … 7=Sun
        if ($dow > 5) {
            return false;
        }
        return true;
    }
}

if (!function_exists('oto_week_monday')) {
    function oto_week_monday(?string $any_date = null): string
    {
        $ts = $any_date ? strtotime($any_date) : time();
        if ($ts === false) {
            $ts = time();
        }
        $dow = (int) date('N', $ts);
        return date('Y-m-d', strtotime('-' . ($dow - 1) . ' days', $ts));
    }
}

if (!function_exists('oto_week_days')) {
    /** Mon–Fri dates for a week starting Monday. */
    function oto_week_days(string $monday): array
    {
        $days = [];
        $ts = strtotime($monday);
        for ($i = 0; $i < 5; $i++) {
            $days[] = date('Y-m-d', strtotime("+{$i} days", $ts));
        }
        return $days;
    }
}

if (!function_exists('oto_pack_expiry')) {
    function oto_pack_expiry(int $pack_size, ?string $from_date = null): string
    {
        $packs = oto_packs();
        $months = $packs[$pack_size]['months'] ?? 1;
        $from = $from_date ?: date('Y-m-d');
        return date('Y-m-d', strtotime("+{$months} months", strtotime($from)));
    }
}

if (!function_exists('oto_json')) {
    function oto_json(array $payload, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }
}

if (!function_exists('oto_get_active_pack')) {
    function oto_get_active_pack(mysqli $link, int $user_id): ?array
    {
        $sql = "SELECT * FROM catch_1to1_clients
                WHERE user_id = ? AND is_active = 1
                ORDER BY id DESC LIMIT 1";
        $stmt = mysqli_prepare($link, $sql);
        if (!$stmt) {
            return null;
        }
        mysqli_stmt_bind_param($stmt, 'i', $user_id);
        mysqli_stmt_execute($stmt);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        return $row ?: null;
    }
}

if (!function_exists('oto_pack_is_bookable')) {
    function oto_pack_is_bookable(?array $pack): bool
    {
        if (!$pack || empty($pack['is_active'])) {
            return false;
        }
        if ((int) $pack['classes_remaining'] <= 0) {
            return false;
        }
        $today = date('Y-m-d');
        return ($pack['expires_at'] ?? '') >= $today;
    }
}

if (!function_exists('oto_slot_is_taken')) {
    function oto_slot_is_taken(mysqli $link, string $date, string $start_time, ?int $exclude_booking_id = null): bool
    {
        $start = oto_normalize_time($start_time) . ':00';
        $sql = "SELECT id FROM catch_1to1_bookings
                WHERE booking_date = ? AND start_time = ?
                  AND status IN ('pending', 'confirmed')";
        if ($exclude_booking_id) {
            $sql .= ' AND id <> ?';
        }
        $sql .= ' LIMIT 1';
        $stmt = mysqli_prepare($link, $sql);
        if (!$stmt) {
            return true;
        }
        if ($exclude_booking_id) {
            mysqli_stmt_bind_param($stmt, 'ssi', $date, $start, $exclude_booking_id);
        } else {
            mysqli_stmt_bind_param($stmt, 'ss', $date, $start);
        }
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $taken = mysqli_num_rows($res) > 0;
        mysqli_stmt_close($stmt);
        return $taken;
    }
}

if (!function_exists('oto_get_week_bookings')) {
    function oto_get_week_bookings(mysqli $link, string $monday): array
    {
        $friday = date('Y-m-d', strtotime($monday . ' +4 days'));
        $sql = "SELECT b.*, u.first_name, u.last_name
                FROM catch_1to1_bookings b
                JOIN users u ON u.id = b.user_id
                WHERE b.booking_date BETWEEN ? AND ?
                  AND b.status IN ('pending', 'confirmed')
                ORDER BY b.booking_date, b.start_time";
        $stmt = mysqli_prepare($link, $sql);
        if (!$stmt) {
            return [];
        }
        mysqli_stmt_bind_param($stmt, 'ss', $monday, $friday);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $rows = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $row['start_time'] = oto_normalize_time((string) $row['start_time']);
            $rows[] = $row;
        }
        mysqli_stmt_close($stmt);
        return $rows;
    }
}

if (!function_exists('oto_assign_pack')) {
    /**
     * Deactivate any active pack for the user and create a new one.
     * @return array{ok:bool,message:string,pack?:array}
     */
    function oto_assign_pack(
        mysqli $link,
        int $user_id,
        int $pack_size,
        string $payment_method,
        ?string $notes,
        int $created_by
    ): array {
        $packs = oto_packs();
        if (!isset($packs[$pack_size])) {
            return ['ok' => false, 'message' => 'Invalid pack size.'];
        }
        if (!in_array($payment_method, ['cash', 'bank_transfer'], true)) {
            return ['ok' => false, 'message' => 'Invalid payment method.'];
        }

        $check = mysqli_prepare($link, 'SELECT id FROM users WHERE id = ? LIMIT 1');
        if (!$check) {
            return ['ok' => false, 'message' => 'Database error.'];
        }
        mysqli_stmt_bind_param($check, 'i', $user_id);
        mysqli_stmt_execute($check);
        $exists = mysqli_fetch_assoc(mysqli_stmt_get_result($check));
        mysqli_stmt_close($check);
        if (!$exists) {
            return ['ok' => false, 'message' => 'Member not found.'];
        }

        $purchased = date('Y-m-d');
        $expires = oto_pack_expiry($pack_size, $purchased);
        $total = $pack_size;
        $notes_val = $notes ?? '';

        mysqli_begin_transaction($link);
        try {
            $deact = mysqli_prepare($link, 'UPDATE catch_1to1_clients SET is_active = 0 WHERE user_id = ? AND is_active = 1');
            if (!$deact) {
                throw new RuntimeException('Could not deactivate old packs.');
            }
            mysqli_stmt_bind_param($deact, 'i', $user_id);
            mysqli_stmt_execute($deact);
            mysqli_stmt_close($deact);

            $sql = "INSERT INTO catch_1to1_clients
                    (user_id, pack_size, classes_total, classes_remaining, purchased_at, expires_at, payment_method, notes, is_active, created_by)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?)";
            $stmt = mysqli_prepare($link, $sql);
            if (!$stmt) {
                throw new RuntimeException('Could not create pack.');
            }
            mysqli_stmt_bind_param(
                $stmt,
                'iiiissssi',
                $user_id,
                $pack_size,
                $total,
                $total,
                $purchased,
                $expires,
                $payment_method,
                $notes_val,
                $created_by
            );
            if (!mysqli_stmt_execute($stmt)) {
                throw new RuntimeException('Could not save pack.');
            }
            $new_id = (int) mysqli_insert_id($link);
            mysqli_stmt_close($stmt);
            mysqli_commit($link);

            $pack = oto_get_active_pack($link, $user_id);
            return ['ok' => true, 'message' => 'Pack assigned.', 'pack' => $pack ?: ['id' => $new_id]];
        } catch (Throwable $e) {
            mysqli_rollback($link);
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }
}

if (!function_exists('oto_update_client')) {
    function oto_update_client(mysqli $link, int $client_id, ?int $remaining, ?string $expires_at, ?int $is_active): array
    {
        $sql = 'SELECT * FROM catch_1to1_clients WHERE id = ? LIMIT 1';
        $stmt = mysqli_prepare($link, $sql);
        if (!$stmt) {
            return ['ok' => false, 'message' => 'Database error.'];
        }
        mysqli_stmt_bind_param($stmt, 'i', $client_id);
        mysqli_stmt_execute($stmt);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        if (!$row) {
            return ['ok' => false, 'message' => 'Client pack not found.'];
        }

        $new_remaining = $remaining !== null ? max(0, $remaining) : (int) $row['classes_remaining'];
        $new_expires = $expires_at !== null ? $expires_at : $row['expires_at'];
        $new_active = $is_active !== null ? ($is_active ? 1 : 0) : (int) $row['is_active'];

        if ($expires_at !== null) {
            $dt = DateTime::createFromFormat('Y-m-d', $expires_at);
            if (!$dt || $dt->format('Y-m-d') !== $expires_at) {
                return ['ok' => false, 'message' => 'Invalid expiry date.'];
            }
        }

        $upd = mysqli_prepare(
            $link,
            'UPDATE catch_1to1_clients SET classes_remaining = ?, expires_at = ?, is_active = ? WHERE id = ?'
        );
        if (!$upd) {
            return ['ok' => false, 'message' => 'Database error.'];
        }
        mysqli_stmt_bind_param($upd, 'isii', $new_remaining, $new_expires, $new_active, $client_id);
        $ok = mysqli_stmt_execute($upd);
        mysqli_stmt_close($upd);
        return $ok
            ? ['ok' => true, 'message' => 'Client updated.']
            : ['ok' => false, 'message' => 'Update failed.'];
    }
}

if (!function_exists('oto_normalize_youtube_url')) {
    function oto_normalize_youtube_url(string $url): ?string
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }
        if (!preg_match('#^(https?://)?(www\.)?(youtube\.com|youtu\.be)/#i', $url)) {
            return null;
        }
        if (!preg_match('#^https?://#i', $url)) {
            $url = 'https://' . $url;
        }
        return mb_substr($url, 0, 500);
    }
}

if (!function_exists('oto_youtube_embed_id')) {
    function oto_youtube_embed_id(string $url): ?string
    {
        if (preg_match('#(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/))([A-Za-z0-9_-]{6,})#', $url, $m)) {
            return $m[1];
        }
        return null;
    }
}

if (!function_exists('oto_book_slot')) {
    function oto_book_slot(mysqli $link, int $user_id, string $date, string $start_time, ?string $client_goal = null): array
    {
        $start = oto_normalize_time($start_time);
        if (!oto_is_valid_slot($date, $start)) {
            return ['ok' => false, 'message' => 'Invalid time slot.'];
        }

        $now = new DateTime('now', new DateTimeZone('Asia/Taipei'));
        $slot_start = DateTime::createFromFormat('Y-m-d H:i', $date . ' ' . $start, new DateTimeZone('Asia/Taipei'));
        if (!$slot_start || $slot_start <= $now) {
            return ['ok' => false, 'message' => 'That time has already passed.'];
        }

        $pack = oto_get_active_pack($link, $user_id);
        if (!oto_pack_is_bookable($pack)) {
            return ['ok' => false, 'message' => 'No active class credits available.'];
        }

        $goal = trim((string) $client_goal);
        if (mb_strlen($goal) > 2000) {
            $goal = mb_substr($goal, 0, 2000);
        }

        mysqli_begin_transaction($link);
        try {
            if (oto_slot_is_taken($link, $date, $start)) {
                throw new RuntimeException('That slot is already booked.');
            }

            $pack_id = (int) $pack['id'];
            $end = oto_end_time_for_start($start) . ':00';
            $start_db = $start . ':00';
            $goal_db = $goal !== '' ? $goal : '';

            $upd = mysqli_prepare(
                $link,
                'UPDATE catch_1to1_clients SET classes_remaining = classes_remaining - 1
                 WHERE id = ? AND is_active = 1 AND classes_remaining > 0 AND expires_at >= CURDATE()'
            );
            if (!$upd) {
                throw new RuntimeException('Could not update credits.');
            }
            mysqli_stmt_bind_param($upd, 'i', $pack_id);
            mysqli_stmt_execute($upd);
            if (mysqli_stmt_affected_rows($upd) !== 1) {
                mysqli_stmt_close($upd);
                throw new RuntimeException('No active class credits available.');
            }
            mysqli_stmt_close($upd);

            $ins = mysqli_prepare(
                $link,
                "INSERT INTO catch_1to1_bookings
                 (user_id, client_pack_id, booking_date, start_time, end_time, status, client_goal)
                 VALUES (?, ?, ?, ?, ?, 'pending', NULLIF(?, ''))"
            );
            if (!$ins) {
                throw new RuntimeException('Could not create booking.');
            }
            mysqli_stmt_bind_param($ins, 'iissss', $user_id, $pack_id, $date, $start_db, $end, $goal_db);
            if (!mysqli_stmt_execute($ins)) {
                throw new RuntimeException('Could not save booking.');
            }
            $booking_id = (int) mysqli_insert_id($link);
            mysqli_stmt_close($ins);
            mysqli_commit($link);

            return [
                'ok' => true,
                'message' => 'Booking request sent. Waiting for approval.',
                'booking_id' => $booking_id,
            ];
        } catch (Throwable $e) {
            mysqli_rollback($link);
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }
}

if (!function_exists('oto_get_booking')) {
    function oto_get_booking(mysqli $link, int $booking_id): ?array
    {
        $sql = "SELECT b.*, u.first_name, u.last_name, u.email
                FROM catch_1to1_bookings b
                JOIN users u ON u.id = b.user_id
                WHERE b.id = ? LIMIT 1";
        try {
            $stmt = mysqli_prepare($link, $sql);
            if (!$stmt) {
                return null;
            }
            mysqli_stmt_bind_param($stmt, 'i', $booking_id);
            mysqli_stmt_execute($stmt);
            $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);
            if (!$row) {
                return null;
            }
            $row['start_time'] = oto_normalize_time((string) $row['start_time']);
            $row['end_time'] = oto_normalize_time((string) $row['end_time']);
            return $row;
        } catch (Throwable $e) {
            error_log('oto_get_booking: ' . $e->getMessage());
            return null;
        }
    }
}

if (!function_exists('oto_can_view_booking')) {
    function oto_can_view_booking(array $booking, int $user_id, bool $is_admin): bool
    {
        if ($is_admin) {
            return true;
        }
        return (int) $booking['user_id'] === $user_id;
    }
}

if (!function_exists('oto_update_booking_fields')) {
    function oto_update_booking_fields(
        mysqli $link,
        int $booking_id,
        ?string $admin_notes,
        ?string $class_breakdown,
        ?string $client_goal,
        bool $is_admin,
        int $user_id
    ): array {
        $booking = oto_get_booking($link, $booking_id);
        if (!$booking) {
            return ['ok' => false, 'message' => 'Booking not found.'];
        }
        if (!oto_can_view_booking($booking, $user_id, $is_admin)) {
            return ['ok' => false, 'message' => 'Not allowed.'];
        }

        $notes = $is_admin ? ($admin_notes !== null ? mb_substr(trim($admin_notes), 0, 5000) : $booking['admin_notes']) : $booking['admin_notes'];
        $breakdown = $class_breakdown !== null ? mb_substr(trim($class_breakdown), 0, 8000) : $booking['class_breakdown'];
        $goal = !$is_admin && $client_goal !== null
            ? mb_substr(trim($client_goal), 0, 2000)
            : $booking['client_goal'];

        $sql = 'UPDATE catch_1to1_bookings SET admin_notes = ?, class_breakdown = ?, client_goal = ? WHERE id = ?';
        $stmt = mysqli_prepare($link, $sql);
        if (!$stmt) {
            return ['ok' => false, 'message' => 'Database error.'];
        }
        mysqli_stmt_bind_param($stmt, 'sssi', $notes, $breakdown, $goal, $booking_id);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        return $ok
            ? ['ok' => true, 'message' => 'Saved.']
            : ['ok' => false, 'message' => 'Could not save.'];
    }
}

if (!function_exists('oto_list_videos')) {
    function oto_list_videos(mysqli $link, int $booking_id): array
    {
        try {
            $stmt = mysqli_prepare(
                $link,
                'SELECT * FROM catch_1to1_booking_videos WHERE booking_id = ? ORDER BY phase ASC, created_at ASC'
            );
            if (!$stmt) {
                return [];
            }
            mysqli_stmt_bind_param($stmt, 'i', $booking_id);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $rows = [];
            while ($row = mysqli_fetch_assoc($res)) {
                $row['embed_id'] = oto_youtube_embed_id((string) $row['youtube_url']);
                $rows[] = $row;
            }
            mysqli_stmt_close($stmt);
            return $rows;
        } catch (Throwable $e) {
            return [];
        }
    }
}

if (!function_exists('oto_add_video')) {
    function oto_add_video(
        mysqli $link,
        int $booking_id,
        string $url,
        string $phase,
        ?string $label,
        int $admin_id
    ): array {
        $normalized = oto_normalize_youtube_url($url);
        if (!$normalized) {
            return ['ok' => false, 'message' => 'Enter a valid YouTube URL.'];
        }
        if (!in_array($phase, ['before', 'after'], true)) {
            $phase = 'before';
        }
        $label_val = $label !== null && trim($label) !== '' ? mb_substr(trim($label), 0, 255) : null;

        $stmt = mysqli_prepare(
            $link,
            'INSERT INTO catch_1to1_booking_videos (booking_id, youtube_url, label, phase, created_by)
             VALUES (?, ?, ?, ?, ?)'
        );
        if (!$stmt) {
            return ['ok' => false, 'message' => 'Database error.'];
        }
        mysqli_stmt_bind_param($stmt, 'isssi', $booking_id, $normalized, $label_val, $phase, $admin_id);
        $ok = mysqli_stmt_execute($stmt);
        $id = (int) mysqli_insert_id($link);
        mysqli_stmt_close($stmt);
        return $ok
            ? ['ok' => true, 'message' => 'Video added.', 'id' => $id]
            : ['ok' => false, 'message' => 'Could not add video.'];
    }
}

if (!function_exists('oto_delete_video')) {
    function oto_delete_video(mysqli $link, int $video_id): array
    {
        $stmt = mysqli_prepare($link, 'DELETE FROM catch_1to1_booking_videos WHERE id = ?');
        if (!$stmt) {
            return ['ok' => false, 'message' => 'Database error.'];
        }
        mysqli_stmt_bind_param($stmt, 'i', $video_id);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        return $ok ? ['ok' => true, 'message' => 'Video removed.'] : ['ok' => false, 'message' => 'Could not remove video.'];
    }
}

if (!function_exists('oto_list_messages')) {
    function oto_list_messages(mysqli $link, int $booking_id): array
    {
        try {
            $sql = "SELECT m.*, u.first_name, u.last_name, u.role
                    FROM catch_1to1_booking_messages m
                    JOIN users u ON u.id = m.user_id
                    WHERE m.booking_id = ?
                    ORDER BY m.created_at ASC, m.id ASC";
            $stmt = mysqli_prepare($link, $sql);
            if (!$stmt) {
                return [];
            }
            mysqli_stmt_bind_param($stmt, 'i', $booking_id);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $rows = [];
            while ($row = mysqli_fetch_assoc($res)) {
                $rows[] = $row;
            }
            mysqli_stmt_close($stmt);
            return $rows;
        } catch (Throwable $e) {
            return [];
        }
    }
}

if (!function_exists('oto_add_message')) {
    function oto_add_message(mysqli $link, int $booking_id, int $user_id, string $body): array
    {
        $body = trim($body);
        if ($body === '') {
            return ['ok' => false, 'message' => 'Message cannot be empty.'];
        }
        if (mb_strlen($body) > 4000) {
            $body = mb_substr($body, 0, 4000);
        }
        $stmt = mysqli_prepare(
            $link,
            'INSERT INTO catch_1to1_booking_messages (booking_id, user_id, body) VALUES (?, ?, ?)'
        );
        if (!$stmt) {
            return ['ok' => false, 'message' => 'Database error.'];
        }
        mysqli_stmt_bind_param($stmt, 'iis', $booking_id, $user_id, $body);
        $ok = mysqli_stmt_execute($stmt);
        $id = (int) mysqli_insert_id($link);
        mysqli_stmt_close($stmt);
        return $ok
            ? ['ok' => true, 'message' => 'Posted.', 'id' => $id]
            : ['ok' => false, 'message' => 'Could not post message.'];
    }
}

if (!function_exists('oto_cancel_booking')) {
    function oto_cancel_booking(mysqli $link, int $booking_id, int $user_id, bool $is_admin = false): array
    {
        $sql = 'SELECT * FROM catch_1to1_bookings WHERE id = ? LIMIT 1';
        $stmt = mysqli_prepare($link, $sql);
        if (!$stmt) {
            return ['ok' => false, 'message' => 'Database error.'];
        }
        mysqli_stmt_bind_param($stmt, 'i', $booking_id);
        mysqli_stmt_execute($stmt);
        $booking = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$booking) {
            return ['ok' => false, 'message' => 'Booking not found.'];
        }
        if (!$is_admin && (int) $booking['user_id'] !== $user_id) {
            return ['ok' => false, 'message' => 'Not allowed.'];
        }
        if (!in_array($booking['status'], ['pending', 'confirmed'], true)) {
            return ['ok' => false, 'message' => 'Booking cannot be cancelled.'];
        }

        $today = date('Y-m-d');
        if (!$is_admin && $booking['booking_date'] <= $today) {
            return ['ok' => false, 'message' => 'Same-day cancellations are not allowed.'];
        }

        mysqli_begin_transaction($link);
        try {
            $upd = mysqli_prepare(
                $link,
                "UPDATE catch_1to1_bookings
                 SET status = 'cancelled', resolved_at = NOW(), resolved_by = ?
                 WHERE id = ? AND status IN ('pending', 'confirmed')"
            );
            if (!$upd) {
                throw new RuntimeException('Could not cancel booking.');
            }
            mysqli_stmt_bind_param($upd, 'ii', $user_id, $booking_id);
            mysqli_stmt_execute($upd);
            if (mysqli_stmt_affected_rows($upd) !== 1) {
                mysqli_stmt_close($upd);
                throw new RuntimeException('Booking could not be cancelled.');
            }
            mysqli_stmt_close($upd);

            $pack_id = (int) $booking['client_pack_id'];
            $cred = mysqli_prepare(
                $link,
                'UPDATE catch_1to1_clients SET classes_remaining = classes_remaining + 1 WHERE id = ?'
            );
            if (!$cred) {
                throw new RuntimeException('Could not restore credit.');
            }
            mysqli_stmt_bind_param($cred, 'i', $pack_id);
            mysqli_stmt_execute($cred);
            mysqli_stmt_close($cred);

            mysqli_commit($link);
            return ['ok' => true, 'message' => 'Booking cancelled. Credit restored.'];
        } catch (Throwable $e) {
            mysqli_rollback($link);
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }
}

if (!function_exists('oto_resolve_booking')) {
    function oto_resolve_booking(mysqli $link, int $booking_id, string $decision, int $admin_id): array
    {
        if (!in_array($decision, ['confirmed', 'rejected'], true)) {
            return ['ok' => false, 'message' => 'Invalid decision.'];
        }

        $sql = 'SELECT * FROM catch_1to1_bookings WHERE id = ? LIMIT 1';
        $stmt = mysqli_prepare($link, $sql);
        if (!$stmt) {
            return ['ok' => false, 'message' => 'Database error.'];
        }
        mysqli_stmt_bind_param($stmt, 'i', $booking_id);
        mysqli_stmt_execute($stmt);
        $booking = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$booking) {
            return ['ok' => false, 'message' => 'Booking not found.'];
        }
        if ($booking['status'] !== 'pending') {
            return ['ok' => false, 'message' => 'Booking is not pending.'];
        }

        mysqli_begin_transaction($link);
        try {
            $upd = mysqli_prepare(
                $link,
                'UPDATE catch_1to1_bookings SET status = ?, resolved_at = NOW(), resolved_by = ? WHERE id = ? AND status = \'pending\''
            );
            if (!$upd) {
                throw new RuntimeException('Could not update booking.');
            }
            mysqli_stmt_bind_param($upd, 'sii', $decision, $admin_id, $booking_id);
            mysqli_stmt_execute($upd);
            if (mysqli_stmt_affected_rows($upd) !== 1) {
                mysqli_stmt_close($upd);
                throw new RuntimeException('Booking could not be updated.');
            }
            mysqli_stmt_close($upd);

            if ($decision === 'rejected') {
                $pack_id = (int) $booking['client_pack_id'];
                $cred = mysqli_prepare(
                    $link,
                    'UPDATE catch_1to1_clients SET classes_remaining = classes_remaining + 1 WHERE id = ?'
                );
                if (!$cred) {
                    throw new RuntimeException('Could not restore credit.');
                }
                mysqli_stmt_bind_param($cred, 'i', $pack_id);
                mysqli_stmt_execute($cred);
                mysqli_stmt_close($cred);
            }

            mysqli_commit($link);
            return [
                'ok' => true,
                'message' => $decision === 'confirmed' ? 'Booking confirmed.' : 'Booking rejected. Credit restored.',
            ];
        } catch (Throwable $e) {
            mysqli_rollback($link);
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }
}

if (!function_exists('oto_search_members')) {
    function oto_search_members(mysqli $link, string $q, int $limit = 20): array
    {
        $q = trim($q);
        if (mb_strlen($q) < 1) {
            return [];
        }
        $like = '%' . $q . '%';
        $sql = "SELECT id, first_name, last_name, email
                FROM users
                WHERE role NOT IN ('admin', 'coach', 'editor')
                  AND (
                    first_name LIKE ? OR last_name LIKE ?
                    OR email LIKE ?
                    OR CONCAT(first_name, ' ', last_name) LIKE ?
                  )
                ORDER BY first_name, last_name
                LIMIT ?";
        $stmt = mysqli_prepare($link, $sql);
        if (!$stmt) {
            return [];
        }
        mysqli_stmt_bind_param($stmt, 'ssssi', $like, $like, $like, $like, $limit);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $rows = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }
        mysqli_stmt_close($stmt);
        return $rows;
    }
}

if (!function_exists('oto_list_active_clients')) {
    function oto_list_active_clients(mysqli $link): array
    {
        $sql = "SELECT c.*, u.first_name, u.last_name, u.email
                FROM catch_1to1_clients c
                JOIN users u ON u.id = c.user_id
                WHERE c.is_active = 1
                ORDER BY u.first_name, u.last_name";
        try {
            $result = mysqli_query($link, $sql);
        } catch (Throwable $e) {
            error_log('oto_list_active_clients: ' . $e->getMessage());
            return [];
        }
        if (!$result) {
            return [];
        }
        $rows = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }
        return $rows;
    }
}

if (!function_exists('oto_list_bookings')) {
    function oto_list_bookings(mysqli $link, string $status_filter = 'pending', int $limit = 100): array
    {
        $allowed = ['pending', 'confirmed', 'cancelled', 'rejected', 'upcoming'];
        if (!in_array($status_filter, $allowed, true)) {
            $status_filter = 'pending';
        }

        try {
            if ($status_filter === 'upcoming') {
                $sql = "SELECT b.*, u.first_name, u.last_name, u.email
                        FROM catch_1to1_bookings b
                        JOIN users u ON u.id = b.user_id
                        WHERE b.status IN ('pending', 'confirmed')
                          AND b.booking_date >= CURDATE()
                        ORDER BY b.booking_date, b.start_time
                        LIMIT ?";
                $stmt = mysqli_prepare($link, $sql);
                if (!$stmt) {
                    return [];
                }
                mysqli_stmt_bind_param($stmt, 'i', $limit);
            } else {
                $sql = "SELECT b.*, u.first_name, u.last_name, u.email
                        FROM catch_1to1_bookings b
                        JOIN users u ON u.id = b.user_id
                        WHERE b.status = ?
                        ORDER BY b.booking_date, b.start_time
                        LIMIT ?";
                $stmt = mysqli_prepare($link, $sql);
                if (!$stmt) {
                    return [];
                }
                mysqli_stmt_bind_param($stmt, 'si', $status_filter, $limit);
            }

            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $rows = [];
            while ($row = mysqli_fetch_assoc($result)) {
                $row['start_time'] = oto_normalize_time((string) $row['start_time']);
                $row['end_time'] = oto_normalize_time((string) $row['end_time']);
                $rows[] = $row;
            }
            mysqli_stmt_close($stmt);
            return $rows;
        } catch (Throwable $e) {
            error_log('oto_list_bookings: ' . $e->getMessage());
            return [];
        }
    }
}

if (!function_exists('oto_safe_redirect_path')) {
    /** Allow only internal relative redirects under this app. */
    function oto_safe_redirect_path(?string $redirect): ?string
    {
        if ($redirect === null || $redirect === '') {
            return null;
        }
        $redirect = trim($redirect);
        if (preg_match('#^https?://#i', $redirect) || str_starts_with($redirect, '//')) {
            return null;
        }
        // Accept /1to1/... or /catchjj/1to1/... style paths
        $path = $redirect;
        if ($path[0] !== '/') {
            $path = '/' . $path;
        }
        $base = defined('APP_BASE_PATH') ? (string) APP_BASE_PATH : '';
        $normalized = $path;
        if ($base !== '' && str_starts_with($normalized, $base . '/')) {
            $normalized = substr($normalized, strlen($base));
        }
        if (!preg_match('#^/1to1(/|$)#', $normalized)) {
            return null;
        }
        return $path;
    }
}

if (!function_exists('oto_login_redirect_for_role')) {
    /**
     * When coming from /1to1 login, send admins to admin and clients to dashboard.
     */
    function oto_login_redirect_for_role(?string $redirect, string $role): ?string
    {
        $safe = oto_safe_redirect_path($redirect);
        if ($safe === null) {
            return null;
        }
        $base = defined('APP_BASE_PATH') ? (string) APP_BASE_PATH : '';
        $normalized = $safe;
        if ($base !== '' && str_starts_with($normalized, $base . '/')) {
            $normalized = substr($normalized, strlen($base));
        }
        // Any /1to1* login intent → role-based entry
        if (preg_match('#^/1to1(/|$)#', $normalized)) {
            if (in_array($role, ['admin', 'coach'], true)) {
                return app_path('/1to1/admin/index.php');
            }
            return app_path('/1to1/dashboard.php');
        }
        return $safe;
    }
}
