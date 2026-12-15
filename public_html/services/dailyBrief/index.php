<?php

require_once __DIR__ . '/collectData.php';
require_once __DIR__ . '/geminiInsights.php';
require_once __DIR__ . '/buildEmail.php';
require_once __DIR__ . '/sendEmail.php';
require_once __DIR__ . '/translations.php';

/**
 * Run the full daily brief pipeline.
 *
 * @return array{success: bool, message: string, timestamp: string, data?: array<string, mixed>}
 */
function runDailyBrief(mysqli $link): array
{
    $timestamp = date('Y-m-d H:i:s');

    try {
        echo "[Daily Brief] Starting...\n";
        error_log('[Daily Brief] Starting at ' . $timestamp);

        $data = collectDailyData($link);
        echo "[Daily Brief] Data collected\n";
        error_log('[Daily Brief] Data collected');

        $insightsEn = generateBriefInsights($data, 'en');
        $insightsZh = generateBriefInsights($data, 'zh');
        echo "[Daily Brief] Insights generated (en: {$insightsEn['source']}, zh: {$insightsZh['source']})\n";
        error_log('[Daily Brief] Insights generated (en: ' . $insightsEn['source'] . ', zh: ' . $insightsZh['source'] . ')');

        $htmlEn = buildEmailHTML($data, $insightsEn, 'en');
        $htmlZh = buildEmailHTML($data, $insightsZh, 'zh');
        echo "[Daily Brief] Email HTML built\n";
        error_log('[Daily Brief] Email HTML built');

        $subjectDateEn = dailyBriefFormatWeekdayDate(
            $data['meta']['today_day'] ?? date('l'),
            $data['meta']['today_date'] ?? date('Y-m-d'),
            'en'
        );
        $subjectDateZh = dailyBriefFormatWeekdayDate(
            $data['meta']['today_day'] ?? date('l'),
            $data['meta']['today_date'] ?? date('Y-m-d'),
            'zh'
        );

        $sentTo = sendDailyBriefEmails($htmlEn, $htmlZh, $subjectDateEn, $subjectDateZh);
        echo "[Daily Brief] Emails sent successfully at {$timestamp}\n";
        error_log('[Daily Brief] Emails sent successfully at ' . $timestamp);

        return [
            'success' => true,
            'message' => 'Daily brief sent successfully.',
            'timestamp' => $timestamp,
            'data' => [
                'classes_today' => $data['classes_today_total'],
                'active_members' => $data['members']['active_count'],
                'action_items_en' => count($insightsEn['action_items']),
                'action_items_zh' => count($insightsZh['action_items']),
                'insights_source_en' => $insightsEn['source'] ?? 'unknown',
                'insights_source_zh' => $insightsZh['source'] ?? 'unknown',
                'sent_to' => $sentTo,
            ],
        ];
    } catch (Throwable $e) {
        $errorMessage = '[Daily Brief] Error at ' . $timestamp . ': ' . $e->getMessage();
        echo $errorMessage . "\n";
        error_log($errorMessage);

        return [
            'success' => false,
            'message' => $e->getMessage(),
            'timestamp' => $timestamp,
        ];
    }
}
