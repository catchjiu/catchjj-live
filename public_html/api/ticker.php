<?php
/**
 * API Endpoint: Homepage social proof ticker items
 * Returns active, non-expired ticker messages with 30-minute file cache.
 * ?lang=en (default) | ?lang=zh
 */

require_once dirname(__DIR__) . '/db_config.php';

header('Content-Type: application/json');
header('Cache-Control: public, max-age=300');

$lang = (isset($_GET['lang']) && $_GET['lang'] === 'zh') ? 'zh' : 'en';

$cache_dir = dirname(__DIR__) . '/cache';
$cache_file = $cache_dir . '/ticker_cache_' . $lang . '.json';
$cache_ttl = 1800; // 30 minutes

$fallback_en = [
    ['id' => 0, 'message' => 'Free trial class available — book today', 'icon' => '🎯'],
    ['id' => 0, 'message' => '5-star reviewed on Google', 'icon' => '⭐'],
    ['id' => 0, 'message' => 'Kaohsiung\'s premier Jiu Jitsu academy', 'icon' => '🥋'],
];

$fallback_zh = [
    ['id' => 0, 'message' => '免費體驗課開放預約 — 立即預約', 'icon' => '🎯'],
    ['id' => 0, 'message' => 'Google 五星好評', 'icon' => '⭐'],
    ['id' => 0, 'message' => '高雄頂級巴西柔術學院', 'icon' => '🥋'],
];

$fallback = $lang === 'zh' ? $fallback_zh : $fallback_en;

function ticker_json_response(array $items): void
{
    echo json_encode($items, JSON_UNESCAPED_UNICODE);
    exit;
}

function ticker_fix_display(string $msg): string
{
    $msg = str_replace('拿下金！', '拿下金牌！', $msg);
    $msg = str_replace('試聽', '體驗', $msg);
    return $msg;
}

function ticker_pick_message(array $row, string $lang): string
{
    if ($lang === 'zh') {
        $zh = trim((string) ($row['message_zh'] ?? ''));
        if ($zh !== '') {
            return ticker_fix_display($zh);
        }
    }
    return ticker_fix_display((string) ($row['message'] ?? ''));
}

if (file_exists($cache_file) && (time() - filemtime($cache_file)) < $cache_ttl) {
    $cached = file_get_contents($cache_file);
    if ($cached !== false) {
        $decoded = json_decode($cached, true);
        if (is_array($decoded) && !empty($decoded)) {
            foreach ($decoded as &$item) {
                if (isset($item['message'])) {
                    $item['message'] = ticker_fix_display((string) $item['message']);
                }
            }
            unset($item);
            ticker_json_response($decoded);
        }
    }
}

$items = [];

if ($link) {
    $sql = "SELECT id, message, message_zh, icon
            FROM ticker_items
            WHERE is_active = 1
              AND (expires_at IS NULL OR expires_at >= CURDATE())
            ORDER BY sort_order ASC, id ASC";

    try {
        if ($result = mysqli_query($link, $sql)) {
            while ($row = mysqli_fetch_assoc($result)) {
                $text = ticker_pick_message($row, $lang);
                if ($text === '') {
                    continue;
                }
                $items[] = [
                    'id' => (int) $row['id'],
                    'message' => $text,
                    'icon' => $row['icon'] ?: '⭐',
                ];
            }
            mysqli_free_result($result);
        }
    } catch (mysqli_sql_exception $e) {
        error_log('api/ticker.php: ' . $e->getMessage());
    }
}

if (empty($items)) {
    ticker_json_response($fallback);
}

if (!is_dir($cache_dir)) {
    @mkdir($cache_dir, 0755, true);
}

if (is_dir($cache_dir) && is_writable($cache_dir)) {
    @file_put_contents($cache_file, json_encode($items, JSON_UNESCAPED_UNICODE));
}

ticker_json_response($items);
