<?php
function installUrl(string $query = ''): string
{
    global $installBaseUrl, $isInstallFile;
    if ($query === '') {
        return $installBaseUrl;
    }
    $query = ltrim($query, '?');
    if ($isInstallFile) {
        return $installBaseUrl . '?' . $query;
    }
    return rtrim($installBaseUrl, '/') . '/?' . $query;
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function installLog(string $message): void
{
    global $installLogFile;
    $dir = dirname($installLogFile);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
        @chmod($dir, 0775);
    }
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
    @file_put_contents($installLogFile, $line, FILE_APPEND);
    @chmod($installLogFile, 0664);
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf_token'];
}

function checkCsrf(): bool
{
    return isset($_POST['csrf_token']) && hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token']);
}

$step = $_GET['step'] ?? '1';
$errors = [];

function defaultAppUrl(): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $appUrl = $scheme . '://' . $host;
    $baseDir = $GLOBALS['appBasePath'] ?? '/';
    if ($baseDir !== '' && $baseDir !== '/') {
        $appUrl .= $baseDir;
    }
    return $appUrl;
}

function bytesToMb(int $bytes): int
{
    return (int)round($bytes / (1024 * 1024));
}

function parseUploadMb(string $key, int $defaultBytes, array &$errors, string $label): int
{
    $raw = trim($_POST[$key] ?? '');
    if ($raw === '') {
        return $defaultBytes;
    }
    if (!is_numeric($raw)) {
        $errors[] = $label . ' نامعتبر است.';
        return $defaultBytes;
    }
    $value = (float)$raw;
    if ($value <= 0) {
        $errors[] = $label . ' باید بزرگ‌تر از صفر باشد.';
        return $defaultBytes;
    }
    return (int)round($value * 1024 * 1024);
}

function parseDurationSeconds(string $valueKey, string $unitKey, int $defaultSeconds, array &$errors, string $label): int
{
    $rawValue = trim($_POST[$valueKey] ?? '');
    if ($rawValue === '') {
        return $defaultSeconds;
    }
    if (!is_numeric($rawValue)) {
        $errors[] = $label . ' نامعتبر است.';
        return $defaultSeconds;
    }
    $value = (float)$rawValue;
    if ($value <= 0) {
        $errors[] = $label . ' باید بزرگ‌تر از صفر باشد.';
        return $defaultSeconds;
    }

    $unit = strtolower(trim($_POST[$unitKey] ?? ''));
    $unitMap = [
            'minute' => 60,
            'hour' => 3600,
            'day' => 86400,
            'week' => 604800,
    ];
    if (!isset($unitMap[$unit])) {
        $errors[] = $label . ' واحد نامعتبر است.';
        return $defaultSeconds;
    }
    $seconds = (int)round($value * $unitMap[$unit]);
    if ($seconds <= 0) {
        $errors[] = $label . ' نامعتبر است.';
        return $defaultSeconds;
    }
    return $seconds;
}

function normalizeAppUrl(string $rawUrl, string $defaultUrl, array &$errors): string
{
    $url = trim($rawUrl);
    if ($url === '') {
        $url = $defaultUrl;
    }
    $parts = parse_url($url);
    $scheme = strtolower((string)($parts['scheme'] ?? ''));
    if (!is_array($parts) || !in_array($scheme, ['http', 'https'], true) || empty($parts['host'])) {
        $errors[] = 'آدرس برنامه باید یک URL معتبر با http یا https باشد.';
        return $defaultUrl;
    }
    return rtrim($url, '/');
}

function normalizeDbPrefix(string $rawPrefix, array &$errors): string
{
    $prefix = trim($rawPrefix);
    if ($prefix === '') {
        return 'selo_';
    }
    if (!preg_match('/^[A-Za-z][A-Za-z0-9_]{0,31}$/', $prefix)) {
        $errors[] = 'پیشوند جداول نامعتبر است. فقط حروف، عدد و _ مجاز است (حداکثر ۳۲ کاراکتر و شروع با حرف).';
        return 'selo_';
    }
    return strtolower($prefix);
}
