<?php

namespace App\Core;

class RequestGuard
{
    public static function guardWrite(array $config, string $endpoint, int $userId): void
    {
        self::enforceBodyLimit($config, $endpoint);
        if (RateLimiter::endpointIsLimited($config, $endpoint, $userId)) {
            Response::json(['ok' => false, 'error' => 'درخواست‌ها بیش از حد مجاز است. کمی بعد تلاش کنید.'], 429);
        }
        RateLimiter::hitEndpoint($config, $endpoint, $userId);
    }

    public static function enforceBodyLimit(array $config, string $endpoint): void
    {
        $max = (int)($config['rate_limits']['max_body_bytes'][$endpoint] ?? 0);
        if ($max <= 0) {
            return;
        }
        if (Request::contentLength() > $max) {
            Response::json(['ok' => false, 'error' => 'حجم درخواست بیش از حد مجاز است.'], 413);
        }
    }

    public static function enforceArrayLimit(array $config, string $key, array $items): void
    {
        $max = (int)($config['rate_limits']['max_array_items'][$key] ?? 0);
        if ($max <= 0) {
            return;
        }
        if (count($items) > $max) {
            Response::json(['ok' => false, 'error' => 'تعداد آیتم‌های درخواست بیش از حد مجاز است.'], 422);
        }
    }
}
