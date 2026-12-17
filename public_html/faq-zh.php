<?php
declare(strict_types=1);

require_once __DIR__ . '/seo_helper.php';

header('Content-Type: text/html; charset=UTF-8');

$pageLang = 'zh';
$htmlLang = 'zh-Hant';
$pageTitle = '常見問題｜高雄巴西柔術 Catch Jiu Jitsu';
$pageDescription = 'Catch 柔術家長指南：巴西柔術是什麼、安全性、年齡、免費體驗、費用與道服等完整 FAQ（高雄前金區）。';
$canonicalUrl = SITE_URL . '/faq-zh.php';
$ogLocale = 'zh_TW';

$heroTitle = 'Catch 柔術';
$heroSubtitle = '常見問題';
$heroDescription = '關於兒童巴西柔術、報名與訓練的完整說明（高雄）。';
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
<?php require_once __DIR__ . '/faq/partials/body-zh.php'; ?>
        </div>
    </div>

<?php require_once __DIR__ . '/faq/partials/footer.php'; ?>
<?php
$trialContactLang = 'zh';
include __DIR__ . '/includes/trial_contact_modal.php';
include __DIR__ . '/includes/trial_contact_scripts.php';
?>
</body>
</html>
