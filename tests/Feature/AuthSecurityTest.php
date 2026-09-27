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
}
