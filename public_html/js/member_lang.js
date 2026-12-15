/**
 * Catch JJ member dashboard language utilities (en / zh / ja).
 * Japanese is only selectable via Profile Settings default language — not dashboard toggles.
 */
(function (global) {
    'use strict';

    var STORAGE_KEY = 'preferredLang';
    var SUPPORTED = ['en', 'zh', 'ja'];
    var TOGGLE_LANGS = ['en', 'zh'];

    function normalizeLang(lang, allowed) {
        var list = allowed || SUPPORTED;
        return list.indexOf(lang) !== -1 ? lang : 'en';
    }

    function getDefaultLang() {
        return normalizeLang(global.__memberDefaultLang || 'en');
    }

    function resolveCurrentLang() {
        var stored = localStorage.getItem(STORAGE_KEY);
        if (stored === 'en' || stored === 'zh') {
            return stored;
        }
        if (stored === 'ja') {
            return 'ja';
        }
        return getDefaultLang();
    }

    function getJaDict() {
        return global.MemberLangJa || {};
    }

    function getJaMessages() {
        var dict = getJaDict();
        return dict.__messages || {};
    }

    function translateJaFromEn(text) {
        if (!text) return '';
        var dict = getJaDict();
        if (dict[text]) return dict[text];
        return text;
    }

    function getLangText(el, lang) {
        if (!el) return '';
        if (lang === 'ja') {
            var ja = el.getAttribute('data-lang-ja');
            if (ja) return ja;
            var en = el.getAttribute('data-lang-en') || '';
            return translateJaFromEn(en);
        }
        if (lang === 'zh') {
            return el.getAttribute('data-lang-zh') || el.getAttribute('data-lang-en') || '';
        }
        return el.getAttribute('data-lang-en') || '';
    }

    function applyLangClass(root, prefix, lang) {
        ['en', 'zh', 'ja'].forEach(function (code) {
            (root || document).querySelectorAll('.' + prefix + '-' + code).forEach(function (el) {
                el.classList.toggle('hidden', code !== lang);
            });
        });
    }

    function updateToggleButtons(lang, selectors) {
        (selectors || []).forEach(function (selector) {
            document.querySelectorAll(selector).forEach(function (btn) {
                var btnLang = 'en';
                if (selector.indexOf('zh') !== -1) btnLang = 'zh';
                var active = lang === btnLang;
                btn.classList.toggle('font-bold', active);
                btn.classList.toggle('text-accent', active);
                btn.classList.toggle('text-violet-400', active);
                btn.classList.toggle('text-slate-600', !active);
                btn.classList.toggle('text-slate-500', !active);
                btn.classList.toggle('font-normal', !active);
                btn.classList.toggle('bg-accent', active && btn.classList.contains('rounded-lg'));
                btn.classList.toggle('text-white', active && btn.classList.contains('rounded-lg'));
                btn.classList.toggle('bg-slate-800', !active && btn.classList.contains('rounded-lg'));
                btn.classList.toggle('text-slate-300', !active && btn.classList.contains('rounded-lg'));
            });
        });
    }

    function localeForLang(lang) {
        if (lang === 'zh') return 'zh-TW';
        if (lang === 'ja') return 'ja-JP';
        return 'en-US';
    }

    function msg(key, lang) {
        var current = lang || resolveCurrentLang();
        var messages = getJaMessages();
        if (current === 'ja' && messages[key]) {
            return messages[key];
        }
        if (current === 'zh' && messages[key + '__zh']) {
            return messages[key + '__zh'];
        }
        return messages[key + '__en'] || key;
    }

    var currentLang = resolveCurrentLang();

    function updateLanguage(options) {
        options = options || {};
        currentLang = resolveCurrentLang();
        document.querySelectorAll('.lang').forEach(function (el) {
            var text = getLangText(el, currentLang);
            if (text) el.textContent = text;
        });

        var popupSelectors = options.popupSelectors || '.popup-lang-badge, .popup-lang-title, .popup-lang-btn-secondary, .popup-lang-btn-primary';
        document.querySelectorAll(popupSelectors).forEach(function (el) {
            var text = getLangText(el, currentLang);
            if (text) el.textContent = text;
        });
        applyLangClass(document, 'popup-html', currentLang);

        var bookingSelectors = options.bookingSelectors || '.booking-notif-lang-badge, .booking-notif-lang-title, .booking-notif-lang-btn-understood, .booking-notif-lang-btn-remind';
        document.querySelectorAll(bookingSelectors).forEach(function (el) {
            var text = getLangText(el, currentLang);
            if (text) el.textContent = text;
        });
        applyLangClass(document, 'booking-notif-html', currentLang);

        if (options.toggleSelectors) {
            updateToggleButtons(currentLang, options.toggleSelectors);
        }

        document.documentElement.lang = currentLang === 'zh' ? 'zh-Hant' : (currentLang === 'ja' ? 'ja' : 'en');

        if (typeof options.onUpdate === 'function') {
            options.onUpdate(currentLang);
        }

        return currentLang;
    }

    function setLanguage(lang, options) {
        options = options || {};
        if (options.dashboardToggle && lang === 'ja') {
            return currentLang;
        }
        var normalized = normalizeLang(lang, options.dashboardToggle ? TOGGLE_LANGS : SUPPORTED);
        localStorage.setItem(STORAGE_KEY, normalized);
        return updateLanguage(options);
    }

    function clearStoredPreference() {
        localStorage.removeItem(STORAGE_KEY);
        currentLang = getDefaultLang();
        return updateLanguage();
    }

    function init(options) {
        options = options || {};
        currentLang = resolveCurrentLang();

        if (options.dashboardToggle) {
            var enSelectors = options.enSelectors || ['#lang-en-desktop', '#lang-en-mobile', '#lang-en'];
            var zhSelectors = options.zhSelectors || ['#lang-zh-desktop', '#lang-zh-mobile', '#lang-zh'];
            enSelectors.forEach(function (sel) {
                document.querySelectorAll(sel).forEach(function (btn) {
                    btn.addEventListener('click', function () { setLanguage('en', options); });
                });
            });
            zhSelectors.forEach(function (sel) {
                document.querySelectorAll(sel).forEach(function (btn) {
                    btn.addEventListener('click', function () { setLanguage('zh', options); });
                });
            });
            options.toggleSelectors = enSelectors.concat(zhSelectors);
        }

        return updateLanguage(options);
    }

    function classDisplayName(row, lang) {
        lang = lang || currentLang;
        if (lang === 'zh' && row && row.name_zh) return row.name_zh;
        return row && row.name ? row.name : '';
    }

    global.MemberLang = {
        SUPPORTED: SUPPORTED,
        TOGGLE_LANGS: TOGGLE_LANGS,
        normalizeLang: normalizeLang,
        getDefaultLang: getDefaultLang,
        resolveCurrentLang: resolveCurrentLang,
        getLangText: getLangText,
        translateJaFromEn: translateJaFromEn,
        localeForLang: localeForLang,
        msg: msg,
        get currentLang() { return currentLang; },
        set currentLang(v) { currentLang = v; },
        updateLanguage: updateLanguage,
        setLanguage: setLanguage,
        clearStoredPreference: clearStoredPreference,
        init: init,
        classDisplayName: classDisplayName
    };
})(window);
