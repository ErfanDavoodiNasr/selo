<?php
declare(strict_types=1);

namespace Tests\Feature;

use Tests\Support\HttpIntegrationTestCase;

final class AuthSecurityTest extends HttpIntegrationTestCase
{
    public function testRegisterAndLoginIssueAuthenticatedCookies(): void
    {
        $client = $this->register('aliceauth');
        $response = $client->request('GET', '/api/me');
        self::assertSame(200, $response['status'], $response['body']);
        self::assertTrue($response['json']['ok']);

        $login = new \Tests\Support\HttpClient();
        $response = $login->request('POST', '/api/login', ['identifier' => 'aliceauth', 'password' => 'Strong!Pass1']);
        self::assertSame(200, $response['status'], $response['body']);
        self::assertNotNull($login->csrf());
    }

    public function testPasswordChangeRequiresCurrentPassword(): void
    {
        $client = $this->register('passworduser');
        $response = $client->request('POST', '/api/me', [
            'full_name' => 'Test User',
            'username' => 'passworduser',
            'email' => 'passworduser@gmail.com',
            'password' => 'Another!Pass1',
        ], null, ['X-CSRF-Token' => (string)$client->csrf()]);
        self::assertSame(422, $response['status'], $response['body']);
    }

    public function testLoginRevokesPriorRefreshTokens(): void
    {
        $this->register('refreshuser');
        $response = $this->http->request('POST', '/api/login', ['identifier' => 'refreshuser', 'password' => 'Strong!Pass1']);
        self::assertSame(200, $response['status'], $response['body']);
        $table = $this->config['db']['prefix'] . 'refresh_tokens';
        $rows = $this->pdo->query('SELECT revoked_at FROM ' . $table . ' ORDER BY id')->fetchAll();
        self::assertCount(2, $rows);
        self::assertNotNull($rows[0]['revoked_at']);
        self::assertNull($rows[1]['revoked_at']);
    }

    public function testCookieAuthenticatedWritesRequireMatchingCsrfToken(): void
    {
        $client = $this->register('csrfguard');

        $missing = $client->request('POST', '/api/me', ['full_name' => 'Updated Name']);
        self::assertSame(403, $missing['status'], $missing['body']);

        $mismatched = $client->request(
            'POST',
            '/api/me',
            ['full_name' => 'Updated Name'],
            null,
            ['X-CSRF-Token' => 'not-the-cookie-token']
        );
        self::assertSame(403, $mismatched['status'], $mismatched['body']);

        $valid = $client->request(
            'POST',
            '/api/me',
            [
                'full_name' => 'Updated Name',
                'username' => 'csrfguard',
                'email' => 'csrfguard@gmail.com',
            ],
            null,
            ['X-CSRF-Token' => (string)$client->csrf()]
        );
        self::assertSame(200, $valid['status'], $valid['body']);
    }

    public function testAuthCookiesAndApiResponsesHaveSecurityHeaders(): void
    {
        $client = new \Tests\Support\HttpClient();
        $response = $client->request('POST', '/api/register', [
            'full_name' => 'Cookie Guard',
            'username' => 'cookieguard',
            'email' => 'cookieguard@gmail.com',
            'password' => 'Strong!Pass1',
        ]);
        self::assertSame(200, $response['status'], $response['body']);

        $cookies = array_values(array_filter($response['headers'], static fn(string $line): bool => stripos($line, 'Set-Cookie:') === 0));
        $cookieHeader = implode("\n", $cookies);
        self::assertMatchesRegularExpression('/selo_token=.*HttpOnly.*SameSite=Lax/i', $cookieHeader);
        self::assertMatchesRegularExpression('/selo_refresh=.*HttpOnly.*SameSite=Strict/i', $cookieHeader);
        self::assertMatchesRegularExpression('/selo_csrf=.*SameSite=Lax/i', $cookieHeader);

        $me = $client->request('GET', '/api/me');
        $headers = implode("\n", $me['headers']);
        self::assertStringContainsString('X-Content-Type-Options: nosniff', $headers);
        self::assertStringContainsString("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'", $headers);
    }
}
