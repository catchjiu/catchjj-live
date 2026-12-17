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
