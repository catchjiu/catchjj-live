<?php
/**
 * Admin login page — explicit MIME (see login.php).
 */
declare(strict_types=1);

header('Content-Type: text/html; charset=UTF-8');

readfile(__DIR__ . '/admin_login.html');
