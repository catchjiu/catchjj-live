(function () {
    var started = false;

    function mapsSrc() {
        var key = window.CJJ_MAPS_API_KEY;
        if (!key) return '';
        return 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(key) + '&libraries=places&callback=initGoogleMapsHomepage';
    }

    function loadMaps() {
        if (started) return;
        var src = mapsSrc();
        if (!src) return;
        started = true;
        var s = document.createElement('script');
        s.src = src;
        s.async = true;
        s.defer = true;
        document.head.appendChild(s);
    }

    function watch(el) {
        if (!el || !('IntersectionObserver' in window)) {
            return false;
        }
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    loadMaps();
                    io.disconnect();
                }
            });
        }, { rootMargin: '200px' });
        io.observe(el);
        return true;
    }

    document.addEventListener('DOMContentLoaded', function () {
        var mapEl = document.getElementById('cjj-location-map');
        var tapBtn = document.getElementById('cjj-load-map');
        var reviewsEl = document.getElementById('testimonials') || document.getElementById('cjj-reviews-grid');
        var prevInit = window.initGoogleMapsHomepage;
        window.initGoogleMapsHomepage = function () {
            if (tapBtn && tapBtn.parentNode) tapBtn.remove();
            if (typeof prevInit === 'function') prevInit();
        };

        var observed = watch(mapEl) || watch(reviewsEl);
        if (!observed) {
            window.addEventListener('scroll', loadMaps, { once: true, passive: true });
        }
        if (mapEl) {
            mapEl.addEventListener('click', loadMaps, { once: true });
            mapEl.style.cursor = 'pointer';
        }
        if (tapBtn) {
            tapBtn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                loadMaps();
            });
        }
    });
})();
