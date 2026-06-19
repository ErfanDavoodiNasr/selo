<?php

use App\Core\SecurityHeaders;
use Illuminate\Support\Facades\Route;

Route::fallback(function () {
    global $config;

    if (!is_array($config) || empty($config['installed'])) {
        $prefix = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
        $prefix = $prefix === '/' ? '' : $prefix;
        return redirect($prefix . '/install/');
    }

    $realtimeMode = strtolower(trim((string)($config['realtime']['mode'] ?? 'auto')));
    if (!in_array($realtimeMode, ['auto', 'sse', 'poll'], true)) {
        $realtimeMode = 'auto';
    }

    $pollIntervalMs = max(1000, min(10000, (int)($config['realtime']['sse_poll_min_ms'] ?? 3500)));

    return response()
        ->view('app', [
            'basePath' => rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/') === '/' ? '' : rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/'),
            'seloConfig' => [
                'baseUrl' => (string)($config['app']['url'] ?? ''),
                'basePath' => rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/') === '/' ? '' : rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/'),
                'app' => [
                    'enable_service_worker' => (bool)($config['app']['enable_service_worker'] ?? true),
                ],
                'realtime' => [
                    'mode' => $realtimeMode,
                    'poll_interval_ms' => $pollIntervalMs,
                ],
            ],
        ])
        ->withHeaders(SecurityHeaders::webHeaders());
});
