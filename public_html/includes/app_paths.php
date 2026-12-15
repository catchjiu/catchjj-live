<?php

/**
 * Auto-detect subdirectory base path for local MAMP (e.g. /catchjj).
 * Production: document root equals project root → APP_BASE_PATH is empty.
 */

if (!function_exists('str_starts_with')) {
    function str_starts_with(string $haystack, string $needle): bool
    {
        return $needle === '' || strncmp($haystack, $needle, strlen($needle)) === 0;
    }
}

if (!function_exists('app_detect_base_path')) {
    function app_detect_base_path(): string
    {
        if (defined('APP_BASE_PATH')) {
            return (string) constant('APP_BASE_PATH');
        }

        $docRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
        $projectRoot = realpath(dirname(__DIR__));

        if ($docRoot && $projectRoot) {
            $docRootNorm = str_replace('\\', '/', $docRoot);
            $projectRootNorm = str_replace('\\', '/', $projectRoot);

            if (stripos($projectRootNorm, $docRootNorm) === 0) {
                $relative = substr($projectRootNorm, strlen($docRootNorm));
                $relative = '/' . trim($relative, '/');
                return $relative === '/' ? '' : $relative;
            }
        }

        return '';
    }
}

if (!defined('APP_BASE_PATH')) {
    define('APP_BASE_PATH', app_detect_base_path());
}

if (!function_exists('app_build_base_url')) {
    function app_build_base_url(): string
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $scheme . '://' . $host . APP_BASE_PATH;
    }
}

if (!defined('APP_BASE_URL')) {
    define('APP_BASE_URL', app_build_base_url());
}

if (!function_exists('app_path')) {
    /**
     * Prefix root-relative paths with the app base path.
     * Relative paths (no leading slash) are returned unchanged.
     */
    function app_path(string $path = ''): string
    {
        if ($path === '') {
            return APP_BASE_PATH === '' ? '/' : APP_BASE_PATH;
        }

        if (preg_match('#^https?://#i', $path) || str_starts_with($path, '//')) {
            return $path;
        }

        if ($path[0] !== '/') {
            return $path;
        }

        if (APP_BASE_PATH === '') {
            return $path;
        }

        if ($path === APP_BASE_PATH || str_starts_with($path, APP_BASE_PATH . '/')) {
            return $path;
        }

        return APP_BASE_PATH . $path;
    }
}

if (!function_exists('app_url')) {
    function app_url(string $path = ''): string
    {
        if ($path === '') {
            return APP_BASE_URL;
        }

        if (preg_match('#^https?://#i', $path) || str_starts_with($path, '//')) {
            return $path;
        }

        return rtrim(APP_BASE_URL, '/') . '/' . ltrim($path, '/');
    }
}

if (!function_exists('app_redirect')) {
    function app_redirect(string $path, int $code = 302): void
    {
        $location = preg_match('#^https?://#i', $path) ? $path : app_path($path);
        header('Location: ' . $location, true, $code);
        exit;
    }
}

if (!function_exists('app_rewrite_root_urls')) {
    /**
     * Rewrite root-absolute URLs in HTML/JS for local subdirectory installs.
     * No-op when APP_BASE_PATH is empty (production).
     */
    function app_rewrite_root_urls(string $html): string
    {
        if (APP_BASE_PATH === '') {
            return $html;
        }

        $base = APP_BASE_PATH;
        $prefix = ltrim($base, '/');

        foreach (['href', 'src', 'action'] as $attr) {
            $html = preg_replace(
                '/(\s' . $attr . '\s*=\s*(["\']))\/(?!' . preg_quote($prefix, '/') . '\/|\/\/|#)/i',
                '$1' . $base . '/',
                $html
            );
        }

        $html = preg_replace(
            '/(\b(?:fetch|open)\s*\(\s*(["\']))\/(?!' . preg_quote($prefix, '/') . '\/|\/\/)/i',
            '$1' . $base . '/',
            $html
        );

        $html = preg_replace(
            '/(\bwindow\.location(?:\.href)?\s*=\s*(["\']))\/(?!' . preg_quote($prefix, '/') . '\/|\/\/)/i',
            '$1' . $base . '/',
            $html
        );

        return $html;
    }
}

if (!function_exists('app_start_html_rewriter')) {
    function app_start_html_rewriter(): void
    {
        if (APP_BASE_PATH === '') {
            return;
        }

        ob_start(static function (string $buffer): string {
            if (stripos($buffer, '<html') === false && stripos($buffer, '<!DOCTYPE') === false) {
                return $buffer;
            }
            return app_rewrite_root_urls($buffer);
        });
    }
}

if (!function_exists('app_session_cookie_path')) {
    function app_session_cookie_path(): string
    {
        return APP_BASE_PATH === '' ? '/' : (APP_BASE_PATH . '/');
    }
}
