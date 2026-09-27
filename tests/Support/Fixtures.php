<?php
declare(strict_types=1);

namespace Tests\Support;

use PDO;

final class Fixtures
{
    public static function createUser(PDO $pdo, array $config, string $username, string $password = 'Strong!Pass1'): int
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare('INSERT INTO ' . $config['db']['prefix'] . 'users (full_name, username, email, password_hash, language, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute(['Test ' . $username, $username, $username . '@gmail.com', password_hash($password, PASSWORD_BCRYPT), 'en', $now, $now]);
        return (int)$pdo->lastInsertId();
    }

    public static function createConversation(PDO $pdo, array $config, int $firstUserId, int $secondUserId): int
    {
        $stmt = $pdo->prepare('INSERT INTO ' . $config['db']['prefix'] . 'conversations (user_one_id, user_two_id, created_at) VALUES (?, ?, ?)');
        $stmt->execute([min($firstUserId, $secondUserId), max($firstUserId, $secondUserId), date('Y-m-d H:i:s')]);
        return (int)$pdo->lastInsertId();
    }

    public static function createGroup(PDO $pdo, array $config, int $ownerId, string $title = 'Test group', string $privacy = 'private'): int
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare('INSERT INTO ' . $config['db']['prefix'] . 'groups (owner_user_id, title, privacy_type, created_at, updated_at) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$ownerId, $title, $privacy, $now, $now]);
        $id = (int)$pdo->lastInsertId();
        self::addMember($pdo, $config, $id, $ownerId, 'owner');
        return $id;
    }

    public static function addMember(PDO $pdo, array $config, int $groupId, int $userId, string $role = 'member', string $status = 'active'): void
    {
        $stmt = $pdo->prepare('INSERT INTO ' . $config['db']['prefix'] . 'group_members (group_id, user_id, role, status, joined_at, removed_at) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$groupId, $userId, $role, $status, date('Y-m-d H:i:s'), $status === 'removed' ? date('Y-m-d H:i:s') : null]);
    }

    public static function sendDirectMessage(PDO $pdo, array $config, int $conversationId, int $senderId, int $recipientId, string $body = 'Hello'): int
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare('INSERT INTO ' . $config['db']['prefix'] . 'messages (conversation_id, sender_id, recipient_id, type, body, created_at) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$conversationId, $senderId, $recipientId, 'text', $body, $now]);
        return (int)$pdo->lastInsertId();
    }
}
