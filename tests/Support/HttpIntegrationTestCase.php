<?php
declare(strict_types=1);

namespace Tests\Support;

abstract class HttpIntegrationTestCase extends ControllerTestCase
{
    protected HttpClient $http;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        TestServer::start();
    }

    public static function tearDownAfterClass(): void
    {
        TestServer::stop();
        parent::tearDownAfterClass();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->http = new HttpClient();
    }

    protected function register(string $username, string $password = 'Strong!Pass1'): HttpClient
    {
        $client = new HttpClient();
        $response = $client->request('POST', '/api/register', [
            'full_name' => 'Test User',
            'username' => $username,
            'email' => $username . '@gmail.com',
            'password' => $password,
        ]);
        self::assertSame(200, $response['status'], $response['body']);
        return $client;
    }
}
