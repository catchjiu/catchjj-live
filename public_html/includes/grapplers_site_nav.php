<?php
/**
 * Grapplers pages use the same marketing nav as the homepage.
 *
 * Expects before include:
 *   $grapplersNavLang   — 'en' | 'zh'
 *   $grapplersNavActive — 'youth' | 'junior' | 'adult'
 */
$grapplersNavLang = $grapplersNavLang ?? 'en';
$grapplersNavActive = $grapplersNavActive ?? 'youth';
$isZh = $grapplersNavLang === 'zh';

$programPages = [
    'youth' => ['en' => 'youth-grapplers.php', 'zh' => 'youth-grapplers-zh.php'],
    'junior' => ['en' => 'junior-grapplers.php', 'zh' => 'junior-grapplers-zh.php'],
    'adult' => ['en' => 'adult-grapplers.php', 'zh' => 'adult-grapplers-zh.php'],
];

$siteNavLang = $grapplersNavLang;
$siteNavHome = $isZh ? 'index-zh.php' : 'index.php';
$siteNavGrapplerActive = $grapplersNavActive;
$siteNavAltLangUrl = $programPages[$grapplersNavActive][$isZh ? 'en' : 'zh'] ?? ($isZh ? 'index.php?lang=en' : 'index-zh.php?lang=zh');

require __DIR__ . '/homepage_site_nav.php';
