<?php

require_once __DIR__ . '/env.php';

/**
 * Build a compact summary for Gemini to keep token usage low.
 *
 * @param array<string, mixed> $data
 * @return array<string, mixed>
 */
function buildGeminiDataSummary(array $data): array
{
    return [
        'date' => $data['meta']['today_date'] ?? null,
        'day' => $data['meta']['today_day'] ?? null,
        'classes_today_total' => $data['classes_today_total'] ?? 0,
        'classes_today' => array_map(static function ($class) {
            return [
                'time' => $class['time'],
                'name' => $class['name'],
                'instructor' => $class['instructor'],
                'booked' => $class['booked'],
                'capacity' => $class['capacity'],
                'is_full' => $class['is_full'] ?? false,
                'is_low' => $class['is_low'] ?? false,
            ];
        }, $data['classes_today'] ?? []),
        'bookings' => $data['bookings'] ?? [],
        'members' => [
            'active_count' => $data['members']['active_count'] ?? 0,
            'new_signups' => array_map(static fn($m) => $m['name'] ?? '', $data['members']['new_signups'] ?? []),
            'expiring_soon' => array_map(static function ($m) {
                return ($m['name'] ?? '') . ' (' . ($m['expiry_date'] ?? '') . ')';
            }, $data['members']['expiring_soon'] ?? []),
        ],
        'revenue' => [
            'yesterday' => $data['revenue']['yesterday'] ?? null,
            'week' => $data['revenue']['week'] ?? null,
            'month' => $data['revenue']['month'] ?? null,
            'recently_overdue_count' => count($data['revenue']['recently_overdue'] ?? []),
        ],
        'churn_risk_count' => count($data['churn_risk'] ?? []),
        'churn_risk' => array_slice(array_map(static function ($m) {
            return ($m['name'] ?? '') . ' (' . ($m['days_since_attendance'] ?? 0) . ' days)';
        }, $data['churn_risk'] ?? []), 0, 5),
        'birthdays_count' => count($data['birthdays'] ?? []),
        'birthdays' => array_slice(array_map(static function ($m) {
            return ($m['name'] ?? '') . ' (' . ($m['next_birthday'] ?? '') . ')';
        }, $data['birthdays'] ?? []), 0, 5),
        'low_credit_passes_count' => count($data['low_credit_passes'] ?? []),
        're_engagement_count' => count($data['re_engagement'] ?? []),
        'week' => [
            'start' => $data['meta']['week_start'] ?? null,
            'end' => $data['meta']['week_end'] ?? null,
            'fully_booked_count' => count($data['week']['fully_booked'] ?? []),
            'low_attendance_count' => count($data['week']['low_attendance'] ?? []),
            'low_attendance' => array_slice($data['week']['low_attendance'] ?? [], 0, 5),
            'fully_booked' => array_slice($data['week']['fully_booked'] ?? [], 0, 5),
        ],
    ];
}

/**
 * Local fallback when Gemini is unavailable (quota, outage, etc.).
 *
 * @param array<string, mixed> $data
 * @return array{summary: string, action_items: string[], motivation: string, source: string}
 */
