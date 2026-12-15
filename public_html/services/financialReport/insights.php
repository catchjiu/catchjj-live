<?php

require_once __DIR__ . '/../../includes/user_account_helpers.php';

/**
 * End-of-month date for a Y-m key.
 */
function financialReportMonthEnd(string $monthKey): string
{
    return date('Y-m-t', strtotime($monthKey . '-01'));
}

/**
 * Plan-mix percentages from category totals.
 *
 * @param array<string, mixed> $categoryTotals
 * @return array<string, mixed>
 */
function financialReportPlanMixPercentages(array $categoryTotals, float $totalRevenue): array
{
    $mix = [];
    $labels = [
        'monthly' => 'Monthly',
        '3-month' => '3-Month',
        '6-month' => '6-Month',
        '12-month' => '12-Month',
    ];

    foreach ($labels as $key => $label) {
        $paid = (float) ($categoryTotals[$key]['total_paid'] ?? 0);
        $mix[$key] = [
            'label' => $label,
            'revenue' => round($paid, 2),
            'pct_of_revenue' => $totalRevenue > 0 ? round(($paid / $totalRevenue) * 100, 1) : 0.0,
            'member_count' => (int) ($categoryTotals[$key]['count'] ?? 0),
        ];
    }

    return $mix;
}

/**
 * Revenue per active member and per attendee for a month.
 *
 * @return array<string, mixed>
 */
function financialReportMonthUtilization(mysqli $link, string $monthKey, float $totalRevenue): array
{
    ensureUserAccountColumns($link);
    $payingPaymentFilter = financialStatsPayingPaymentExists('ph');

    $endOfMonth = financialReportMonthEnd($monthKey);

    $activeSql = "SELECT COUNT(DISTINCT user_id) AS cnt
                  FROM active_memberships
                  WHERE start_date <= ? AND end_date >= ?";
    $stmt = mysqli_prepare($link, $activeSql);
    mysqli_stmt_bind_param($stmt, 'ss', $endOfMonth, $endOfMonth);
    mysqli_stmt_execute($stmt);
    $activeMembers = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['cnt'] ?? 0);
    mysqli_stmt_close($stmt);

    $attendeeSql = "SELECT COUNT(DISTINCT user_id) AS cnt
                    FROM bookings
                    WHERE DATE_FORMAT(booking_date, '%Y-%m') = ?
                      AND (attended = 1 OR status = 'attended')";
    $stmt = mysqli_prepare($link, $attendeeSql);
    mysqli_stmt_bind_param($stmt, 's', $monthKey);
    mysqli_stmt_execute($stmt);
    $uniqueAttendees = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['cnt'] ?? 0);
    mysqli_stmt_close($stmt);

    $lowAttendanceSql = "SELECT COUNT(*) AS cnt FROM (
            SELECT ph.user_id
            FROM payment_history ph
            WHERE DATE_FORMAT(ph.payment_date, '%Y-%m') = ?
              AND ph.payment_status = 'completed'
              AND ph.payment_amount > 500
              AND {$payingPaymentFilter}
            GROUP BY ph.user_id
            HAVING (
                SELECT COUNT(*)
                FROM bookings b
                WHERE b.user_id = ph.user_id
                  AND DATE_FORMAT(b.booking_date, '%Y-%m') = ?
                  AND (b.attended = 1 OR b.status = 'attended')
            ) < 4
        ) low_att";
    $stmt = mysqli_prepare($link, $lowAttendanceSql);
    mysqli_stmt_bind_param($stmt, 'ss', $monthKey, $monthKey);
    mysqli_stmt_execute($stmt);
    $lowAttendancePayers = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['cnt'] ?? 0);
    mysqli_stmt_close($stmt);

    $payerCountSql = "SELECT COUNT(DISTINCT ph.user_id) AS cnt
                      FROM payment_history ph
                      WHERE DATE_FORMAT(ph.payment_date, '%Y-%m') = ?
                        AND ph.payment_status = 'completed'
                        AND ph.payment_amount > 500
                        AND {$payingPaymentFilter}";
    $stmt = mysqli_prepare($link, $payerCountSql);
    mysqli_stmt_bind_param($stmt, 's', $monthKey);
    mysqli_stmt_execute($stmt);
    $payingMembers = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['cnt'] ?? 0);
    mysqli_stmt_close($stmt);

    return [
        'active_members_end_of_month' => $activeMembers,
        'unique_attendees' => $uniqueAttendees,
        'paying_members' => $payingMembers,
        'revenue_per_active_member' => $activeMembers > 0 ? round($totalRevenue / $activeMembers, 2) : 0.0,
        'revenue_per_attendee' => $uniqueAttendees > 0 ? round($totalRevenue / $uniqueAttendees, 2) : 0.0,
        'revenue_per_paying_member' => $payingMembers > 0 ? round($totalRevenue / $payingMembers, 2) : 0.0,
        'low_attendance_payers' => $lowAttendancePayers,
        'low_attendance_payer_pct' => $payingMembers > 0
            ? round(($lowAttendancePayers / $payingMembers) * 100, 1)
            : 0.0,
    ];
}

