<?php

/**
 * Monthly kids-class report cards.
 * One card per child per calendar month. Coaches send last month's card
 * during the first week of the new month. Parents only see status = sent.
 * week_start stores the first day of that month. Older rows that are not
 * the 1st are weekly cards from before this change.
 */

function kids_report_score_keys(): array
{
    return [
        'attitude',
        'effort',
        'attention',
        'listening',
        'respect',
        'teamwork',
        'technique',
        'self_control',
        'confidence',
        'sportsmanship',
    ];
}

function kids_report_criteria(): array
{
    return [
        ['key' => 'attitude', 'en' => 'Attitude', 'zh' => '態度', 'hint_en' => 'Positive, willing, good energy', 'hint_zh' => '正向、願意、精神好'],
        ['key' => 'effort', 'en' => 'Effort', 'zh' => '努力', 'hint_en' => 'Tries hard and keeps going', 'hint_zh' => '很努力、不放棄'],
        ['key' => 'attention', 'en' => 'Attention', 'zh' => '專注', 'hint_en' => 'Stays with the coach and the group', 'hint_zh' => '跟著教練和大家'],
        ['key' => 'listening', 'en' => 'Listening', 'zh' => '聆聽', 'hint_en' => 'Follows instructions', 'hint_zh' => '聽得懂指令並照做'],
        ['key' => 'respect', 'en' => 'Respect', 'zh' => '尊重', 'hint_en' => 'Coaches, partners, and mat rules', 'hint_zh' => '尊重教練、同學和場地規則'],
        ['key' => 'teamwork', 'en' => 'Teamwork', 'zh' => '團隊合作', 'hint_en' => 'A safe, helpful partner', 'hint_zh' => '安全、會幫忙的練習夥伴'],
        ['key' => 'technique', 'en' => 'Technique', 'zh' => '技術', 'hint_en' => 'Uses what was taught that month', 'hint_zh' => '用得出這個月教的技術'],
        ['key' => 'self_control', 'en' => 'Self-control', 'zh' => '自制力', 'hint_en' => 'Waits, calms down, stays on task', 'hint_zh' => '會等待、能冷靜、專心做'],
        ['key' => 'confidence', 'en' => 'Confidence', 'zh' => '自信', 'hint_en' => 'Tries new moves', 'hint_zh' => '敢嘗試新動作'],
        ['key' => 'sportsmanship', 'en' => 'Sportsmanship', 'zh' => '運動精神', 'hint_en' => 'Handles winning, losing, and encouraging others', 'hint_zh' => '輸贏都得體，也會鼓勵別人'],
    ];
}

function kids_report_score_labels(): array
{
    return [
        1 => ['en' => 'Needs practice', 'zh' => '需要練習'],
        2 => ['en' => 'Developing', 'zh' => '進步中'],
        3 => ['en' => 'Good', 'zh' => '良好'],
        4 => ['en' => 'Great', 'zh' => '很棒'],
        5 => ['en' => 'Excellent', 'zh' => '優秀'],
    ];
}

function kids_report_meta(): array
{
    return [
        'criteria' => kids_report_criteria(),
        'score_labels' => kids_report_score_labels(),
    ];
}