function generateFallbackInsights(array $data, string $lang = 'en'): array
{
    $classesTotal = (int) ($data['classes_today_total'] ?? 0);
    $todayBookings = (int) ($data['bookings']['for_today'] ?? 0);
    $activeMembers = (int) ($data['members']['active_count'] ?? 0);
    $newSignups = count($data['members']['new_signups'] ?? []);
    $expiring = count($data['members']['expiring_soon'] ?? []);
    $overdue = count($data['revenue']['recently_overdue'] ?? []);
    $revenue = $data['revenue']['yesterday'] ?? null;
    $revenueWeek = $data['revenue']['week'] ?? null;
    $revenueMonth = $data['revenue']['month'] ?? null;
    $churnCount = count($data['churn_risk'] ?? []);
    $birthdayCount = count($data['birthdays'] ?? []);
    $lowCreditsCount = count($data['low_credit_passes'] ?? []);
    $reEngagementCount = count($data['re_engagement'] ?? []);

    if ($lang === 'zh') {
        $summary = "早安！今天共有 {$classesTotal} 堂課，已有 {$todayBookings} 筆預約，目前有效會員 {$activeMembers} 位。";
        if ($revenue !== null) {
            $summary .= ' 昨日收入為 $' . number_format((float) $revenue, 2) . '。';
        }
        if ($revenueWeek !== null) {
            $summary .= ' 本週收入 $' . number_format((float) $revenueWeek, 2) . '。';
        }
        if ($revenueMonth !== null) {
            $summary .= ' 本月收入 $' . number_format((float) $revenueMonth, 2) . '。';
        }

        $actionItems = [];
        if ($expiring > 0) {
            $actionItems[] = "有 {$expiring} 位會員將在 7 天內到期，建議主動聯繫。";
        }
        if ($overdue > 0) {
            $actionItems[] = "有 {$overdue} 位會員在過去 2 週內新逾期，需要追蹤付款。";
        }
        if ($churnCount > 0) {
            $actionItems[] = "有 {$churnCount} 位會員超過 14 天未出席且過去有固定訓練，建議關心是否流失。";
        }
        if ($birthdayCount > 0) {
            $actionItems[] = "未來 7 天有 {$birthdayCount} 位會員生日，可以準備祝福。";
        }
        if ($lowCreditsCount > 0) {
            $actionItems[] = "有 {$lowCreditsCount} 位堂票會員剩餘 2 點或以下，可提醒續購。";
        }
        if ($reEngagementCount > 0) {
            $actionItems[] = "有 {$reEngagementCount} 位有效會員超過 2 週未預約，建議重新激活。";
        }
        foreach ($data['classes_today'] ?? [] as $class) {
            if (!empty($class['is_low'])) {
                $name = !empty($class['name_zh']) ? $class['name_zh'] : $class['name'];
                $actionItems[] = "{$name}（{$class['time']}）預約偏低（{$class['booked']}/{$class['capacity']}）。";
            }
        }
        foreach (array_slice($data['week']['low_attendance'] ?? [], 0, 3) as $item) {
            $name = !empty($item['name_zh']) ? $item['name_zh'] : $item['name'];
            $actionItems[] = "本週 {$item['day']} {$name}（{$item['time']}）預約偏低。";
        }
        if ($newSignups > 0) {
            $actionItems[] = "近 24 小時有 {$newSignups} 位新註冊，記得歡迎他們上課。";
        }
        if (empty($actionItems)) {
            $actionItems[] = '目前沒有緊急事項 — 今天繼續保持節奏。';
        }

        return [
            'summary' => $summary,
            'action_items' => array_slice($actionItems, 0, 6),
            'motivation' => '上場墊，持續訓練，進步自然會來。',
            'source' => 'fallback',
        ];
    }

    $summary = "Good morning! You have {$classesTotal} class" . ($classesTotal === 1 ? '' : 'es') .
        " today with {$todayBookings} booking" . ($todayBookings === 1 ? '' : 's') .
        " and {$activeMembers} active members.";

    if ($revenue !== null) {
        $summary .= ' Yesterday\'s revenue was $' . number_format((float) $revenue, 2) . '.';
    }
    if ($revenueWeek !== null) {
        $summary .= ' Week-to-date revenue is $' . number_format((float) $revenueWeek, 2) . '.';
    }
    if ($revenueMonth !== null) {
        $summary .= ' Month-to-date revenue is $' . number_format((float) $revenueMonth, 2) . '.';
    }

    $actionItems = [];

    if ($expiring > 0) {
        $actionItems[] = "{$expiring} membership" . ($expiring === 1 ? '' : 's') . ' expiring in the next 7 days — worth a check-in message.';
    }

    if ($overdue > 0) {
        $actionItems[] = "{$overdue} membership" . ($overdue === 1 ? '' : 's') . ' became overdue in the last 2 weeks — follow up on payment.';
    }

    if ($churnCount > 0) {
        $actionItems[] = "{$churnCount} member" . ($churnCount === 1 ? '' : 's') . ' with 14+ days no attendance but prior regular training — reach out before they churn.';
    }

    if ($birthdayCount > 0) {
        $actionItems[] = "{$birthdayCount} birthday" . ($birthdayCount === 1 ? '' : 's') . ' in the next 7 days — a quick message goes a long way.';
    }

    if ($lowCreditsCount > 0) {
        $actionItems[] = "{$lowCreditsCount} class pass holder" . ($lowCreditsCount === 1 ? '' : 's') . ' with 2 or fewer credits — prompt a renewal.';
    }

    if ($reEngagementCount > 0) {
        $actionItems[] = "{$reEngagementCount} active member" . ($reEngagementCount === 1 ? '' : 's') . ' with no booking in 2+ weeks — time to re-engage.';
    }

    foreach ($data['classes_today'] ?? [] as $class) {
        if (!empty($class['is_low'])) {
            $actionItems[] = "{$class['name']} at {$class['time']} has low attendance ({$class['booked']}/{$class['capacity']}).";
        }
    }

    foreach (array_slice($data['week']['low_attendance'] ?? [], 0, 3) as $item) {
        $actionItems[] = "This week: {$item['name']} on {$item['day']} at {$item['time']} has low attendance.";
    }

    if ($newSignups > 0) {
        $actionItems[] = "{$newSignups} new sign-up" . ($newSignups === 1 ? '' : 's') . ' in the last 24 hours — welcome them to the mats.';
    }

    if (empty($actionItems)) {
        $actionItems[] = 'No urgent issues flagged — keep the momentum going today.';
    }

    return [
        'summary' => $summary,
        'action_items' => array_slice($actionItems, 0, 6),
        'motivation' => 'Consistency on the mats beats intensity every time — show up and grow.',
        'source' => 'fallback',
    ];
}

