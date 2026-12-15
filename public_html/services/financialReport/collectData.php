<?php

require_once __DIR__ . '/insights.php';
require_once __DIR__ . '/../../includes/user_account_helpers.php';

/**
 * Classify membership duration into billing period buckets.
 */
function financialReportClassifyDuration(?int $durationDays): string
{
    if (!$durationDays || $durationDays < 1) {
        return 'monthly';
    }
    if ($durationDays >= 330) {
        return '12-month';
    }
    if ($durationDays >= 150) {
        return '6-month';
    }
    if ($durationDays >= 75) {
        return '3-month';
    }

    return 'monthly';
}

/**
 * Number of months represented by a plan duration (for monthly equivalent).
 */
function financialReportMonthsInPlan(?int $durationDays): int
{
    if (!$durationDays || $durationDays < 1) {
        return 1;
    }
    if ($durationDays >= 330) {
        return 12;
    }
    if ($durationDays >= 150) {
        return 6;
    }
    if ($durationDays >= 75) {
        return 3;
    }

    return 1;
}

/**
 * Build the list of Y-m month keys ending with the current month.
 *
 * @return string[]
 */
function financialReportMonthKeys(int $months): array
{
    $months = max(1, min(12, $months));
    $keys = [];

    for ($i = $months - 1; $i >= 0; $i--) {
        $keys[] = date('Y-m', strtotime('-' . $i . ' months'));
    }

    return $keys;
}

/**
 * Resolve plan duration from membership_plans or membership dates.
 */
function financialReportResolveDurationDays(?int $planDuration, ?string $startDate, ?string $endDate): int
{
    if ($planDuration && $planDuration > 0) {
        return (int) $planDuration;
    }

    if ($startDate && $endDate) {
        $start = strtotime($startDate);
        $end = strtotime($endDate);
        if ($start && $end && $end >= $start) {
            return max(1, (int) round(($end - $start) / 86400));
        }
    }

    return 30;
}

/**
 * Fetch payment rows and summary for a single month.
 *
 * @return array<string, mixed>
 */
function financialReportFetchMonth(mysqli $link, string $monthKey): array
{
    ensureUserAccountColumns($link);
    $payingUserFilter = financialStatsPayingUserFilter('u');

    $sql = "SELECT
                ph.id,
                ph.payment_amount,
                ph.payment_date,
                ph.payment_method,
                ph.notes,
                u.first_name,
                u.last_name,
                u.member_type,
                am.membership_type,
                am.start_date,
                am.end_date,
                COALESCE(
                    (SELECT mp.duration_days
                     FROM membership_plans mp
                     WHERE mp.plan_name = am.membership_type
                     ORDER BY ABS(mp.duration_days - GREATEST(1, DATEDIFF(am.end_date, am.start_date)))
                     LIMIT 1),
                    (SELECT MIN(mp.duration_days)
                     FROM membership_plans mp
                     WHERE mp.plan_name = am.membership_type)
                ) AS plan_duration_days
            FROM payment_history ph
            JOIN users u ON ph.user_id = u.id
            LEFT JOIN active_memberships am ON ph.membership_id = am.id
            WHERE DATE_FORMAT(ph.payment_date, '%Y-%m') = ?
              AND ph.payment_status = 'completed'
              AND ph.payment_amount > 500
              AND {$payingUserFilter}
            ORDER BY ph.payment_date ASC, u.last_name ASC, u.first_name ASC";

    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        throw new RuntimeException('Failed to prepare month query: ' . mysqli_error($link));
    }

    mysqli_stmt_bind_param($stmt, 's', $monthKey);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $payments = [];
    $categoryTotals = [
        'monthly' => ['count' => 0, 'total_paid' => 0.0, 'total_monthly_equiv' => 0.0],
        '3-month' => ['count' => 0, 'total_paid' => 0.0, 'total_monthly_equiv' => 0.0],
        '6-month' => ['count' => 0, 'total_paid' => 0.0, 'total_monthly_equiv' => 0.0],
        '12-month' => ['count' => 0, 'total_paid' => 0.0, 'total_monthly_equiv' => 0.0],
    ];

    while ($row = mysqli_fetch_assoc($result)) {
        $durationDays = financialReportResolveDurationDays(
            isset($row['plan_duration_days']) ? (int) $row['plan_duration_days'] : null,
            $row['start_date'] ?? null,
            $row['end_date'] ?? null
        );
        $category = financialReportClassifyDuration($durationDays);
        $monthsInPlan = financialReportMonthsInPlan($durationDays);
        $amount = (float) $row['payment_amount'];
        $monthlyEquivalent = round($amount / $monthsInPlan, 2);

        $payment = [
            'payment_date' => $row['payment_date'],
            'member_name' => trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')),
            'member_type' => $row['member_type'] ?? '',
            'membership_type' => $row['membership_type'] ?? '',
            'duration_category' => $category,
            'duration_days' => $durationDays,
            'payment_amount' => $amount,
            'monthly_equivalent' => $monthlyEquivalent,
            'payment_method' => $row['payment_method'] ?? '',
            'notes' => $row['notes'] ?? '',
        ];

        $payments[] = $payment;

        if (isset($categoryTotals[$category])) {
            $categoryTotals[$category]['count']++;
            $categoryTotals[$category]['total_paid'] += $amount;
            $categoryTotals[$category]['total_monthly_equiv'] += $monthlyEquivalent;
        }
    }

    mysqli_stmt_close($stmt);

    foreach ($categoryTotals as $key => $stats) {
        $categoryTotals[$key]['avg_monthly_equiv'] = $stats['count'] > 0
            ? round($stats['total_monthly_equiv'] / $stats['count'], 2)
            : 0.0;
    }

    $totalRevenue = array_sum(array_column($payments, 'payment_amount'));
    $totalMonthlyEquivalent = array_sum(array_column($payments, 'monthly_equivalent'));

    return [
        'month_key' => $monthKey,
        'month_label' => date('F Y', strtotime($monthKey . '-01')),
        'payments' => $payments,
        'summary' => [
            'payment_count' => count($payments),
            'total_revenue' => round($totalRevenue, 2),
            'total_monthly_equivalent' => round($totalMonthlyEquivalent, 2),
            'by_category' => $categoryTotals,
        ],
    ];
}

