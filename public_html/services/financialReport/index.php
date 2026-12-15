<?php

require_once __DIR__ . '/collectData.php';
require_once __DIR__ . '/buildSpreadsheet.php';
require_once __DIR__ . '/geminiAnalysis.php';
require_once __DIR__ . '/sendEmail.php';

/**
 * Resolve recipient email for the financial report.
 */
function financialReportResolveRecipient(mysqli $link, int $userId, ?string $overrideEmail = null): array
{
    if ($overrideEmail && filter_var($overrideEmail, FILTER_VALIDATE_EMAIL)) {
        return [
            'email' => $overrideEmail,
            'name' => 'Admin',
        ];
    }

    $sql = 'SELECT email, first_name, last_name FROM users WHERE id = ? LIMIT 1';
    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        throw new RuntimeException('Failed to resolve recipient: ' . mysqli_error($link));
    }

    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$user || empty($user['email'])) {
        return [
            'email' => 'info@catchjiujitsu.com',
            'name' => 'Admin',
        ];
    }

    return [
        'email' => $user['email'],
        'name' => trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?: 'Admin',
    ];
}

/**
 * Run the full financial report pipeline.
 *
 * @return array{success: bool, message: string, timestamp: string, data?: array<string, mixed>}
 */
function runFinancialReport(mysqli $link, int $months, int $userId, ?string $recipientEmail = null): array
{
    $timestamp = date('Y-m-d H:i:s');
    $allowedMonths = [1, 3, 6, 12];

    if (!in_array($months, $allowedMonths, true)) {
        return [
            'success' => false,
            'message' => 'Invalid report duration. Choose 1, 3, 6, or 12 months.',
            'timestamp' => $timestamp,
        ];
    }

    try {
        error_log('[Financial Report] Starting ' . $months . '-month report at ' . $timestamp);

        $data = collectFinancialReportData($link, $months);
        error_log('[Financial Report] Data collected for ' . count($data['months']) . ' months');

        $xlsxBinary = buildFinancialReportXlsx($data);
        error_log('[Financial Report] Spreadsheet built (' . strlen($xlsxBinary) . ' bytes)');

        $analysis = generateFinancialReportAnalysis($data);
        error_log('[Financial Report] Analysis generated (source: ' . $analysis['source'] . ')');

        $recipient = financialReportResolveRecipient($link, $userId, $recipientEmail);
        sendFinancialReportEmail(
            $recipient['email'],
            $recipient['name'],
            $data,
            $analysis['text'],
            $xlsxBinary,
            $analysis['source']
        );

        error_log('[Financial Report] Email sent to ' . $recipient['email']);

        $totalPayments = 0;
        $totalRevenue = 0.0;
        foreach ($data['months'] as $month) {
            $totalPayments += $month['summary']['payment_count'];
            $totalRevenue += $month['summary']['total_revenue'];
        }

        return [
            'success' => true,
            'message' => 'Financial report sent to ' . $recipient['email'] . '.',
            'timestamp' => $timestamp,
            'data' => [
                'months' => count($data['months']),
                'period' => $data['meta']['period_label'],
                'total_payments' => $totalPayments,
                'total_revenue' => round($totalRevenue, 2),
                'analysis_source' => $analysis['source'],
                'sent_to' => $recipient['email'],
            ],
        ];
    } catch (Throwable $e) {
        $errorMessage = '[Financial Report] Error at ' . $timestamp . ': ' . $e->getMessage();
        error_log($errorMessage);

        return [
            'success' => false,
            'message' => $e->getMessage(),
            'timestamp' => $timestamp,
        ];
    }
}
