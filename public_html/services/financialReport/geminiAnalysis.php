<?php

require_once __DIR__ . '/../dailyBrief/env.php';
require_once __DIR__ . '/../dailyBrief/geminiInsights.php';
require_once __DIR__ . '/collectData.php';

/**
 * Build a plain-text fallback analysis when Gemini is unavailable.
 *
 * @param array<string, mixed> $data
 */
function generateFinancialReportFallbackAnalysis(array $data): string
{
    $summary = financialReportBuildAnalysisSummary($data);
    $lines = [];
    $lines[] = 'CATCH JIU JITSU — FINANCIAL REPORT ANALYSIS';
    $lines[] = 'Period: ' . ($summary['period'] ?? '');
    $lines[] = 'Generated: ' . ($data['meta']['generated_at'] ?? date('Y-m-d H:i:s'));
    $lines[] = '';
    $lines[] = 'MONTHLY OVERVIEW';
    $lines[] = str_repeat('-', 40);

    $revenues = [];
    foreach ($summary['months'] as $month) {
        $revenues[$month['month_key']] = (float) $month['total_revenue'];
        $lines[] = $month['month'] . ':';
        $lines[] = '  Members paid (> $500): ' . $month['payment_count'];
        $lines[] = '  Total revenue: $' . number_format((float) $month['total_revenue'], 2);
        $lines[] = '  Monthly equivalent revenue: $' . number_format((float) $month['total_monthly_equivalent'], 2);

        foreach ($month['by_plan_type'] as $planType => $stats) {
            $lines[] = '  ' . ucfirst($planType) . ': ' . $stats['count'] . ' members, avg monthly $' . number_format((float) $stats['avg_monthly_equiv'], 2);
        }
        $lines[] = '';
    }

    if (count($revenues) > 1) {
        $maxMonth = array_search(max($revenues), $revenues, true);
        $minMonth = array_search(min($revenues), $revenues, true);
        $keys = array_keys($revenues);
        $first = $revenues[$keys[0]];
        $last = $revenues[$keys[count($keys) - 1]];
        $change = $first > 0 ? round((($last - $first) / $first) * 100, 1) : 0;

        $lines[] = 'TRENDS';
        $lines[] = str_repeat('-', 40);
        $lines[] = 'Strongest month: ' . date('F Y', strtotime($maxMonth . '-01')) . ' ($' . number_format($revenues[$maxMonth], 2) . ')';
        $lines[] = 'Weakest month: ' . date('F Y', strtotime($minMonth . '-01')) . ' ($' . number_format($revenues[$minMonth], 2) . ')';
        $lines[] = 'Period change (first → last month): ' . ($change >= 0 ? '+' : '') . $change . '%';
        $lines[] = '';
    }

    $shift = $summary['plan_mix_shift'] ?? [];
    if (!empty($shift['available'])) {
        $lines[] = 'PLAN MIX SHIFT';
        $lines[] = str_repeat('-', 40);
        $lines[] = ($shift['first_month'] ?? '') . ' → ' . ($shift['last_month'] ?? '');
        foreach ($shift['shift'] ?? [] as $item) {
            $delta = $item['change_pct_points'] ?? 0;
            $lines[] = ($item['label'] ?? '') . ': ' . ($item['first_month_pct'] ?? 0) . '% → ' . ($item['last_month_pct'] ?? 0) . '% (' . ($delta >= 0 ? '+' : '') . $delta . ' pts)';
        }
        $lines[] = '';
    }

    $outstanding = $summary['collection_outstanding'] ?? [];
    $lines[] = 'COLLECTION OUTSTANDING';
    $lines[] = str_repeat('-', 40);
    $lines[] = 'Expired members (no payment 45+ days): ' . ($outstanding['outstanding_count'] ?? 0);
    $lines[] = 'Est. outstanding amount: $' . number_format((float) ($outstanding['outstanding_amount'] ?? 0), 2);
    $lines[] = '';

    $currentRisk = $summary['revenue_at_risk_current'] ?? [];
    $lines[] = 'CURRENT REVENUE AT RISK';
    $lines[] = str_repeat('-', 40);
    $lines[] = 'Expiring in next 30 days without renewal: ' . ($currentRisk['expiring_count'] ?? 0) . ' members';
    $lines[] = 'Expected revenue at risk: $' . number_format((float) ($currentRisk['expected_revenue_at_risk'] ?? 0), 2);
    $lines[] = '';

    $lines[] = 'ADVANCED MONTHLY INSIGHTS';
    $lines[] = str_repeat('-', 40);
    foreach ($summary['months'] as $month) {
        $lines[] = $month['month'] . ':';
        if (!empty($month['utilization'])) {
            $u = $month['utilization'];
            $lines[] = '  Revenue/active member: $' . number_format((float) ($u['revenue_per_active_member'] ?? 0), 2);
            $lines[] = '  Revenue/attendee: $' . number_format((float) ($u['revenue_per_attendee'] ?? 0), 2);
            $lines[] = '  Low-attendance payers: ' . ($u['low_attendance_payers'] ?? 0) . ' (' . ($u['low_attendance_payer_pct'] ?? 0) . '%)';
        }
        if (!empty($month['new_vs_returning'])) {
            $n = $month['new_vs_returning'];
            $lines[] = '  New vs returning: ' . ($n['new_revenue_pct'] ?? 0) . '% new / ' . ($n['returning_revenue_pct'] ?? 0) . '% returning';
        }
        if (!empty($month['revenue_at_risk'])) {
            $lines[] = '  Revenue at risk (month-end): $' . number_format((float) ($month['revenue_at_risk']['expected_revenue_at_risk'] ?? 0), 2);
        }
        if (!empty($month['payment_lag'])) {
            $lines[] = '  Avg payment lag: ' . ($month['payment_lag']['avg_payment_lag_days'] ?? 0) . ' days, late (>7d): ' . ($month['payment_lag']['late_over_7_days'] ?? 0);
        }
        if (!empty($month['trial_conversion'])) {
            $t = $month['trial_conversion'];
            $lines[] = '  Trial conversion: ' . ($t['converted_count'] ?? 0) . '/' . ($t['trials_in_month'] ?? 0) . ' (' . ($t['conversion_rate_pct'] ?? 0) . '%), revenue $' . number_format((float) ($t['conversion_revenue'] ?? 0), 2);
        }
        $lines[] = '';
    }

    return implode("\n", $lines);
}

