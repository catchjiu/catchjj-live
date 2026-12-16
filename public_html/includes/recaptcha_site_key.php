<?php
declare(strict_types=1);

/** Public reCAPTCHA v2 checkbox site key. Override with env RECAPTCHA_SITE_KEY. */
function recaptcha_site_key(): string
{
    $key = getenv('RECAPTCHA_SITE_KEY');
    if (is_string($key) && $key !== '') {
        return $key;
    }
    return '6LduCkkuAAAAAM7xbExnIN5k60KYjaE-JXUohKEB';
}

function recaptcha_site_key_attr(): string
{
    return htmlspecialchars(recaptcha_site_key(), ENT_QUOTES, 'UTF-8');
}