function kids_report_ensure_table($link): bool
{
    if (!($link instanceof mysqli)) {
        return false;
    }

    $sql = "CREATE TABLE IF NOT EXISTS kids_report_cards (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        user_id INT NOT NULL,
        week_start DATE NOT NULL,
        attitude TINYINT UNSIGNED NULL,
        effort TINYINT UNSIGNED NULL,
        attention TINYINT UNSIGNED NULL,
        listening TINYINT UNSIGNED NULL,
        respect TINYINT UNSIGNED NULL,
        teamwork TINYINT UNSIGNED NULL,
        technique TINYINT UNSIGNED NULL,
        self_control TINYINT UNSIGNED NULL,
        confidence TINYINT UNSIGNED NULL,
        sportsmanship TINYINT UNSIGNED NULL,
        notes TEXT NULL,
        status ENUM('draft', 'sent') NOT NULL DEFAULT 'draft',
        created_by INT NULL,
        sent_at DATETIME NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uniq_kids_report_user_week (user_id, week_start),
        KEY idx_kids_report_week (week_start, status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    if (!mysqli_query($link, $sql)) {
        error_log('kids_report_ensure_table: ' . mysqli_error($link));
        return false;
    }

    return true;
}

function kids_report_tz(): DateTimeZone
{
    return new DateTimeZone('Asia/Taipei');
}

function kids_report_parse_date(?string $date): ?DateTime
{
    $tz = kids_report_tz();
    if ($date === null || trim($date) === '') {
        return new DateTime('now', $tz);
    }

    $dt = DateTime::createFromFormat('!Y-m-d', trim($date), $tz);
    $errors = DateTime::getLastErrors();
    $badDate = is_array($errors) && ((($errors['warning_count'] ?? 0) > 0) || (($errors['error_count'] ?? 0) > 0));
    if (!$dt || $badDate) {
        return null;
    }

    $dt->setTimezone($tz);
    return $dt;
}

function kids_report_month_start(?string $date): ?string
{
    if ($date === null || trim($date) === '') {
        return kids_report_current_month();
    }

    $dt = kids_report_parse_date($date);
    if (!$dt) {
        return null;
    }

    $dt->modify('first day of this month');
    return $dt->format('Y-m-d');
}

function kids_report_current_month(): string
{
    $dt = new DateTime('now', kids_report_tz());
    $dt->modify('first day of last month');
    return $dt->format('Y-m-d');
}

function kids_report_in_send_window(): bool
{
    $dt = new DateTime('now', kids_report_tz());
    return (int) $dt->format('j') <= 7;
}

function kids_report_is_legacy_week(string $start): bool
{
    return strlen($start) >= 10 && substr($start, 8, 2) !== '01';
}

function kids_report_period_end(string $start): string
{
    $dt = kids_report_parse_date($start);
    if (!$dt) {
        return $start;
    }
    if (kids_report_is_legacy_week($start)) {
        $dt->modify('+6 days');
        return $dt->format('Y-m-d');
    }
    $dt->modify('last day of this month');
    return $dt->format('Y-m-d');
}

function kids_report_is_future(string $monthStart): bool
{
    return $monthStart > kids_report_current_month();
}

function kids_report_bind(mysqli_stmt $stmt, string $types, array &$params): bool
{
    $refs = [$types];
    foreach ($params as $i => $_) {
        $refs[] = &$params[$i];
    }
    return call_user_func_array([$stmt, 'bind_param'], $refs);
}

function kids_report_card_from_row(array $row): array
{
    $scores = [];
    foreach (kids_report_score_keys() as $key) {
        $scores[$key] = ($row[$key] === null || $row[$key] === '') ? null : (int) $row[$key];
    }

    return [
        'id' => (int) $row['id'],
        'user_id' => (int) $row['user_id'],
        'week_start' => $row['week_start'],
        'week_end' => kids_report_period_end($row['week_start']),
        'notes' => (string) ($row['notes'] ?? ''),
        'status' => $row['status'],
        'sent_at' => $row['sent_at'],
        'scores' => $scores,
    ];
}

function kids_report_get($link, int $userId, string $monday): ?array
{
    $sql = 'SELECT * FROM kids_report_cards WHERE user_id = ? AND week_start = ? LIMIT 1';
    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        return null;
    }
    mysqli_stmt_bind_param($stmt, 'is', $userId, $monday);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$row) {
        return null;
    }
    return kids_report_card_from_row($row);
}

function kids_report_is_eligible($link, int $userId, string $monday): bool
{
    $end = kids_report_period_end($monday);
    $sql = "SELECT 1
            FROM bookings b
            JOIN classes c ON c.id = b.class_id
            WHERE b.user_id = ?
              AND b.booking_date BETWEEN ? AND ?
              AND (b.status IS NULL OR b.status NOT IN ('cancelled', 'waitlist'))
              AND LOWER(IFNULL(c.age, '')) LIKE 'child%'
            LIMIT 1";
    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        error_log('kids_report_is_eligible: ' . mysqli_error($link));
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'iss', $userId, $monday, $end);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_row(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return (bool) $row;
}

function kids_report_roster($link, string $monday): array
{
    $end = kids_report_period_end($monday);
    $sql = "SELECT
                u.id AS user_id,
                u.first_name,
                u.last_name,
                u.profile_picture_url,
                COUNT(b.id) AS class_count,
                SUM(CASE WHEN b.attended = 1 THEN 1 ELSE 0 END) AS checkin_count,
                MAX(r.status) AS card_status
            FROM bookings b
            JOIN classes c ON c.id = b.class_id
            JOIN users u ON u.id = b.user_id
            LEFT JOIN kids_report_cards r ON r.user_id = u.id AND r.week_start = ?
            WHERE b.booking_date BETWEEN ? AND ?
              AND (b.status IS NULL OR b.status NOT IN ('cancelled', 'waitlist'))
              AND LOWER(IFNULL(c.age, '')) LIKE 'child%'
            GROUP BY u.id, u.first_name, u.last_name, u.profile_picture_url
            ORDER BY u.first_name, u.last_name";

    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        error_log('kids_report_roster: ' . mysqli_error($link));
        return [];
    }
    mysqli_stmt_bind_param($stmt, 'sss', $monday, $monday, $end);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $status = $row['card_status'];
        if ($status !== 'draft' && $status !== 'sent') {
            $status = 'missing';
        }
        $rows[] = [
            'user_id' => (int) $row['user_id'],
            'first_name' => $row['first_name'] ?? '',
            'last_name' => $row['last_name'] ?? '',
            'name' => trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')),
            'profile_picture_url' => $row['profile_picture_url'] ?? '',
            'class_count' => (int) $row['class_count'],
            'checkin_count' => (int) $row['checkin_count'],
            'card_status' => $status,
        ];
    }
    mysqli_stmt_close($stmt);
    return $rows;
}