/**
 * Collect financial report data for the requested number of months.
 *
 * @return array<string, mixed>
 */
function collectFinancialReportData(mysqli $link, int $months): array
{
    $monthKeys = financialReportMonthKeys($months);
    $monthsData = [];

    foreach ($monthKeys as $monthKey) {
        $monthsData[$monthKey] = financialReportAttachMonthInsights(
            $link,
            financialReportFetchMonth($link, $monthKey)
        );
    }

    return [
        'meta' => [
            'generated_at' => date('Y-m-d H:i:s'),
            'months_requested' => $months,
            'month_keys' => $monthKeys,
            'period_label' => count($monthKeys) === 1
                ? $monthsData[$monthKeys[0]]['month_label']
                : $monthsData[$monthKeys[0]]['month_label'] . ' – ' . $monthsData[$monthKeys[count($monthKeys) - 1]]['month_label'],
        ],
        'months' => $monthsData,
        'insights' => [
            'plan_mix_shift' => financialReportPlanMixShift($monthsData),
            'collection_outstanding' => financialReportCollectionOutstanding($link),
            'revenue_at_risk_current' => financialReportCurrentRevenueAtRisk($link),
        ],
    ];
}

/**
 * Compact summary for Gemini analysis.
 *
 * @param array<string, mixed> $data
 * @return array<string, mixed>
 */
function financialReportBuildAnalysisSummary(array $data): array
{
    $monthSummaries = [];

    foreach ($data['months'] as $monthKey => $month) {
        $cats = [];
        foreach ($month['summary']['by_category'] as $cat => $stats) {
            if ($stats['count'] > 0) {
                $cats[$cat] = [
                    'count' => $stats['count'],
                    'total_paid' => $stats['total_paid'],
                    'avg_monthly_equiv' => $stats['avg_monthly_equiv'],
                ];
            }
        }

        $insights = $month['insights'] ?? [];

        $monthSummaries[] = [
            'month' => $month['month_label'],
            'month_key' => $monthKey,
            'payment_count' => $month['summary']['payment_count'],
            'total_revenue' => $month['summary']['total_revenue'],
            'total_monthly_equivalent' => $month['summary']['total_monthly_equivalent'],
            'by_plan_type' => $cats,
            'utilization' => $insights['utilization'] ?? null,
            'new_vs_returning' => $insights['new_vs_returning'] ?? null,
            'plan_mix_pct' => $insights['plan_mix_pct'] ?? null,
            'revenue_at_risk' => [
                'expiring_count' => $insights['revenue_at_risk']['expiring_count'] ?? 0,
                'expected_revenue_at_risk' => $insights['revenue_at_risk']['expected_revenue_at_risk'] ?? 0,
            ],
            'payment_lag' => [
                'avg_payment_lag_days' => $insights['payment_lag']['avg_payment_lag_days'] ?? 0,
                'late_over_7_days' => $insights['payment_lag']['late_over_7_days'] ?? 0,
            ],
            'trial_conversion' => [
                'trials_in_month' => $insights['trial_conversion']['trials_in_month'] ?? 0,
                'converted_count' => $insights['trial_conversion']['converted_count'] ?? 0,
                'conversion_revenue' => $insights['trial_conversion']['conversion_revenue'] ?? 0,
                'conversion_rate_pct' => $insights['trial_conversion']['conversion_rate_pct'] ?? 0,
            ],
        ];
    }

    $periodInsights = $data['insights'] ?? [];

    return [
        'period' => $data['meta']['period_label'] ?? '',
        'months' => $monthSummaries,
        'plan_mix_shift' => $periodInsights['plan_mix_shift'] ?? null,
        'collection_outstanding' => [
            'outstanding_count' => $periodInsights['collection_outstanding']['outstanding_count'] ?? 0,
            'outstanding_amount' => $periodInsights['collection_outstanding']['outstanding_amount'] ?? 0,
        ],
        'revenue_at_risk_current' => [
            'expiring_count' => $periodInsights['revenue_at_risk_current']['expiring_count'] ?? 0,
            'expected_revenue_at_risk' => $periodInsights['revenue_at_risk_current']['expected_revenue_at_risk'] ?? 0,
        ],
    ];
}
