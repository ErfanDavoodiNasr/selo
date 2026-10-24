<?php
declare(strict_types=1);

/**
 * PHP built-in server router for perf measurement.
 * Serves existing public files as-is (like Apache), otherwise boots Laravel.
 */
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$public = dirname(__DIR__, 2) . '/public';
$file = $public . $uri;

if ($uri !== '/' && is_file($file)) {
    return false;
}

require $public . '/index.php';
