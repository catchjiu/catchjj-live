<?php
/** @var string $pageLang 'en' | 'zh' */
$pageLang = $pageLang ?? 'en';
$isZh = $pageLang === 'zh';

$siteNavLang = $pageLang;
$siteNavHome = $isZh ? 'index-zh.php' : 'index.php';
$siteNavAltLangUrl = $isZh ? 'faq-en.php' : 'faq-zh.php';
$siteNavFaqActive = true;

require_once __DIR__ . '/../../includes/homepage_site_nav.php';
