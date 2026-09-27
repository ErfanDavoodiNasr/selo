<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\MessageAccessService;
use Tests\Support\ControllerTestCase;
use Tests\Support\Fixtures;

final class MessageAccessServiceTest extends ControllerTestCase
{
    public function testOnlyActiveGroupMembersCanReadMessages(): void
    {
        $owner = Fixtures::createUser($this->pdo, $this->config, 'owner');
        $formerMember = Fixtures::createUser($this->pdo, $this->config, 'former');
        $group = Fixtures::createGroup($this->pdo, $this->config, $owner);
        Fixtures::addMember($this->pdo, $this->config, $group, $formerMember, 'member', 'removed');
        $this->pdo->prepare('INSERT INTO ' . $this->config['db']['prefix'] . 'messages (group_id, sender_id, type, body, created_at) VALUES (?, ?, ?, ?, NOW())')->execute([$group, $owner, 'text', 'secret']);
        $messageId = (int)$this->pdo->lastInsertId();
        self::assertNull(MessageAccessService::requireReadableMessage($this->pdo, $this->config, $messageId, $formerMember));
    }

    public function testDeletedMessagesAreNotReadable(): void
    {
        $first = Fixtures::createUser($this->pdo, $this->config, 'first');
        $second = Fixtures::createUser($this->pdo, $this->config, 'second');
        $conversation = Fixtures::createConversation($this->pdo, $this->config, $first, $second);
        $message = Fixtures::sendDirectMessage($this->pdo, $this->config, $conversation, $first, $second);
        $this->pdo->prepare('UPDATE ' . $this->config['db']['prefix'] . 'messages SET is_deleted_for_all = 1 WHERE id = ?')->execute([$message]);
        self::assertNull(MessageAccessService::requireReadableMessage($this->pdo, $this->config, $message, $second));
    }
}
