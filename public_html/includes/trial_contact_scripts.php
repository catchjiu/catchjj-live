<?php
declare(strict_types=1);

/** Book a Free Trial chooser: open/close, focus trap, Esc, #trial hash. */
$trialContactLang = $trialContactLang ?? ($pageLang ?? 'en');
$isZh = ($trialContactLang === 'zh');
?>
<script>
(function () {
    var FOCUSABLE = 'a[href], button:not([disabled]), textarea, input, select, [tabindex]:not([tabindex="-1"])';
    var modal = document.getElementById('contact-modal');
    if (!modal) return;

    var closeBtn = document.getElementById('close-contact-modal');
    var lineLink = document.getElementById('trial-chooser-line');
    var lastFocus = null;
    var previouslyOverflow = '';

    function isOpen() {
        return !modal.classList.contains('hidden');
    }

    function pageIsZh() {
        var htmlLang = (document.documentElement.lang || '').toLowerCase();
        if (htmlLang.indexOf('zh') === 0) return true;
        if (htmlLang.indexOf('en') === 0) return false;
        return <?php echo $isZh ? 'true' : 'false'; ?>;
    }

    function syncChooserLang() {
        var zh = pageIsZh();
        if (lineLink) {
            var href = lineLink.getAttribute(zh ? 'data-href-zh' : 'data-href-en');
            if (href) lineLink.setAttribute('href', href);
        }
        if (closeBtn) {
            var label = closeBtn.getAttribute(zh ? 'data-lang-zh' : 'data-lang-en');
            if (label) closeBtn.setAttribute('aria-label', label);
        }
    }

    function focusableNodes() {
        return Array.prototype.filter.call(modal.querySelectorAll(FOCUSABLE), function (el) {
            return !el.hasAttribute('disabled') && el.getAttribute('aria-hidden') !== 'true';
        });
    }

    function openTrialModal() {
        if (!modal) return;
        // The homepage also opens the chooser from its own click handlers, so one tap can
        // call this twice. Re-running while open would remember "hidden" as the previous
        // body overflow and leave the page unscrollable after closing.
        if (isOpen()) {
            syncChooserLang();
            return;
        }
        lastFocus = document.activeElement;
        var menu = document.getElementById('mobile-menu');
        var menuBtn = document.getElementById('mobile-menu-button');
        if (menu) menu.classList.remove('is-open');
        if (menuBtn) menuBtn.setAttribute('aria-expanded', 'false');
        syncChooserLang();
        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');
        previouslyOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        var nodes = focusableNodes();
        var focusTarget = closeBtn || nodes[0];
        window.setTimeout(function () {
            if (focusTarget) focusTarget.focus();
        }, 0);
    }

    function closeTrialModal() {
        if (!isOpen()) return;
        modal.classList.add('hidden');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = previouslyOverflow || '';
        if (location.hash === '#trial') {
            if (history.replaceState) {
                history.replaceState(null, '', location.pathname + location.search);
            } else {
                location.hash = '';
            }
        }
        if (lastFocus && typeof lastFocus.focus === 'function') {
            lastFocus.focus();
        }
    }

    function maybeOpenFromHash() {
        if (location.hash === '#trial') openTrialModal();
    }

    function isTrialTrigger(el) {
        if (!el || !el.closest) return null;
        return el.closest('.js-open-trial-modal, #open-contact-modal-top, #open-contact-modal-bottom, a[href="#trial"], a[href$="#trial"]');
    }

    function samePageTrialHash(href) {
        if (!href) return false;
        if (href === '#trial') return true;
        try {
            var url = new URL(href, window.location.href);
            return url.hash === '#trial' && url.pathname === window.location.pathname;
        } catch (e) {
            return /#trial$/.test(href) && href.indexOf('http') !== 0;
        }
    }

    document.addEventListener('click', function (e) {
        var trigger = isTrialTrigger(e.target);
        if (!trigger) return;
        if (trigger.tagName === 'A') {
            var href = trigger.getAttribute('href') || '';
            if (samePageTrialHash(href) || trigger.classList.contains('js-open-trial-modal')) {
                e.preventDefault();
                openTrialModal();
            }
            return;
        }
        e.preventDefault();
        openTrialModal();
    });

    if (closeBtn) closeBtn.addEventListener('click', closeTrialModal);
    modal.addEventListener('click', function (e) {
        if (e.target === modal) closeTrialModal();
    });

    document.addEventListener('keydown', function (e) {
        if (!isOpen()) return;
        if (e.key === 'Escape') {
            e.preventDefault();
            closeTrialModal();
            return;
        }
        if (e.key !== 'Tab') return;
        var nodes = focusableNodes();
        if (!nodes.length) return;
        var first = nodes[0];
        var last = nodes[nodes.length - 1];
        if (e.shiftKey && document.activeElement === first) {
            e.preventDefault();
            last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
            e.preventDefault();
            first.focus();
        }
    });

    var langEn = document.getElementById('lang-en');
    var langZh = document.getElementById('lang-zh');
    if (langEn) langEn.addEventListener('click', function () { window.setTimeout(syncChooserLang, 0); });
    if (langZh) langZh.addEventListener('click', function () { window.setTimeout(syncChooserLang, 0); });

    window.openTrialModal = openTrialModal;
    window.closeTrialModal = closeTrialModal;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', maybeOpenFromHash);
    } else {
        maybeOpenFromHash();
    }
    window.addEventListener('hashchange', maybeOpenFromHash);
})();
</script>
