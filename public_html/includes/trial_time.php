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

function trial_class_starts_before_ten(string $bookingDate, string $startTime): bool
{
    return (int) trial_class_start($bookingDate, $startTime)->format('G') < 10;
}

function trial_should_send_reminder_now(array $row, DateTimeImmutable $now): bool
{
    if (($row['status'] ?? '') !== 'scheduled') {
        return false;
    }
    if (!empty($row['reminder_sent_at'])) {
        return false;
    }
    $date = (string) $row['booking_date'];
    $startTime = (string) $row['start_time'];
    $today = $now->format('Y-m-d');
    $tomorrow = $now->modify('+1 day')->format('Y-m-d');
    $nightBefore = trial_class_starts_before_ten($date, $startTime);
    if ($date === $today) {
        // day-of reminder
    } elseif ($date === $tomorrow && $nightBefore) {
        // 20:00 the evening before a class that starts before 10:00
    } else {
        return false;
    }
    $start = trial_class_start($date, $startTime);
    if ($now >= $start) {
        return false;
    }
    $windowStart = trial_reminder_window_start($date, $startTime);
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

/** Hours after class end before the post-class follow-up goes out. */
const TRIAL_FOLLOWUP_DELAY_HOURS = 2;
/** Latest, in hours after class end, that a missed cron tick may still catch up. */
const TRIAL_FOLLOWUP_CATCHUP_HOURS = 24;

function trial_class_end(string $bookingDate, string $startTime, string $endTime): DateTimeImmutable
{
    $start = trial_class_start($bookingDate, $startTime);
    if (trim($endTime) === '') {
        return $start->modify('+1 hour');
    }
    $end = trial_class_start($bookingDate, $endTime);
    if ($end <= $start) {
        // Class runs past midnight.
        $end = $end->modify('+1 day');
    }
    return $end;
}

/**
 * Post-class follow-up: send 2 hours after the class end (Taipei), and only if
 * the class ended no more than 24 hours ago, so old historical trials are never
 * emailed. Not for cancelled / no-show rows, already-sent rows, or rows where
 * staff chose "Don't send follow-up" (skip_followup).
 */
function trial_should_send_followup_now(array $row, DateTimeImmutable $now): bool
{
    $status = (string) ($row['status'] ?? '');
    if (!in_array($status, ['scheduled', 'attended'], true)) {
        return false;
    }
    if (!empty($row['followup_sent_at'])) {
        return false;
    }
    if (!empty($row['skip_followup'])) {
        return false;
    }
    $end = trial_class_end(
        (string) $row['booking_date'],
        (string) ($row['start_time'] ?? ''),
        (string) ($row['end_time'] ?? '')
    );
    if ($now < $end->modify('+' . TRIAL_FOLLOWUP_DELAY_HOURS . ' hours')) {
        return false;
    }
    if ($now > $end->modify('+' . TRIAL_FOLLOWUP_CATCHUP_HOURS . ' hours')) {
        return false;
    }
    return true;
}
