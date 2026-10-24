#!/usr/bin/env php
<?php
declare(strict_types=1);

/**
 * HTTP API latency bench against a running SELO server.
 * Usage:
 *   php scripts/perf/bench-api.php --base=http://127.0.0.1:8088 --runs=11
 */

define('BASE_PATH', dirname(__DIR__, 2));

$base = 'http://127.0.0.1:8088';
$runs = 11;
$user = 'user1';
$pass = 'Strong!Pass1';
foreach (array_slice($argv, 1) as $arg) {
    if (preg_match('/^--base=(.+)$/', $arg, $m)) {
        $base = rtrim($m[1], '/');
    }
    if (preg_match('/^--runs=(\d+)$/', $arg, $m)) {
        $runs = max(3, (int)$m[1]);
    }
    if (preg_match('/^--user=(.+)$/', $arg, $m)) {
        $user = $m[1];
    }
}

function request(string $method, string $url, ?array $json = null, array $headers = [], ?string &$cookieJar = null): array
{
    $ch = curl_init($url);
    $hdrs = array_merge(['Accept: application/json'], $headers);
    $body = null;
    if ($json !== null) {
        $body = json_encode($json, JSON_UNESCAPED_UNICODE);
        $hdrs[] = 'Content-Type: application/json';
    }
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_HTTPHEADER => $hdrs,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_COOKIEJAR => $cookieJar,
        CURLOPT_COOKIEFILE => $cookieJar,
    ]);
    $t0 = microtime(true);
    $raw = curl_exec($ch);
    $ms = (microtime(true) - $t0) * 1000;
    if ($raw === false) {
        $err = curl_error($ch);
        curl_close($ch);
        return ['ok' => false, 'status' => 0, 'ms' => $ms, 'error' => $err, 'bytes' => 0];
    }
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    $respBody = substr($raw, $headerSize);
    return ['ok' => true, 'status' => $status, 'ms' => $ms, 'bytes' => strlen($respBody), 'body' => $respBody];
}

function stats(array $samples): array
{
    sort($samples);
    $n = count($samples);
    $median = $samples[(int)floor(($n - 1) / 2)];
    $p95 = $samples[(int)floor(($n - 1) * 0.95)];
    $p99 = $samples[(int)floor(($n - 1) * 0.99)];
    return [
        'n' => $n,
        'min' => round(min($samples), 2),
        'median' => round($median, 2),
        'p95' => round($p95, 2),
        'p99' => round($p99, 2),
        'max' => round(max($samples), 2),
        'mean' => round(array_sum($samples) / $n, 2),
    ];
}

$cookieJar = tempnam(sys_get_temp_dir(), 'selo-perf-cookie-');
$login = request('POST', $base . '/api/login', ['identifier' => $user, 'password' => $pass], [], $cookieJar);
if (($login['status'] ?? 0) !== 200) {
    // try register then login
    request('POST', $base . '/api/register', [
        'full_name' => 'Perf User',
        'username' => $user,
        'email' => $user . '@gmail.com',
        'password' => $pass,
    ], [], $cookieJar);
    $login = request('POST', $base . '/api/login', ['identifier' => $user, 'password' => $pass], [], $cookieJar);
}
if (($login['status'] ?? 0) !== 200) {
    fwrite(STDERR, "Login failed: " . json_encode($login) . "\n");
    exit(1);
}
$loginJson = json_decode((string)$login['body'], true);
$token = $loginJson['token'] ?? $loginJson['data']['token'] ?? null;
$authHeaders = $token ? ['Authorization: Bearer ' . $token] : [];

// Extract CSRF from cookies if present
$csrf = null;
if (is_file($cookieJar)) {
    foreach (file($cookieJar) as $line) {
        if (str_contains($line, 'selo_csrf') || str_contains($line, 'XSRF')) {
            $parts = preg_split('/\s+/', trim($line));
            $csrf = $parts[count($parts) - 1] ?? null;
        }
    }
}
if ($csrf) {
    $authHeaders[] = 'X-CSRF-Token: ' . $csrf;
}

$endpoints = [
    ['GET', '/api/me', null],
    ['GET', '/api/conversations', null],
    ['GET', '/api/unread-count', null],
    ['GET', '/api/poll?last_message_id=0', null],
    ['GET', '/api/users/search?q=user', null],
    ['GET', '/api/groups/search?q=Group', null],
];

// Discover a conversation id
$convList = request('GET', $base . '/api/conversations', null, $authHeaders, $cookieJar);
$convJson = json_decode((string)($convList['body'] ?? ''), true);
$conversationId = null;
if (is_array($convJson)) {
    $items = $convJson['conversations'] ?? $convJson['data']['conversations'] ?? $convJson['data'] ?? [];
    if (is_array($items) && isset($items[0]['id'])) {
        $conversationId = (int)$items[0]['id'];
    } elseif (is_array($items) && isset($items[0]['conversation_id'])) {
        $conversationId = (int)$items[0]['conversation_id'];
    }
}
if ($conversationId) {
    $endpoints[] = ['GET', '/api/messages?conversation_id=' . $conversationId . '&limit=50', null];
}

$results = [];
foreach ($endpoints as [$method, $path, $body]) {
    $samples = [];
    $status = null;
    $bytes = null;
    for ($i = 0; $i < $runs; $i++) {
        $r = request($method, $base . $path, $body, $authHeaders, $cookieJar);
        $samples[] = $r['ms'];
        $status = $r['status'];
        $bytes = $r['bytes'];
    }
    $results[] = [
        'endpoint' => $method . ' ' . $path,
        'status' => $status,
        'bytes' => $bytes,
        'latency_ms' => stats($samples),
    ];
    fwrite(STDOUT, sprintf(
        "%-55s status=%s median=%.1fms p95=%.1fms bytes=%s\n",
        $method . ' ' . $path,
        (string)$status,
        stats($samples)['median'],
        stats($samples)['p95'],
        (string)$bytes
    ));
}

// Bootstrap / HTML shell
$htmlSamples = [];
for ($i = 0; $i < $runs; $i++) {
    $r = request('GET', $base . '/', null, [], $cookieJar);
    $htmlSamples[] = $r['ms'];
}
$results[] = [
    'endpoint' => 'GET / (SPA shell)',
    'status' => 200,
    'latency_ms' => stats($htmlSamples),
];
fwrite(STDOUT, sprintf("GET / shell median=%.1fms p95=%.1fms\n", stats($htmlSamples)['median'], stats($htmlSamples)['p95']));

$out = BASE_PATH . '/docs/perf/_bench-api-latest.json';
if (!is_dir(dirname($out))) {
    mkdir(dirname($out), 0775, true);
}
file_put_contents($out, json_encode([
    'base' => $base,
    'runs' => $runs,
    'at' => date('c'),
    'results' => $results,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
fwrite(STDOUT, "Wrote {$out}\n");
@unlink($cookieJar);
