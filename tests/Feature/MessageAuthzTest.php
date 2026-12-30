<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Auth;
use Tests\Support\Fixtures;
use Tests\Support\HttpIntegrationTestCase;

final class MessageAuthzTest extends HttpIntegrationTestCase
{
    public function testRemovedMemberCannotEditOwnGroupMessage(): void
    {
        $owner = Fixtures::createUser($this->pdo, $this->config, 'editowner');
        $member = Fixtures::createUser($this->pdo, $this->config, 'editremoved');
        $group = Fixtures::createGroup($this->pdo, $this->config, $owner);
        Fixtures::addMember($this->pdo, $this->config, $group, $member);
        $this->pdo->prepare('INSERT INTO ' . $this->config['db']['prefix'] . 'messages (group_id, sender_id, type, body, created_at) VALUES (?, ?, ?, ?, NOW())')->execute([$group, $member, 'text', 'original']);
        $message = (int)$this->pdo->lastInsertId();
        $this->pdo->prepare('UPDATE ' . $this->config['db']['prefix'] . 'group_members SET status = ? WHERE group_id = ? AND user_id = ?')->execute(['removed', $group, $member]);
        $response = $this->http->request('POST', '/api/messages/edit', ['message_id' => $message, 'body' => 'changed'], Auth::issueToken(['id' => $member], $this->config));
        self::assertSame(403, $response['status'], $response['body']);
    }

    public function testCannotReplyToDeletedMessage(): void
    {
        $first = Fixtures::createUser($this->pdo, $this->config, 'replyfirst');
        $second = Fixtures::createUser($this->pdo, $this->config, 'replysecond');
        $conversation = Fixtures::createConversation($this->pdo, $this->config, $first, $second);
        $message = Fixtures::sendDirectMessage($this->pdo, $this->config, $conversation, $first, $second);
        $this->pdo->prepare('UPDATE ' . $this->config['db']['prefix'] . 'messages SET is_deleted_for_all = 1 WHERE id = ?')->execute([$message]);
        $response = $this->http->request('POST', '/api/messages', ['conversation_id' => $conversation, 'body' => 'reply', 'reply_to_message_id' => $message], Auth::issueToken(['id' => $second], $this->config));
        self::assertSame(422, $response['status'], $response['body']);
    }

    public function testCannotPinMessageFromAnotherConversation(): void
    {
        $first = Fixtures::createUser($this->pdo, $this->config, 'pinfirst');
        $second = Fixtures::createUser($this->pdo, $this->config, 'pinsecond');
        $third = Fixtures::createUser($this->pdo, $this->config, 'pinthird');
        $target = Fixtures::createConversation($this->pdo, $this->config, $first, $second);
        $foreign = Fixtures::createConversation($this->pdo, $this->config, $first, $third);
        $foreignMessage = Fixtures::sendDirectMessage($this->pdo, $this->config, $foreign, $first, $third);
        $response = $this->http->request('PATCH', '/api/conversations/settings', ['chat_type' => 'direct', 'chat_id' => $target, 'pinned_message_id' => $foreignMessage], Auth::issueToken(['id' => $first], $this->config));
        self::assertSame(422, $response['status'], $response['body']);
    }

    public function testEditingMessageToItsCurrentTextSucceeds(): void
    {
        $sender = Fixtures::createUser($this->pdo, $this->config, 'editunchanged');
        $recipient = Fixtures::createUser($this->pdo, $this->config, 'editpeer');
        $conversation = Fixtures::createConversation($this->pdo, $this->config, $sender, $recipient);
        $message = Fixtures::sendDirectMessage($this->pdo, $this->config, $conversation, $sender, $recipient, 'unchanged text');

        $response = $this->http->request(
            'POST',
            '/api/messages/edit',
            ['message_id' => $message, 'body' => 'unchanged text'],
            Auth::issueToken(['id' => $sender], $this->config)
        );

        self::assertSame(200, $response['status'], $response['body']);
        self::assertSame('unchanged text', $response['json']['data']['body'] ?? null);
    }

    public function testConversationDeleteForEveryoneOnlyDeletesCallersMessages(): void
    {
        $first = Fixtures::createUser($this->pdo, $this->config, 'deletefirst');
        $second = Fixtures::createUser($this->pdo, $this->config, 'deletesecond');
        $conversation = Fixtures::createConversation($this->pdo, $this->config, $first, $second);
        $own = Fixtures::sendDirectMessage($this->pdo, $this->config, $conversation, $first, $second, 'own');
        $peer = Fixtures::sendDirectMessage($this->pdo, $this->config, $conversation, $second, $first, 'peer');
        $response = $this->http->request('POST', '/api/conversations/delete-for-everyone', ['conversation_id' => $conversation], Auth::issueToken(['id' => $first], $this->config));
        self::assertSame(200, $response['status'], $response['body']);
        $states = $this->pdo->query('SELECT id, is_deleted_for_all FROM ' . $this->config['db']['prefix'] . 'messages WHERE id IN (' . $own . ',' . $peer . ') ORDER BY id')->fetchAll();
        self::assertSame(1, (int)$states[0]['is_deleted_for_all']);
        self::assertSame(0, (int)$states[1]['is_deleted_for_all']);
    }
}