/**
 * New vs returning revenue split for a month.
 *
 * @return array<string, mixed>
 */
function financialReportMonthNewVsReturning(mysqli $link, string $monthKey): array
{
    ensureUserAccountColumns($link);
    $payingUserFilter = financialStatsPayingUserFilter('u');
    $payingUserFilterPh2 = financialStatsPayingUserFilter('u2');

    $sql = "SELECT
                ph.user_id,
                ph.payment_amount,
                u.first_name,
                u.last_name,
                (SELECT MIN(ph2.payment_date)
                 FROM payment_history ph2
                 JOIN users u2 ON u2.id = ph2.user_id
                 WHERE ph2.user_id = ph.user_id
                   AND ph2.payment_status = 'completed'
                   AND ph2.payment_amount > 500
                   AND {$payingUserFilterPh2}) AS first_payment_date
            FROM payment_history ph
            JOIN users u ON ph.user_id = u.id
            WHERE DATE_FORMAT(ph.payment_date, '%Y-%m') = ?
              AND ph.payment_status = 'completed'
              AND ph.payment_amount > 500
              AND {$payingUserFilter}";

    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, 's', $monthKey);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $newRevenue = 0.0;
    $returningRevenue = 0.0;
    $newCount = 0;
    $returningCount = 0;
    $seenNew = [];
    $seenReturning = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $amount = (float) $row['payment_amount'];
        $firstPaymentMonth = $row['first_payment_date']
            ? date('Y-m', strtotime($row['first_payment_date']))
            : $monthKey;
        $userId = (int) $row['user_id'];

        if ($firstPaymentMonth === $monthKey) {
            $newRevenue += $amount;
            if (!isset($seenNew[$userId])) {
                $seenNew[$userId] = true;
                $newCount++;
            }
        } else {
            $returningRevenue += $amount;
            if (!isset($seenReturning[$userId])) {
                $seenReturning[$userId] = true;
                $returningCount++;
            }
        }
    }

    mysqli_stmt_close($stmt);

    $total = $newRevenue + $returningRevenue;

    return [
        'new_member_revenue' => round($newRevenue, 2),
        'returning_member_revenue' => round($returningRevenue, 2),
        'new_member_count' => $newCount,
        'returning_member_count' => $returningCount,
        'new_revenue_pct' => $total > 0 ? round(($newRevenue / $total) * 100, 1) : 0.0,
        'returning_revenue_pct' => $total > 0 ? round(($returningRevenue / $total) * 100, 1) : 0.0,
    ];
}

/**
 * Revenue at risk: memberships expiring in next 30 days from month-end without renewal payment.
 *
 * @return array<string, mixed>
 */
function financialReportMonthRevenueAtRisk(mysqli $link, string $monthKey): array
{
    ensureUserAccountColumns($link);
    $payingUserFilter = financialStatsPayingUserFilter('u');

    $endOfMonth = financialReportMonthEnd($monthKey);
    $riskWindowEnd = date('Y-m-d', strtotime($endOfMonth . ' +30 days'));

    $sql = "SELECT
                u.id AS user_id,
                u.first_name,
                u.last_name,
                am.end_date,
                am.membership_type,
                COALESCE(am.payment_amount, (
                    SELECT ph.payment_amount
                    FROM payment_history ph
                    WHERE ph.user_id = u.id AND ph.payment_status = 'completed'
                    ORDER BY ph.payment_date DESC
                    LIMIT 1
                ), 0) AS expected_amount
            FROM active_memberships am
            JOIN users u ON am.user_id = u.id
            WHERE am.end_date > ?
              AND am.end_date <= ?
              AND u.role = 'member'
              AND {$payingUserFilter}
              AND NOT EXISTS (
                  SELECT 1
                  FROM payment_history ph
                  WHERE ph.user_id = u.id
                    AND ph.payment_status = 'completed'
                    AND ph.payment_amount > 500
                    AND ph.payment_date >= DATE_SUB(am.end_date, INTERVAL 30 DAY)
              )";

    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, 'ss', $endOfMonth, $riskWindowEnd);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $members = [];
    $totalAtRisk = 0.0;

    while ($row = mysqli_fetch_assoc($result)) {
        $amount = (float) $row['expected_amount'];
        $totalAtRisk += $amount;
        $members[] = [
            'name' => trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')),
            'end_date' => $row['end_date'],
            'plan' => $row['membership_type'] ?? '',
            'expected_amount' => round($amount, 2),
        ];
    }

    mysqli_stmt_close($stmt);

    return [
        'expiring_count' => count($members),
        'expected_revenue_at_risk' => round($totalAtRisk, 2),
        'window_start' => $endOfMonth,
        'window_end' => $riskWindowEnd,
        'members' => array_slice($members, 0, 15),
    ];
}

