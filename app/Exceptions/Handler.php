<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class Handler extends ExceptionHandler
{
    protected $dontReport = [];

    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    public function render($request, Throwable $e)
    {
        if ($this->isApiRequest($request)) {
            $status = 500;
            if ($e instanceof HttpExceptionInterface) {
                $status = $e->getStatusCode();
            }
            if ($status < 400 || $status > 599) {
                $status = 500;
            }

            $message = $status >= 500
                ? 'خطای سرور.'
                : ($e->getMessage() !== '' ? $e->getMessage() : 'درخواست نامعتبر است.');

            return response()->json(['ok' => false, 'error' => $message], $status);
        }

        return parent::render($request, $e);
    }

    private function isApiRequest(Request $request): bool
    {
        $path = ltrim($request->path(), '/');

        return str_starts_with($path, 'api/') || $path === 'api';
    }
}
