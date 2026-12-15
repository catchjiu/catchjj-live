<?php
/**
 * Google Analytics 4 (GA4) tracking code.
 *
 * Usage:
 *   <?php require_once __DIR__ . '/google_analytics.php'; ?>
 *   or call outputGoogleAnalytics() from shared head/SEO helpers.
 */

function outputGoogleAnalytics(): void
{
    static $already_output = false;
    if ($already_output) {
        return;
    }

    $ga_measurement_id = 'G-N7SDVBRQ0T';
    if ($ga_measurement_id === 'G-XXXXXXXXXX' || $ga_measurement_id === '') {
        return;
    }

    $already_output = true;
    ?>
    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo htmlspecialchars($ga_measurement_id, ENT_QUOTES, 'UTF-8'); ?>"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', '<?php echo htmlspecialchars($ga_measurement_id, ENT_QUOTES, 'UTF-8'); ?>');
    </script>
    <?php
}

outputGoogleAnalytics();