/**
 * Extract plain text from a Gemini generateContent response.
 */
function financialReportParseGeminiText(string $response): string
{
    $decoded = json_decode($response, true);
    $text = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? null;
    if (!$text || trim($text) === '') {
        throw new RuntimeException('Gemini API returned an empty analysis.');
    }

    return trim($text);
}

/**
 * Generate AI financial analysis using Gemini.
 *
 * @param array<string, mixed> $data
 * @return array{text: string, source: string}
 */
function generateFinancialReportAnalysis(array $data): array
{
    $apiKey = dailyBriefEnv('GEMINI_API_KEY');
    if (!$apiKey) {
        error_log('[Financial Report] GEMINI_API_KEY missing — using fallback analysis.');
        return [
            'text' => generateFinancialReportFallbackAnalysis($data),
            'source' => 'fallback',
        ];
    }

    $summary = financialReportBuildAnalysisSummary($data);
    $systemPrompt = 'You are a financial analyst assistant for Catch Jiu Jitsu, a martial arts gym in Taiwan. '
        . 'You review membership payment data and write clear, practical financial reports for the gym owner. '
        . 'Be direct, specific with dollar amounts, and highlight actionable observations.';

    $userPrompt = "Write a detailed plain-text financial analysis email for the gym owner.\n\n"
        . "Requirements — cover ALL of these areas:\n"
        . "1. MONTHLY OVERVIEW: Compare each month, strongest/weakest months, trends\n"
        . "2. PLAN MIX: Monthly vs 3/6/12-month contributions and plan-mix shift over the period\n"
        . "3. REVENUE AT RISK: Upcoming expirations without renewal payment (current + per month)\n"
        . "4. UTILIZATION: Revenue per active member vs per attendee; flag low-attendance payers\n"
        . "5. NEW VS RETURNING: Quality of growth — is revenue from new signups or renewals?\n"
        . "6. COLLECTION: Payment lag trends and outstanding expired members\n"
        . "7. TRIAL CONVERSION: Trial-to-paid rate and revenue from conversions each month\n"
        . "8. End with 3-5 actionable recommendations prioritized by impact\n"
        . "- Use clear section headers in ALL CAPS\n"
        . "- Do NOT use markdown formatting\n"
        . "- Keep it professional but conversational\n\n"
        . "Financial data (JSON):\n"
        . json_encode($summary, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

    $payload = [
        'system_instruction' => [
            'parts' => [
                ['text' => $systemPrompt],
            ],
        ],
        'contents' => [
            [
                'role' => 'user',
                'parts' => [
                    ['text' => $userPrompt],
                ],
            ],
        ],
        'generationConfig' => [
            'temperature' => 0.6,
            'maxOutputTokens' => 3072,
        ],
    ];

    $configuredModel = dailyBriefEnv('GEMINI_MODEL', 'gemini-3.1-flash-lite');
    $models = array_values(array_filter(array_unique([
        $configuredModel,
        'gemini-3.1-flash-lite',
        'gemini-3.1-flash-lite-preview',
    ])));

    $errors = [];
    foreach ($models as $model) {
        $result = callGeminiModel($apiKey, $model, $payload);
        if ($result['success']) {
            error_log('[Financial Report] Gemini model used: ' . $model);
            return [
                'text' => financialReportParseGeminiText($result['response']),
                'source' => 'gemini',
            ];
        }

        $errors[] = $result['error'] ?? ('Unknown error for model ' . $model);
        error_log('[Financial Report] Gemini attempt failed for ' . $model . ': ' . end($errors));
    }

    error_log('[Financial Report] All Gemini models failed — using fallback. Errors: ' . implode(' | ', $errors));

    return [
        'text' => generateFinancialReportFallbackAnalysis($data),
        'source' => 'fallback',
    ];
}
