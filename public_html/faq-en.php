<?php
declare(strict_types=1);

require_once __DIR__ . '/seo_helper.php';

header('Content-Type: text/html; charset=UTF-8');

$pageLang = 'en';
$htmlLang = 'en';
$pageTitle = 'FAQ — Kids BJJ Kaohsiung | Catch Jiu Jitsu';
$pageDescription = 'Answers about Brazilian Jiu-Jitsu for kids in Kaohsiung: safety, ages, free trials, pricing, belts, competition, and more at Catch Jiu Jitsu.';
$canonicalUrl = SITE_URL . '/faq-en.php';
$ogLocale = 'en_US';

$heroTitle = 'Catch Jiu Jitsu';
$heroSubtitle = 'Frequently Asked Questions';
$heroDescription = 'Everything you need to know about kids BJJ, enrollment, and training in Kaohsiung.';
$heroId = 'faq-hero';
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($htmlLang, ENT_QUOTES, 'UTF-8'); ?>" class="scroll-smooth">
<?php require_once __DIR__ . '/faq/partials/head.php'; ?>
<body class="bg-[#08080a] text-slate-200 antialiased">
<?php require_once __DIR__ . '/faq/partials/nav.php'; ?>

    <div class="container mx-auto p-4 md:p-8">
        <?php require_once __DIR__ . '/includes/homepage_hero.php'; ?>

        <div class="max-w-4xl mx-auto pb-16 mt-8">
<?php require_once __DIR__ . '/faq/partials/body-en.php'; ?>
        </div>
    </div>

<?php require_once __DIR__ . '/faq/partials/footer.php'; ?>
<?php
$trialContactLang = 'en';
include __DIR__ . '/includes/trial_contact_modal.php';
include __DIR__ . '/includes/trial_contact_scripts.php';
?>
</body>
</html>
