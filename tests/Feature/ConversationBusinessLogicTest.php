<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Auth;
use Tests\Support\Fixtures;
use Tests\Support\HttpIntegrationTestCase;

final class ConversationBusinessLogicTest extends HttpIntegrationTestCase
{
    public function testStartingSameConversationReturnsOneStableConversationId(): void
    {
        $first = Fixtures::createUser($this->pdo, $this->config, 'start_first');
        $second = Fixtures::createUser($this->pdo, $this->config, 'start_second');
        $token = Auth::issueToken(['id' => $first], $this->config);

        $forward = $this->http->request('POST', '/api/conversations', ['user_id' => $second], $token);
        $reverse = $this->http->request('POST', '/api/conversations', ['user_id' => $second], $token);

        self::assertSame(200, $forward['status'], $forward['body']);
        self::assertSame(200, $reverse['status'], $reverse['body']);
        self::assertSame($forward['json']['data']['conversation_id'] ?? null, $reverse['json']['data']['conversation_id'] ?? null);

        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM ' . $this->config['db']['prefix'] . 'conversations WHERE user_one_id = ? AND user_two_id = ?');
        $stmt->execute([min($first, $second), max($first, $second)]);
        self::assertSame(1, (int)$stmt->fetchColumn());
    }

    public function testCannotStartConversationWithSelf(): void
    {
        $user = Fixtures::createUser($this->pdo, $this->config, 'start_self');
        $response = $this->http->request(
            'POST',
            '/api/conversations',
            ['user_id' => $user],
            Auth::issueToken(['id' => $user], $this->config)
        );

        self::assertSame(422, $response['status'], $response['body']);
        self::assertSame(0, (int)$this->pdo->query('SELECT COUNT(*) FROM ' . $this->config['db']['prefix'] . 'conversations')->fetchColumn());
    }
}
