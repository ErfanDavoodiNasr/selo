<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Auth;
use Tests\Support\Fixtures;
use Tests\Support\HttpIntegrationTestCase;

final class AdversarialAuthzTest extends HttpIntegrationTestCase
{
    public function testUnauthenticatedCannotListConversations(): void
    {
        $response = $this->http->request('GET', '/api/conversations');
        self::assertSame(401, $response['status'], $response['body']);
    }

    public function testCannotReadForeignDirectMessages(): void
    {
        $first = Fixtures::createUser($this->pdo, $this->config, 'idorfirst');
        $second = Fixtures::createUser($this->pdo, $this->config, 'idorsecond');
        $outsider = Fixtures::createUser($this->pdo, $this->config, 'idoroutsider');
        $conversation = Fixtures::createConversation($this->pdo, $this->config, $first, $second);
        Fixtures::sendDirectMessage($this->pdo, $this->config, $conversation, $first, $second, 'secret');
        $response = $this->http->request(
            'GET',
            '/api/messages?conversation_id=' . $conversation,
            null,
            Auth::issueToken(['id' => $outsider], $this->config)
        );
        self::assertSame(403, $response['status'], $response['body']);
    }

    public function testCannotReactToForeignConversationMessage(): void
    {
        $first = Fixtures::createUser($this->pdo, $this->config, 'reactfirst');
        $second = Fixtures::createUser($this->pdo, $this->config, 'reactsecond');
        $outsider = Fixtures::createUser($this->pdo, $this->config, 'reactoutsider');
        $conversation = Fixtures::createConversation($this->pdo, $this->config, $first, $second);
        $message = Fixtures::sendDirectMessage($this->pdo, $this->config, $conversation, $first, $second);
        $response = $this->http->request(
            'PUT',
            '/api/messages/' . $message . '/reaction',
            ['emoji' => '👍'],
            Auth::issueToken(['id' => $outsider], $this->config)
        );
        self::assertSame(403, $response['status'], $response['body']);
    }

    public function testCannotDeleteSomeoneElsesMessageForEveryone(): void
    {
        $first = Fixtures::createUser($this->pdo, $this->config, 'delfirst');
        $second = Fixtures::createUser($this->pdo, $this->config, 'delsecond');
        $conversation = Fixtures::createConversation($this->pdo, $this->config, $first, $second);
        $message = Fixtures::sendDirectMessage($this->pdo, $this->config, $conversation, $first, $second);
        $response = $this->http->request(
            'POST',
            '/api/messages/delete-for-everyone',
            ['message_id' => $message],
            Auth::issueToken(['id' => $second], $this->config)
        );
        self::assertSame(403, $response['status'], $response['body']);
        $stillThere = (int)$this->pdo->query('SELECT is_deleted_for_all FROM ' . $this->config['db']['prefix'] . 'messages WHERE id = ' . $message)->fetchColumn();
        self::assertSame(0, $stillThere);
    }

    public function testOwnerCannotLeaveGroup(): void
    {
        $owner = Fixtures::createUser($this->pdo, $this->config, 'stayowner');
        $group = Fixtures::createGroup($this->pdo, $this->config, $owner);
        $response = $this->http->request(
            'POST',
            '/api/groups/' . $group . '/leave',
            [],
            Auth::issueToken(['id' => $owner], $this->config)
        );
        self::assertSame(422, $response['status'], $response['body']);
    }

    public function testTamperedJwtIsRejected(): void
    {
        $user = Fixtures::createUser($this->pdo, $this->config, 'tamperuser');
        $token = Auth::issueToken(['id' => $user], $this->config);
        $parts = explode('.', $token);
        $payload = json_decode(rtrim(strtr(base64_decode($parts[1]), '-_', '+/'), '='), true);
        $payload['sub'] = $user + 999;
        $parts[1] = rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');
        $tampered = implode('.', $parts);
        $response = $this->http->request('GET', '/api/me', null, $tampered);
        self::assertSame(401, $response['status'], $response['body']);
    }

    public function testExpiredJwtIsRejected(): void
    {
        $user = Fixtures::createUser($this->pdo, $this->config, 'expireduser');
        $token = Auth::issueToken(['id' => $user], $this->config);
        $parts = explode('.', $token);
        $payload = json_decode(\App\Core\Utils::base64UrlDecode($parts[1]), true);
        self::assertIsArray($payload);
        $payload['exp'] = time() - 120;
        $header = $parts[0];
        $newPayload = \App\Core\Utils::base64UrlEncode((string)json_encode($payload));
        $signature = \App\Core\Utils::base64UrlEncode(hash_hmac('sha256', $header . '.' . $newPayload, $this->config['app']['jwt_secret'], true));
        $expired = $header . '.' . $newPayload . '.' . $signature;
        $client = new \Tests\Support\HttpClient();
        $response = $client->request('GET', '/api/me', null, $expired);
        self::assertSame(401, $response['status'], $response['body']);
    }

    public function testCrossGroupMessageSendDenied(): void
    {
        $owner = Fixtures::createUser($this->pdo, $this->config, 'xgroupowner');
        $outsider = Fixtures::createUser($this->pdo, $this->config, 'xgroupoutsider');
        $group = Fixtures::createGroup($this->pdo, $this->config, $owner);
        $response = $this->http->request(
            'POST',
            '/api/groups/' . $group . '/messages',
            ['body' => 'intrusion'],
            Auth::issueToken(['id' => $outsider], $this->config)
        );
        self::assertContains($response['status'], [403, 404], $response['body']);
    }

    public function testPasswordChangeWithWrongCurrentPasswordFails(): void
    {
        $client = $this->register('wrongpwuser');
        $response = $client->request('POST', '/api/me', [
            'full_name' => 'Test User',
            'username' => 'wrongpwuser',
            'email' => 'wrongpwuser@gmail.com',
            'current_password' => 'NotTheRight1!',
            'password' => 'Another!Pass1',
        ], null, ['X-CSRF-Token' => (string)$client->csrf()]);
        self::assertSame(422, $response['status'], $response['body']);
    }

    public function testDeleteForMeDoesNotHideMessageFromPeer(): void
    {
        $first = Fixtures::createUser($this->pdo, $this->config, 'hideme1');
        $second = Fixtures::createUser($this->pdo, $this->config, 'hideme2');
        $conversation = Fixtures::createConversation($this->pdo, $this->config, $first, $second);
        $message = Fixtures::sendDirectMessage($this->pdo, $this->config, $conversation, $first, $second, 'visible');
        $response = $this->http->request(
            'POST',
            '/api/messages/delete-for-me',
            ['message_id' => $message],
            Auth::issueToken(['id' => $first], $this->config)
        );
        self::assertSame(200, $response['status'], $response['body']);
        $peerList = $this->http->request(
            'GET',
            '/api/messages?conversation_id=' . $conversation,
            null,
            Auth::issueToken(['id' => $second], $this->config)
        );
        self::assertSame(200, $peerList['status'], $peerList['body']);
        $ids = array_map(static fn($m) => (int)$m['id'], $peerList['json']['data'] ?? []);
        self::assertContains($message, $ids);
    }
}
