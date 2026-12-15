<?php
/**
 * Shared helpers for digital signage (july.php display + signage_admin.php).
 */

function signage_default_settings()
{
    return [
        'signage_enabled'       => '1',
        'page_title'            => 'Catch Jiu-Jitsu — Digital Signage',
        'ticker_label'          => 'CATCH JJ',
        'ticker_speed_sec'      => '40',
        'slide_duration_sec'    => '12',
        'logo_url'              => '/logo.png',
        'color_gold'            => '#d4af37',
        'color_gold_soft'       => '#e8c97e',
        'color_crimson'         => '#e11d48',
        'color_background'      => '#04040a',
        'show_slide_schedule'   => '1',
        'show_slide_competitions' => '1',
        'show_slide_social'     => '1',
        'show_slide_weather'    => '1',
        'summer_tip_en'         => 'Stay hydrated! Drink water before, during & after class.',
        'summer_tip_zh'         => '記得補充水分！課前、中、後都要喝水。',
        'tip_icon'              => '🥤',
        'tip_title_en'          => 'Summer Training Tip',
        'tip_title_zh'          => '夏日訓練提醒',
        'comp_cta_icon'         => '🥋',
        'comp_cta_title_en'     => 'Ready to compete?',
        'comp_cta_title_zh'     => '準備好比賽了嗎？',
        'comp_cta_sub_en'       => 'Speak to your coach or visit the front desk',
        'comp_cta_sub_zh'       => '向教練或前台詢問',
        'social_label_en'       => 'Follow Us',
        'social_label_zh'       => '追蹤我們',
        'social_title_en'       => 'Scan & Connect',
        'social_footer_en'      => 'Scan to follow · tag your training photos & videos',
        'social_footer_zh'      => '掃描追蹤 · 分享你的訓練照片與影片',
        'instagram_url'         => 'https://www.instagram.com/catchjiujitsu',
        'instagram_handle'      => '@catchjiujitsu',
        'facebook_url'          => 'https://www.facebook.com/catchjiujitsu',
        'facebook_handle'       => '@catchjiujitsu',
        'weather_lat'           => '22.6273',
        'weather_lon'           => '120.3014',
    ];
}

function signage_icon_options()
{
    return ['⭐', '🎯', '🥋', '📅', '🏆', '💪', '🔥', '📣', '🎉', '✅', 'ℹ️', '🥤', '🚨', '💬', '🏅', '👋', '🎽', '🗓️', '📸', '👍', '⛅'];
}

function signage_color_presets()
{
    return [
        'classic_gold' => [
            'label'           => 'Classic Gold',
            'color_gold'      => '#d4af37',
            'color_gold_soft' => '#e8c97e',
            'color_crimson'   => '#e11d48',
            'color_background'=> '#04040a',
        ],
        'crimson_night' => [
            'label'           => 'Crimson Night',
            'color_gold'      => '#fbbf24',
            'color_gold_soft' => '#fde68a',
            'color_crimson'   => '#f43f5e',
            'color_background'=> '#0a0406',
        ],
        'ocean_blue' => [
            'label'           => 'Ocean Blue',
            'color_gold'      => '#38bdf8',
            'color_gold_soft' => '#7dd3fc',
            'color_crimson'   => '#6366f1',
            'color_background'=> '#030712',
        ],
    ];
}

function signage_ensure_tables($link)
{
    if (!$link) {
        return;
    }
    mysqli_query($link, "CREATE TABLE IF NOT EXISTS signage_announcements (
        id         INT AUTO_INCREMENT PRIMARY KEY,
        message    TEXT        NOT NULL,
        message_zh TEXT,
        icon       VARCHAR(20) NOT NULL DEFAULT '⭐',
        is_active  TINYINT(1)  NOT NULL DEFAULT 1,
        sort_order INT         NOT NULL DEFAULT 0,
        created_at TIMESTAMP   DEFAULT CURRENT_TIMESTAMP
    ) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    mysqli_query($link, "CREATE TABLE IF NOT EXISTS signage_settings (
        setting_key   VARCHAR(100) PRIMARY KEY,
        setting_value TEXT,
        updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function signage_seed_defaults($link)
{
    if (!$link) {
        return;
    }
    foreach (signage_default_settings() as $key => $value) {
        $ek = mysqli_real_escape_string($link, $key);
        $ev = mysqli_real_escape_string($link, $value);
        mysqli_query($link, "INSERT IGNORE INTO signage_settings (setting_key, setting_value) VALUES ('$ek', '$ev')");
    }
}

function signage_get_settings($link)
{
    $settings = signage_default_settings();
    $res = mysqli_query($link, "SELECT setting_key, setting_value FROM signage_settings");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        mysqli_free_result($res);
    }
    return $settings;
}

function signage_save_settings($link, array $fields, array $values)
{
    $stmt = mysqli_prepare($link, "INSERT INTO signage_settings (setting_key, setting_value) VALUES (?, ?)
                                   ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    if (!$stmt) {
        return;
    }
    foreach ($fields as $field) {
        $val = $values[$field] ?? '';
        mysqli_stmt_bind_param($stmt, 'ss', $field, $val);
        mysqli_stmt_execute($stmt);
    }
    mysqli_stmt_close($stmt);
}

function signage_sanitize_hex_color($color, $fallback)
{
    $color = trim($color);
    if (preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
        return strtolower($color);
    }
    return $fallback;
}

function signage_fetch_announcements($link, $activeOnly = false)
{
    $sql = "SELECT * FROM signage_announcements";
    if ($activeOnly) {
        $sql .= " WHERE is_active = 1";
    }
    $sql .= " ORDER BY sort_order ASC, id ASC";

    $items = [];
    $res = mysqli_query($link, $sql);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $items[] = $row;
        }
        mysqli_free_result($res);
    }
    return $items;
}

function signage_fallback_announcements()
{
    return [
        ['icon' => '🎯', 'message' => 'Free trial class available — book today', 'message_zh' => '免費試聽課開放預約，立即預約'],
        ['icon' => '🥋', 'message' => "Kaohsiung's premier Jiu-Jitsu academy", 'message_zh' => '高雄頂級巴西柔術學院'],
        ['icon' => '⭐', 'message' => '5-star reviewed on Google', 'message_zh' => 'Google 五星好評'],
        ['icon' => '📅', 'message' => 'Classes for all ages and levels', 'message_zh' => '適合各年齡層與程度的課程'],
    ];
}