/**
 * @return array{summary: string, action_items: string[], motivation: string, source?: string}
 */
function parseGeminiInsightsResponse(string $response): array
{
    $decoded = json_decode($response, true);
    $text = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? null;
    if (!$text) {
        throw new RuntimeException('Gemini API returned an empty response.');
    }

    $text = trim($text);
    $text = preg_replace('/^```json\s*|\s*```$/', '', $text) ?? $text;

    $insights = json_decode(trim($text), true);
    if (!is_array($insights)) {
        return [
            'summary' => trim($text),
            'action_items' => [],
            'motivation' => 'Show up, stay consistent, and trust the process on the mats.',
            'source' => 'gemini',
        ];
    }

    return [
        'summary' => (string) ($insights['summary'] ?? 'Good morning! Here is your daily gym brief.'),
        'action_items' => array_values(array_filter(array_map('strval', $insights['action_items'] ?? []))),
        'motivation' => (string) ($insights['motivation'] ?? 'Every roll is a chance to get better.'),
        'source' => 'gemini',
    ];
}

/**
 * @return array{retryDelaySeconds: int}
 */
function parseGeminiRetryDelay(string $response): array
{
    $decoded = json_decode($response, true);
    $delay = 3;

    foreach ($decoded['error']['details'] ?? [] as $detail) {
        if (($detail['@type'] ?? '') === 'type.googleapis.com/google.rpc.RetryInfo') {
            $retryDelay = $detail['retryDelay'] ?? '';
            if (preg_match('/(\d+)/', (string) $retryDelay, $matches)) {
                $delay = max(1, (int) $matches[1]);
            }
        }
    }

    return ['retryDelaySeconds' => $delay];
}

/**
 * @return array{success: bool, response?: string, httpCode?: int, error?: string}
 */
function callGeminiModel(string $apiKey, string $model, array $payload, int $attempt = 1): array
{
    $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent?key=' . urlencode($apiKey);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT => 60,
    ]);

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        return ['success' => false, 'error' => 'Gemini API request failed: ' . $curlError];
    }

    if ($httpCode === 429 && $attempt < 2) {
        $retry = parseGeminiRetryDelay($response);
        sleep($retry['retryDelaySeconds']);
        return callGeminiModel($apiKey, $model, $payload, $attempt + 1);
    }

    if ($httpCode >= 200 && $httpCode < 300) {
        return ['success' => true, 'response' => $response, 'httpCode' => $httpCode];
    }

    return [
        'success' => false,
        'httpCode' => $httpCode,
        'error' => 'Gemini API returned HTTP ' . $httpCode . ' for model ' . $model . ': ' . $response,
    ];
}

/**
 * Generate AI insights from collected gym data using Gemini.
 *
 * @param array<string, mixed> $data
 * @return array{summary: string, action_items: string[], motivation: string, source: string}
 */
function generateBriefInsights(array $data, string $lang = 'en'): array
{
    $apiKey = dailyBriefEnv('GEMINI_API_KEY');
    if (!$apiKey) {
        error_log('[Daily Brief] GEMINI_API_KEY missing — using fallback insights.');
        return generateFallbackInsights($data, $lang);
    }

    if ($lang === 'zh') {
        $systemPrompt = '你是一位柔術館主的助理。你會檢視每日道館數據，提供簡潔、友善且實用的晨間簡報。直接且有用，標記需要注意的事項。語氣溫暖但專業。請用繁體中文回覆。';
        $languageInstruction = 'Respond entirely in Traditional Chinese (繁體中文).';
    } else {
        $systemPrompt = 'You are an assistant for a jiu jitsu gym owner. You review daily gym data and provide a concise, friendly, and practical morning brief. Be direct and helpful. Flag anything that needs attention. Keep the tone warm but professional.';
        $languageInstruction = 'Respond entirely in English.';
    }

    $summaryData = buildGeminiDataSummary($data);
    $userPrompt = "Review this gym data and respond with ONLY valid JSON (no markdown fences) using this exact structure:
{
  \"summary\": \"2-3 sentence good morning summary of how the gym is doing\",
  \"action_items\": [\"action item 1\", \"action item 2\"],
  \"motivation\": \"single motivational jiu jitsu themed sentence\"
}

{$languageInstruction}

Gym data:
" . json_encode($summaryData, JSON_UNESCAPED_UNICODE);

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
            'temperature' => 0.7,
            'maxOutputTokens' => 512,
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
            error_log('[Daily Brief] Gemini model used: ' . $model);
            $insights = parseGeminiInsightsResponse($result['response']);
            $insights['source'] = 'gemini';
            return $insights;
        }

        $errors[] = $result['error'] ?? ('Unknown error for model ' . $model);
        error_log('[Daily Brief] Gemini attempt failed for ' . $model . ': ' . end($errors));
    }

    error_log('[Daily Brief] All Gemini models failed — using fallback insights. Errors: ' . implode(' | ', $errors));
    return generateFallbackInsights($data, $lang);
}