/**
 * Payment lag and collection stats for a month.
 *
 * @return array<string, mixed>
 */
function financialReportMonthPaymentLag(mysqli $link, string $monthKey): array
{
    ensureUserAccountColumns($link);
    $payingUserFilter = financialStatsPayingUserFilter('u');

    $sql = "SELECT
                ph.payment_amount,
                ph.payment_date,
                u.first_name,
                u.last_name,
                COALESCE(am.payment_due_date, am.start_date) AS due_date
            FROM payment_history ph
            JOIN users u ON ph.user_id = u.id
            LEFT JOIN active_memberships am ON ph.membership_id = am.id
            WHERE DATE_FORMAT(ph.payment_date, '%Y-%m') = ?
              AND ph.payment_status = 'completed'
              AND ph.payment_amount > 500
              AND {$payingUserFilter}
              AND COALESCE(am.payment_due_date, am.start_date) IS NOT NULL";

    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, 's', $monthKey);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $lags = [];
    $latePayments = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $due = strtotime($row['due_date']);
        $paid = strtotime($row['payment_date']);
        if (!$due || !$paid) {
            continue;
        }

        $lagDays = (int) round(($paid - $due) / 86400);
        $lags[] = $lagDays;

        if ($lagDays > 7) {
            $latePayments[] = [
                'name' => trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')),
                'due_date' => $row['due_date'],
                'payment_date' => $row['payment_date'],
                'lag_days' => $lagDays,
                'amount' => (float) $row['payment_amount'],
            ];
        }
    }

    mysqli_stmt_close($stmt);

    usort($latePayments, static fn($a, $b) => $b['lag_days'] <=> $a['lag_days']);

    $avgLag = count($lags) > 0 ? round(array_sum($lags) / count($lags), 1) : 0.0;

    return [
        'payments_with_due_date' => count($lags),
        'avg_payment_lag_days' => $avgLag,
        'on_time_count' => count(array_filter($lags, static fn($d) => $d <= 0)),
        'late_over_7_days' => count($latePayments),
        'late_payments' => array_slice($latePayments, 0, 10),
    ];
}

/**
 * Trial-to-paid conversion for a month.
 *
 * @return array<string, mixed>
 */
