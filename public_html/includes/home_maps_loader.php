<?php
declare(strict_types=1);

$cjjMapsKey = getenv('GOOGLE_MAPS_API_KEY');
if ($cjjMapsKey === false) {
    $cjjMapsKey = '';
}
?>
<script>window.CJJ_MAPS_API_KEY = <?php echo json_encode((string) $cjjMapsKey, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;</script>
<script defer src="/js/home_maps_lazy.js"></script>
