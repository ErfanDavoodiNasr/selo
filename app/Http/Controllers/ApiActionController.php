<?php
declare(strict_types=1);


namespace App\Http\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\JsonExit;
use App\Core\LogContext;
use App\Core\Logger;
use App\Core\SecurityHeaders;
use Illuminate\Http\Response as LaravelResponse;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Throwable;

class ApiActionController
{
    public static function call(callable $handler): SymfonyResponse
    {
        global $config;

        if (!is_array($config) || empty($config['installed'])) {
            return response()->json([
                'ok' => false,
                'error' => 'Application is not installed.',
            ], 503, SecurityHeaders::apiHeaders());
        }

        Auth::requireConfiguredJwtSecret($config);
        Auth::clearRequestState();

        LogContext::setIsApi(true);
        Logger::info('request_start', [], 'api');
        Database::init($config);

        ob_start();
        try {
            $handler();
            $content = ob_get_clean();
            $status = http_response_code() ?: 200;
        } catch (JsonExit $exit) {
            $content = ob_get_clean();
            $status = $exit->statusCode() ?: (http_response_code() ?: 200);
        } catch (Throwable $throwable) {
            if (ob_get_level() > 0) {
                ob_end_clean();
            }
            Logger::error('api_exception', [
                'message' => $throwable->getMessage(),
                'type' => $throwable::class,
            ], 'api');
            return response()->json([
                'ok' => false,
                'error' => 'خطای سرور.',
            ], 500, SecurityHeaders::apiHeaders());
        }

        return new LaravelResponse($content, $status, array_merge(
            SecurityHeaders::apiHeaders(),
            ['Content-Type' => self::contentTypeFromHeaders() ?: 'application/json; charset=UTF-8']
        ));
    }

    private static function contentTypeFromHeaders(): ?string
    {
        foreach (headers_list() as $header) {
            if (stripos($header, 'Content-Type:') === 0) {
                return trim(substr($header, strlen('Content-Type:')));
            }
        }

        return null;
    }
}