function financialReportMonthTrialConversion(mysqli $link, string $monthKey): array
{
    $tableCheck = mysqli_query($link, "SHOW TABLES LIKE 'trial_members'");
    if (!$tableCheck || mysqli_num_rows($tableCheck) === 0) {
        return [
            'trials_in_month' => 0,
            'converted_count' => 0,
            'conversion_revenue' => 0.0,
            'conversion_rate_pct' => 0.0,
            'conversions' => [],
        ];
    }

    $sql = "SELECT
                tm.id,
                tm.first_name,
                tm.last_name,
                tm.email,
                tm.created_at,
                u.id AS user_id,
                (SELECT MIN(ph.payment_date)
                 FROM payment_history ph
                 WHERE ph.user_id = u.id
                   AND ph.payment_status = 'completed'
                   AND ph.payment_amount > 500) AS first_payment_date,
                (SELECT ph.payment_amount
                 FROM payment_history ph
                 WHERE ph.user_id = u.id
                   AND ph.payment_status = 'completed'
                   AND ph.payment_amount > 500
                 ORDER BY ph.payment_date ASC
                 LIMIT 1) AS first_payment_amount
            FROM trial_members tm
            LEFT JOIN users u ON LOWER(TRIM(u.email)) = LOWER(TRIM(tm.email)) AND u.role = 'member'
            WHERE DATE_FORMAT(tm.created_at, '%Y-%m') = ?";

    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, 's', $monthKey);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $trials = 0;
    $converted = 0;
    $conversionRevenue = 0.0;
    $conversions = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $trials++;

        if (empty($row['first_payment_date']) || empty($row['user_id'])) {
            continue;
        }

        $trialDate = strtotime($row['created_at']);
        $paymentDate = strtotime($row['first_payment_date']);
        $daysToConvert = $trialDate && $paymentDate
            ? (int) round(($paymentDate - $trialDate) / 86400)
            : null;

        if ($daysToConvert === null || $daysToConvert < 0 || $daysToConvert > 90) {
            continue;
        }

        $converted++;
        $amount = (float) ($row['first_payment_amount'] ?? 0);
        $conversionRevenue += $amount;
        $conversions[] = [
            'name' => trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')),
            'trial_date' => date('Y-m-d', $trialDate),
            'first_payment_date' => $row['first_payment_date'],
            'days_to_convert' => $daysToConvert,
            'first_payment_amount' => round($amount, 2),
        ];
    }

    mysqli_stmt_close($stmt);

    return [
        'trials_in_month' => $trials,
        'converted_count' => $converted,
        'conversion_revenue' => round($conversionRevenue, 2),
        'conversion_rate_pct' => $trials > 0 ? round(($converted / $trials) * 100, 1) : 0.0,
        'conversions' => array_slice($conversions, 0, 10),
    ];
}

/**
 * Revenue at risk from today: memberships expiring in the next 30 days without renewal.
 *
 * @return array<string, mixed>
 */
function financialReportCurrentRevenueAtRisk(mysqli $link): array
{
    ensureUserAccountColumns($link);
    $payingUserFilter = financialStatsPayingUserFilter('u');

    $today = date('Y-m-d');
    $windowEnd = date('Y-m-d', strtotime('+30 days'));

    $sql = "SELECT
                u.id AS user_id,
                u.first_name,
                u.last_name,
                am.end_date,
                am.membership_type,
                COALESCE(am.payment_amount, (
                    SELECT ph.payment_amount
                    FROM payment_history ph
                    WHERE ph.user_id = u.id AND ph.payment_status = 'completed'
                    ORDER BY ph.payment_date DESC
                    LIMIT 1
                ), 0) AS expected_amount
            FROM active_memberships am
            JOIN users u ON am.user_id = u.id
            WHERE am.end_date >= ?
              AND am.end_date <= ?
              AND u.role = 'member'
              AND {$payingUserFilter}
              AND NOT EXISTS (
                  SELECT 1
                  FROM payment_history ph
                  WHERE ph.user_id = u.id
                    AND ph.payment_status = 'completed'
                    AND ph.payment_amount > 500
                    AND ph.payment_date >= DATE_SUB(am.end_date, INTERVAL 30 DAY)
              )";

    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, 'ss', $today, $windowEnd);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $members = [];
    $totalAtRisk = 0.0;

    while ($row = mysqli_fetch_assoc($result)) {
        $amount = (float) $row['expected_amount'];
        $totalAtRisk += $amount;
        $members[] = [
            'name' => trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')),
            'end_date' => $row['end_date'],
            'plan' => $row['membership_type'] ?? '',
            'expected_amount' => round($amount, 2),
        ];
    }

    mysqli_stmt_close($stmt);

    return [
        'expiring_count' => count($members),
        'expected_revenue_at_risk' => round($totalAtRisk, 2),
        'window_start' => $today,
        'window_end' => $windowEnd,
        'members' => array_slice($members, 0, 15),
    ];
}

/**
 * Current outstanding: expired memberships with no payment in 45+ days.
 *
 * @return array<string, mixed>
 */
