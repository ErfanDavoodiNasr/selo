<?php
declare(strict_types=1);

namespace Tests\Support;

final class HttpClient
{
    private array $cookies = [];

    public function request(string $method, string $path, ?array $json = null, ?string $bearer = null, array $headers = []): array
    {
        $requestHeaders = ['Accept: application/json'];
        if ($json !== null) {
            $requestHeaders[] = 'Content-Type: application/json';
        }
        if ($bearer !== null) {
            $requestHeaders[] = 'Authorization: Bearer ' . $bearer;
        }
        if ($this->cookies !== []) {
            $requestHeaders[] = 'Cookie: ' . implode('; ', array_map(fn($key, $value) => $key . '=' . $value, array_keys($this->cookies), $this->cookies));
        }
        foreach ($headers as $name => $value) {
            $requestHeaders[] = $name . ': ' . $value;
        }
        $body = $json === null ? null : json_encode($json, JSON_THROW_ON_ERROR);
        $context = stream_context_create(['http' => [
            'method' => $method,
            'header' => implode("\r\n", $requestHeaders),
            'content' => $body,
            'ignore_errors' => true,
            'timeout' => 5,
        ]]);
        $raw = file_get_contents(TestServer::url() . $path, false, $context);
        $responseHeaders = $http_response_header ?? [];
        foreach ($responseHeaders as $header) {
            if (stripos($header, 'Set-Cookie:') === 0 && preg_match('/^Set-Cookie:\s*([^=]+)=([^;]*)/i', $header, $match)) {
                $this->cookies[$match[1]] = $match[2];
            }
        }
        preg_match('/\s(\d{3})\s/', $responseHeaders[0] ?? '', $match);
        $decoded = json_decode((string)$raw, true);
        return ['status' => (int)($match[1] ?? 0), 'json' => is_array($decoded) ? $decoded : null, 'body' => (string)$raw, 'headers' => $responseHeaders];
    }

    public function csrf(): ?string
    {
        return $this->cookies['selo_csrf'] ?? null;
    }
}
