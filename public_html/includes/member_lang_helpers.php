<?php
/**
 * Shared helpers for member dashboard language (en / zh / ja).
 */

if (!function_exists('normalize_member_lang')) {
    function normalize_member_lang($lang)
    {
        return in_array($lang, ['en', 'zh', 'ja'], true) ? $lang : 'en';
    }
}

if (!function_exists('member_lang_html_attr')) {
    function member_lang_html_attr($lang)
    {
        if ($lang === 'zh') {
            return 'zh-Hant';
        }
        if ($lang === 'ja') {
            return 'ja';
        }
        return 'en';
    }
}

if (!function_exists('fetch_member_default_language')) {
    function fetch_member_default_language($link, $user_id)
    {
        try {
            $default = 'en';
            $user_id = (int) $user_id;
            if ($user_id <= 0 || !$link) {
                return $default;
            }

            $sql = 'SELECT default_language FROM users WHERE id = ? LIMIT 1';
            if ($stmt = mysqli_prepare($link, $sql)) {
                mysqli_stmt_bind_param($stmt, 'i', $user_id);
                if (mysqli_stmt_execute($stmt)) {
                    if (function_exists('mysqli_stmt_get_result')) {
                        $result = mysqli_stmt_get_result($stmt);
                        if ($result) {
                            $row = mysqli_fetch_assoc($result);
                            if (is_array($row)) {
                                $default = normalize_member_lang(isset($row['default_language']) ? $row['default_language'] : 'en');
                            }
                        }
                    } else {
                        $default_language = null;
                        mysqli_stmt_bind_result($stmt, $default_language);
                        if (mysqli_stmt_fetch($stmt)) {
                            $default = normalize_member_lang($default_language !== null ? $default_language : 'en');
                        }
                    }
                }
                mysqli_stmt_close($stmt);
            }

            return $default;
        } catch (Throwable $e) {
            error_log('fetch_member_default_language failed: ' . $e->getMessage());
            return 'en';
        }
    }
}

if (!function_exists('member_page_default_lang')) {
    /**
     * Prefer session language (set by dashboard/settings); fall back to DB lookup.
     */
    function member_page_default_lang($link, $user_id)
    {
        if (isset($_SESSION['lang']) && $_SESSION['lang'] !== '') {
            return normalize_member_lang($_SESSION['lang']);
        }
        return fetch_member_default_language($link, (int) $user_id);
    }
}

if (!function_exists('resolve_member_default_lang')) {
    /** @deprecated Use member_page_default_lang() */
    function resolve_member_default_lang($link, $user_id)
    {
        return member_page_default_lang($link, $user_id);
    }
}

if (!function_exists('member_class_display_name')) {
    function member_class_display_name($row, $lang)
    {
        if (!is_array($row)) {
            return '';
        }
        if ($lang === 'zh' && !empty($row['name_zh'])) {
            return (string) $row['name_zh'];
        }
        return (string) ($row['name'] ?? '');
    }
}

if (!function_exists('member_lang_script_tags')) {
    function member_lang_script_tags()
    {
        $ja = htmlspecialchars(app_path('/js/member_lang_ja.js'), ENT_QUOTES, 'UTF-8');
        $core = htmlspecialchars(app_path('/js/member_lang.js'), ENT_QUOTES, 'UTF-8');
        return '<script src="' . $ja . '"></script>' . "\n"
            . '<script src="' . $core . '"></script>' . "\n"
            . member_lang_inline_fallback_script();
    }
}

if (!function_exists('member_lang_inline_fallback_script')) {
    function member_lang_inline_fallback_script()
    {
        return <<<'JS'
<script>
if (typeof MemberLang === 'undefined') {
    window.MemberLangJa = window.MemberLangJa || {};
    window.MemberLang = {
        currentLang: 'en',
        resolveCurrentLang: function () {
            var stored = localStorage.getItem('preferredLang');
            if (stored === 'en' || stored === 'zh' || stored === 'ja') return stored;
            return window.__memberDefaultLang || 'en';
        },
        localeForLang: function (lang) {
            return lang === 'zh' ? 'zh-TW' : (lang === 'ja' ? 'ja-JP' : 'en-US');
        },
        msg: function (key, lang) {
            var l = lang || this.resolveCurrentLang();
            var m = (window.MemberLangJa || {}).__messages || {};
            if (l === 'ja' && m[key]) return m[key];
            if (l === 'zh' && m[key + '__zh']) return m[key + '__zh'];
            return m[key + '__en'] || key;
        },
        translateJaFromEn: function (text) { return text; },
        classDisplayName: function (row, lang) {
            lang = lang || this.currentLang;
            if (lang === 'zh' && row && row.name_zh) return row.name_zh;
            return row && row.name ? row.name : '';
        },
        updateLanguage: function (options) {
            options = options || {};
            var lang = this.resolveCurrentLang();
            this.currentLang = lang;
            document.querySelectorAll('.lang').forEach(function (el) {
                var t = el.getAttribute('data-lang-' + lang);
                if (t) el.textContent = t;
            });
            if (typeof options.onUpdate === 'function') options.onUpdate(lang);
            return lang;
        },
        init: function (options) {
            options = options || {};
            this.currentLang = this.resolveCurrentLang();
            if (options.dashboardToggle) {
                (options.enSelectors || []).forEach(function (sel) {
                    document.querySelectorAll(sel).forEach(function (btn) {
                        btn.addEventListener('click', function () {
                            localStorage.setItem('preferredLang', 'en');
                            MemberLang.updateLanguage(options);
                        });
                    });
                });
                (options.zhSelectors || []).forEach(function (sel) {
                    document.querySelectorAll(sel).forEach(function (btn) {
                        btn.addEventListener('click', function () {
                            localStorage.setItem('preferredLang', 'zh');
                            MemberLang.updateLanguage(options);
                        });
                    });
                });
            }
            return this.updateLanguage(options);
        }
    };
}
</script>
JS;
    }
}
