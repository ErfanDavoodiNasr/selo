<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Auth;
use Tests\Support\Fixtures;
use Tests\Support\HttpIntegrationTestCase;

final class MessageBusinessLogicTest extends HttpIntegrationTestCase
{
    public function testRetryingDirectMessageWithSameClientIdDoesNotDuplicateIt(): void
    {
        $sender = Fixtures::createUser($this->pdo, $this->config, 'retry_sender');
        $recipient = Fixtures::createUser($this->pdo, $this->config, 'retry_recipient');
        $conversation = Fixtures::createConversation($this->pdo, $this->config, $sender, $recipient);
        $token = Auth::issueToken(['id' => $sender], $this->config);
        $payload = [
            'conversation_id' => $conversation,
            'body' => 'ارسال تکراری پس از timeout',
            'client_id' => 'retry-message-001',
        ];

        $first = $this->http->request('POST', '/api/messages', $payload, $token);
        $retry = $this->http->request('POST', '/api/messages', $payload, $token);

        self::assertSame(200, $first['status'], $first['body']);
        self::assertSame(200, $retry['status'], $retry['body']);
        self::assertSame($first['json']['data']['message_id'] ?? null, $retry['json']['data']['message_id'] ?? null);
        self::assertTrue($retry['json']['data']['deduped'] ?? false);

        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM ' . $this->config['db']['prefix'] . 'messages WHERE sender_id = ? AND conversation_id = ? AND client_id = ?');
        $stmt->execute([$sender, $conversation, $payload['client_id']]);
        self::assertSame(1, (int)$stmt->fetchColumn());
    }

    public function testMessageBodyBoundaryRejectsMoreThanFourThousandCharacters(): void
    {
        $sender = Fixtures::createUser($this->pdo, $this->config, 'long_body_sender');
        $recipient = Fixtures::createUser($this->pdo, $this->config, 'long_body_peer');
        $conversation = Fixtures::createConversation($this->pdo, $this->config, $sender, $recipient);

        $response = $this->http->request(
            'POST',
            '/api/messages',
            ['conversation_id' => $conversation, 'body' => str_repeat('x', 4001)],
            Auth::issueToken(['id' => $sender], $this->config)
        );

        self::assertSame(422, $response['status'], $response['body']);
    }
}