function financialReportCollectionOutstanding(mysqli $link): array
{
    ensureUserAccountColumns($link);
    $payingUserFilter = financialStatsPayingUserFilter('u');

    $sql = "SELECT
                u.id,
                u.first_name,
                u.last_name,
                MAX(am.end_date) AS last_end_date,
                DATEDIFF(CURDATE(), MAX(am.end_date)) AS days_expired,
                COALESCE((
                    SELECT ph.payment_amount
                    FROM payment_history ph
                    WHERE ph.user_id = u.id AND ph.payment_status = 'completed'
                    ORDER BY ph.payment_date DESC
                    LIMIT 1
                ), 0) AS last_payment_amount,
                (SELECT MAX(ph.payment_date)
                 FROM payment_history ph
                 WHERE ph.user_id = u.id AND ph.payment_status = 'completed') AS last_payment_date
            FROM users u
            JOIN active_memberships am ON u.id = am.user_id
            WHERE u.role = 'member'
              AND {$payingUserFilter}
            GROUP BY u.id, u.first_name, u.last_name
            HAVING MAX(am.end_date) < CURDATE()
               AND (
                   (SELECT MAX(ph.payment_date)
                    FROM payment_history ph
                    WHERE ph.user_id = u.id AND ph.payment_status = 'completed') IS NULL
                   OR (SELECT MAX(ph.payment_date)
                       FROM payment_history ph
                       WHERE ph.user_id = u.id AND ph.payment_status = 'completed')
                      < DATE_SUB(CURDATE(), INTERVAL 45 DAY)
               )
            ORDER BY days_expired DESC";

    $result = mysqli_query($link, $sql);
    if (!$result) {
        return [
            'outstanding_count' => 0,
            'outstanding_amount' => 0.0,
            'members' => [],
        ];
    }

    $members = [];
    $total = 0.0;

    while ($row = mysqli_fetch_assoc($result)) {
        $amount = (float) $row['last_payment_amount'];
        $total += $amount;
        $members[] = [
            'name' => trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')),
            'last_end_date' => $row['last_end_date'],
            'days_expired' => (int) $row['days_expired'],
            'last_payment_date' => $row['last_payment_date'] ?? 'Never',
            'last_payment_amount' => round($amount, 2),
        ];
    }

    mysqli_free_result($result);

    return [
        'outstanding_count' => count($members),
        'outstanding_amount' => round($total, 2),
        'members' => array_slice($members, 0, 20),
    ];
}

/**
 * Plan-mix shift between first and last month in the report.
 *
 * @param array<string, mixed> $monthsData
 * @return array<string, mixed>
 */
function financialReportPlanMixShift(array $monthsData): array
{
    $keys = array_keys($monthsData);
    if (count($keys) < 2) {
        return ['available' => false];
    }

    $firstKey = $keys[0];
    $lastKey = $keys[count($keys) - 1];
    $first = $monthsData[$firstKey];
    $last = $monthsData[$lastKey];

    $firstMix = financialReportPlanMixPercentages(
        $first['summary']['by_category'] ?? [],
        (float) ($first['summary']['total_revenue'] ?? 0)
    );
    $lastMix = financialReportPlanMixPercentages(
        $last['summary']['by_category'] ?? [],
        (float) ($last['summary']['total_revenue'] ?? 0)
    );

    $shift = [];
    foreach ($firstMix as $key => $firstStats) {
        $lastPct = $lastMix[$key]['pct_of_revenue'] ?? 0;
        $firstPct = $firstStats['pct_of_revenue'];
        $shift[$key] = [
            'label' => $firstStats['label'],
            'first_month_pct' => $firstPct,
            'last_month_pct' => $lastPct,
            'change_pct_points' => round($lastPct - $firstPct, 1),
        ];
    }

    return [
        'available' => true,
        'first_month' => $first['month_label'] ?? $firstKey,
        'last_month' => $last['month_label'] ?? $lastKey,
        'shift' => $shift,
    ];
}

/**
 * Attach all per-month insights.
 *
 * @param array<string, mixed> $monthData
 * @return array<string, mixed>
 */
function financialReportAttachMonthInsights(mysqli $link, array $monthData): array
{
    $monthKey = $monthData['month_key'];
    $totalRevenue = (float) ($monthData['summary']['total_revenue'] ?? 0);
    $categoryTotals = $monthData['summary']['by_category'] ?? [];

    $monthData['insights'] = [
        'utilization' => financialReportMonthUtilization($link, $monthKey, $totalRevenue),
        'new_vs_returning' => financialReportMonthNewVsReturning($link, $monthKey),
        'plan_mix_pct' => financialReportPlanMixPercentages($categoryTotals, $totalRevenue),
        'revenue_at_risk' => financialReportMonthRevenueAtRisk($link, $monthKey),
        'payment_lag' => financialReportMonthPaymentLag($link, $monthKey),
        'trial_conversion' => financialReportMonthTrialConversion($link, $monthKey),
    ];

    return $monthData;
}