function kids_report_sent_history($link, int $userId): array
{
    if (!kids_report_ensure_table($link)) {
        return [];
    }

    $sql = "SELECT * FROM kids_report_cards WHERE user_id = ? AND status = 'sent' ORDER BY week_start DESC";
    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        return [];
    }
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $cards = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $card = kids_report_card_from_row($row);
        unset($card['status'], $card['sent_at'], $card['id']);
        $cards[] = $card;
    }
    mysqli_stmt_close($stmt);
    return $cards;
}

/**
 * @param array<string, mixed> $scores
 * @return array<string, mixed>
 */
function kids_report_save($link, int $userId, string $weekInput, array $scores, string $notes, string $status, int $actorId): array
{
    if (!kids_report_ensure_table($link)) {
        throw new RuntimeException('Could not prepare report cards');
    }

    $monday = kids_report_month_start($weekInput);
    if ($monday === null) {
        throw new InvalidArgumentException('Invalid month');
    }
    if (kids_report_is_future($monday)) {
        throw new InvalidArgumentException('This month\'s report can be sent from the start of next month');
    }
    if (!in_array($status, ['draft', 'sent'], true)) {
        throw new InvalidArgumentException('Invalid status');
    }
    if (!kids_report_is_eligible($link, $userId, $monday)) {
        throw new InvalidArgumentException('This child has no kids class booking that month');
    }

    $clean = [];
    foreach (kids_report_score_keys() as $key) {
        $raw = $scores[$key] ?? null;
        if ($raw === null || $raw === '') {
            $clean[$key] = null;
            continue;
        }
        $n = (int) $raw;
        if ($n < 1 || $n > 5) {
            throw new InvalidArgumentException('Scores must be from 1 to 5');
        }
        $clean[$key] = $n;
    }

    if ($status === 'sent') {
        foreach (kids_report_score_keys() as $key) {
            if ($clean[$key] === null) {
                throw new InvalidArgumentException('All ten ratings are required to send');
            }
        }
    }

    $notes = trim($notes);
    if (function_exists('mb_strlen')) {
        $noteLen = mb_strlen($notes);
    } else {
        $noteLen = strlen($notes);
    }
    if ($noteLen > 4000) {
        throw new InvalidArgumentException('Notes are too long');
    }

    $existing = kids_report_get($link, $userId, $monday);
    if ($existing && $existing['status'] === 'sent' && $status === 'draft') {
        throw new InvalidArgumentException('A sent report cannot be saved as a draft');
    }

    $keys = kids_report_score_keys();
    $scoreSql = [];
    $types = 'is';
    $params = [$userId, $monday];
    foreach ($keys as $key) {
        if ($clean[$key] === null) {
            $scoreSql[] = 'NULL';
        } else {
            $scoreSql[] = '?';
            $types .= 'i';
            $params[] = $clean[$key];
        }
    }

    $types .= 'ssi';
    $params[] = $notes;
    $params[] = $status;
    $params[] = $actorId > 0 ? $actorId : 0;

    $sentSql = $status === 'sent' ? 'NOW()' : 'NULL';
    $updates = [];
    foreach ($keys as $key) {
        $updates[] = $key . ' = VALUES(' . $key . ')';
    }
    $updates[] = 'notes = VALUES(notes)';
    $updates[] = "status = VALUES(status)";
    $updates[] = "sent_at = IF(VALUES(status) = 'sent', NOW(), sent_at)";

    $colList = 'user_id, week_start, ' . implode(', ', $keys) . ', notes, status, created_by, sent_at';
    $sql = 'INSERT INTO kids_report_cards (' . $colList . ') VALUES (?, ?, '
        . implode(', ', $scoreSql)
        . ", NULLIF(?, ''), ?, ?, {$sentSql}) ON DUPLICATE KEY UPDATE "
        . implode(', ', $updates);

    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        error_log('kids_report_save prepare: ' . mysqli_error($link));
        throw new RuntimeException('Could not save report card');
    }
    if (!kids_report_bind($stmt, $types, $params)) {
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Could not save report card');
    }
    if (!mysqli_stmt_execute($stmt)) {
        $err = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        error_log('kids_report_save execute: ' . $err);
        throw new RuntimeException('Could not save report card');
    }
    mysqli_stmt_close($stmt);

    $card = kids_report_get($link, $userId, $monday);
    if (!$card) {
        throw new RuntimeException('Could not save report card');
    }
    return $card;
}
