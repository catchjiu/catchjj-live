<?php
declare(strict_types=1);

/**
 * Homepage embedded Google Map.
 * Expects optional $mapLang ('en'|'zh')
 * Requires Google Maps JS API (loaded at bottom of index.php / index-zh.php).
 */
require_once __DIR__ . '/../seo_helper.php';

$mapLang = $mapLang ?? 'en';
$isZh = ($mapLang === 'zh');
$placeId = 'ChIJlzDMkA4FbjQRh9bo-rH4_1A';
$mapsUrl = 'https://www.google.com/maps/place/?q=place_id:' . rawurlencode($placeId);
$lat = (float) BUSINESS_GEO['latitude'];
$lng = (float) BUSINESS_GEO['longitude'];
$mapTitle = $isZh ? 'Catch 柔術' : 'Catch Jiu Jitsu';
?>
<section class="mt-8 cjj-panel p-8 rounded-2xl transition" id="location">
<div class="text-center mb-8">
<h2 class="text-3xl font-bold text-slate-100 border-b-4 border-violet-500 pb-2 inline-block">
<?= $isZh ? '找到我們' : 'Find Us' ?>
</h2>
<p class="mt-4 text-lg text-slate-500 max-w-2xl mx-auto">
<?= $isZh
    ? 'Catch 柔術位於高雄市前金區，歡迎預約免費體驗課前來參觀。'
    : 'Catch Jiu Jitsu is in Qianjin District, Kaohsiung — visit us for a free trial class.' ?>
</p>
</div>
<div class="rounded-xl overflow-hidden border border-white/10 shadow-lg shadow-black/30 w-full aspect-[16/9] md:aspect-[21/9] max-h-[420px]">
<div
aria-label="<?= htmlspecialchars($mapTitle, ENT_QUOTES, 'UTF-8') ?> — Google Maps"
class="w-full h-full min-h-[240px] bg-[#1a1a1f] relative"
id="cjj-location-map"
role="img"
>
<button type="button" id="cjj-load-map" class="absolute inset-0 z-10 flex items-center justify-center text-sm font-semibold text-slate-200 bg-black/40 hover:bg-black/55">
<?= $isZh ? '點擊載入地圖' : 'Tap to load map' ?>
</button>
</div>
</div>
<div class="mt-6 flex flex-col sm:flex-row items-center justify-center gap-3 sm:gap-6 text-sm">
<address class="not-italic text-slate-400 text-center leading-relaxed">
<?php if ($isZh): ?>
<span lang="zh-Hant">801高雄市前金區中華三路79號3樓</span>
<?php else: ?>
3F, No. 79, Jhonghua 3rd Rd, Qianjin District, Kaohsiung City 801
<?php endif; ?>
</address>
<a class="inline-flex items-center gap-1 text-violet-400 hover:text-violet-300 font-semibold transition whitespace-nowrap"
href="<?= htmlspecialchars($mapsUrl, ENT_QUOTES, 'UTF-8') ?>"
rel="noopener noreferrer"
target="_blank">
<span><?= $isZh ? '在 Google 地圖中開啟' : 'Open in Google Maps' ?></span>
<span aria-hidden="true">→</span>
</a>
</div>
</section>
<script>
window.initLocationMap = function () {
    const el = document.getElementById('cjj-location-map');
    if (!el || !window.google || !google.maps) return;

    const placeId = <?= json_encode($placeId) ?>;
    const fallbackCenter = { lat: <?= json_encode($lat) ?>, lng: <?= json_encode($lng) ?> };
    const defaultTitle = <?= json_encode($mapTitle, JSON_UNESCAPED_UNICODE) ?>;

    const renderMap = (center, title) => {
        const map = new google.maps.Map(el, {
            center,
            zoom: 17,
            mapTypeControl: false,
            streetViewControl: true,
            fullscreenControl: true,
            gestureHandling: 'cooperative',
        });

        new google.maps.Marker({
            map,
            position: center,
            title: title || defaultTitle,
        });

        google.maps.event.trigger(map, 'resize');
        map.setCenter(center);
    };

    if (google.maps.places) {
        const service = new google.maps.places.PlacesService(document.createElement('div'));
        service.getDetails({
            placeId,
            fields: ['geometry', 'name'],
        }, (place, status) => {
            if (status === google.maps.places.PlacesServiceStatus.OK && place.geometry?.location) {
                const loc = place.geometry.location;
                renderMap({ lat: loc.lat(), lng: loc.lng() }, place.name);
            } else {
                renderMap(fallbackCenter, defaultTitle);
            }
        });
        return;
    }

    renderMap(fallbackCenter, defaultTitle);
};
</script>
