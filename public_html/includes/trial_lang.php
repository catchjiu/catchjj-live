<?php
declare(strict_types=1);

require_once __DIR__ . '/../session_manager.php';
require_once __DIR__ . '/trial_db.php';
require_once __DIR__ . '/trial_time.php';

function trial_normalize_lang(?string $lang): string
{
    return $lang === 'zh' ? 'zh' : 'en';
}

function trial_request_lang(): ?string
{
    $raw = strtolower(trim((string) ($_GET['lang'] ?? $_POST['lang'] ?? '')));
    if ($raw === 'en' || $raw === 'zh') {
        return $raw;
    }
    return null;
}

function trial_set_ui_cookie(string $lang): void
{
    $lang = trial_normalize_lang($lang);
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    if (!headers_sent()) {
        setcookie('catchjj_ui', $lang, [
            'expires' => time() + 31536000,
            'path' => '/',
            'secure' => $secure,
            'httponly' => false,
            'samesite' => 'Lax',
        ]);
    }
    $_COOKIE['catchjj_ui'] = $lang;
}

function trial_save_member_language(mysqli $link, int $trialMemberId, string $lang): void
{
    $lang = trial_normalize_lang($lang);
    if ($trialMemberId <= 0 || !trial_column_exists($link, 'trial_members', 'language')) {
        return;
    }
    $ids = trial_member_ids_sharing_email($link, $trialMemberId);
    $in = trial_sql_int_in($ids);
    $sql = 'UPDATE trial_members SET language = ? WHERE id IN (' . $in['placeholders'] . ')';
    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        return;
    }
    $types = 's' . $in['types'];
    $params = array_merge([$lang], $in['ids']);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

function trial_persist_lang(?mysqli $link, string $lang, ?int $trialMemberId = null): string
{
    $lang = trial_normalize_lang($lang);
    ensureSessionStarted();
    $_SESSION['lang'] = $lang;
    trial_set_ui_cookie($lang);
    if ($link instanceof mysqli && $trialMemberId !== null && $trialMemberId > 0) {
        trial_save_member_language($link, $trialMemberId, $lang);
    }
    return $lang;
}

/**
 * Resolve UI language. An explicit ?lang= / POST lang always wins and is persisted.
 * Logged-in trial members default to trial_members.language so emails stay in sync.
 */
function trial_apply_lang(?mysqli $link = null, ?int $trialMemberId = null, ?string $savedLang = null): string
{
    ensureSessionStarted();
    $explicit = trial_request_lang();
    if ($explicit !== null) {
        return trial_persist_lang($link, $explicit, $trialMemberId);
    }
    if ($trialMemberId !== null && $trialMemberId > 0) {
        $lang = trial_normalize_lang($savedLang);
        $_SESSION['lang'] = $lang;
        trial_set_ui_cookie($lang);
        return $lang;
    }
    if (isset($_SESSION['lang']) && ($_SESSION['lang'] === 'en' || $_SESSION['lang'] === 'zh')) {
        return (string) $_SESSION['lang'];
    }
    $cookie = strtolower((string) ($_COOKIE['catchjj_ui'] ?? ''));
    if ($cookie === 'en' || $cookie === 'zh') {
        $_SESSION['lang'] = $cookie;
        return $cookie;
    }
    $al = strtolower((string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''));
    $lang = preg_match('/(^|[,;])\s*zh(\b|-)/', $al) ? 'zh' : 'en';
    $_SESSION['lang'] = $lang;
    return $lang;
}

function trial_lang_toggle_url(string $nextLang, array $keep = []): string
{
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    $parts = parse_url($uri);
    $path = (string) ($parts['path'] ?? '/');
    $query = [];
    if (!empty($parts['query'])) {
        parse_str((string) $parts['query'], $query);
    }
    foreach ($keep as $key => $value) {
        $query[$key] = $value;
    }
    $query['lang'] = trial_normalize_lang($nextLang);
    return $path . '?' . http_build_query($query);
}

function trial_lang_pill_html(string $currentLang, ?string $href = null): string
{
    $currentLang = trial_normalize_lang($currentLang);
    $next = $currentLang === 'zh' ? 'en' : 'zh';
    $href = $href ?? trial_lang_toggle_url($next);
    $label = $next === 'zh' ? '中文' : 'EN';
    return '<a class="cjj-lang-pill" href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8')
        . '" lang="' . ($next === 'zh' ? 'zh-Hant' : 'en') . '">' . $label . '</a>';
}

function trial_weekday_zh(int $timestamp): string
{
    $map = [
        'Monday' => '星期一',
        'Tuesday' => '星期二',
        'Wednesday' => '星期三',
        'Thursday' => '星期四',
        'Friday' => '星期五',
        'Saturday' => '星期六',
        'Sunday' => '星期日',
    ];
    return $map[date('l', $timestamp)] ?? '';
}

function trial_format_date_label(string $ymd, string $lang): string
{
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $ymd, trial_taipei_tz());
    if (!$dt) {
        $dt = new DateTimeImmutable($ymd, trial_taipei_tz());
    }
    $ts = $dt->getTimestamp();
    if (trial_normalize_lang($lang) === 'zh') {
        $week = trial_weekday_zh($ts);
        return $dt->format('Y年n月j日') . ($week !== '' ? ' ' . $week : '');
    }
    return $dt->format('l, j F Y');
}
