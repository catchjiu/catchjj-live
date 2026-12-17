<?php
declare(strict_types=1);

function trial_taipei_tz(): DateTimeZone
{
    return new DateTimeZone('Asia/Taipei');
}

function trial_now(): DateTimeImmutable
{
    return new DateTimeImmutable('now', trial_taipei_tz());
}

function trial_today_ymd(): string
{
    return trial_now()->format('Y-m-d');
}

function trial_class_start(string $bookingDate, string $startTime): DateTimeImmutable
{
    return DateTimeImmutable::createFromFormat(
        'Y-m-d H:i:s',
        $bookingDate . ' ' . substr($startTime . ':00', 0, 8),
        trial_taipei_tz()
    ) ?: new DateTimeImmutable($bookingDate . ' ' . $startTime, trial_taipei_tz());
}

function trial_parse_db_datetime(?string $raw): ?DateTimeImmutable
{
    $raw = trim((string) $raw);
    if ($raw === '') {
        return null;
    }
    try {
        $utc = (new DateTimeImmutable($raw, new DateTimeZone('UTC')))->setTimezone(trial_taipei_tz());
        $now = trial_now();
        if ($utc > $now->modify('+10 minutes')) {
            return new DateTimeImmutable($raw, trial_taipei_tz());
        }
        return $utc;
    } catch (Exception $e) {
        return null;
    }
}

function trial_reminder_window_start(string $bookingDate, string $startTime): DateTimeImmutable
{
    $start = trial_class_start($bookingDate, $startTime);
    if ((int) $start->format('G') < 10) {
        return $start->modify('-1 day')->setTime(20, 0, 0);
    }
    return $start->setTime(8, 0, 0);
}

function trial_should_send_reminder_now(array $row, DateTimeImmutable $now): bool
{
    if (($row['status'] ?? '') !== 'scheduled') {
        return false;
    }
    if (!empty($row['reminder_sent_at'])) {
        return false;
    }
    $start = trial_class_start((string) $row['booking_date'], (string) $row['start_time']);
    if ($now >= $start) {
        return false;
    }
    $windowStart = trial_reminder_window_start((string) $row['booking_date'], (string) $row['start_time']);
    if ($now < $windowStart) {
        return false;
    }
    $created = trial_parse_db_datetime($row['created_at'] ?? null);
    if ($created && $created >= $windowStart) {
        return false;
    }
    if ($created && $created > $start->modify('-1 hour')) {
        return false;
    }
    return true;
}

function trial_should_send_followup_now(array $row, DateTimeImmutable $now): bool
{
    $status = (string) ($row['status'] ?? '');
    if (!in_array($status, ['scheduled', 'attended'], true)) {
        return false;
    }
    if (!empty($row['followup_sent_at'])) {
        return false;
    }
    $start = trial_class_start((string) $row['booking_date'], (string) $row['start_time']);
    $sendAt = $start->setTime(0, 0, 0)->modify('+1 day')->setTime(10, 0, 0);
    return $now >= $sendAt;
}
