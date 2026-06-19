<?php

namespace App\Core;

class MessageAccessService
{
    public static function requireReadableMessage($pdo, array $config, int $messageId, int $userId): ?array
    {
        $stmt = $pdo->prepare('SELECT m.id, m.conversation_id, m.group_id, m.sender_id, m.is_deleted_for_all,
                su.full_name AS sender_name,
                c.user_one_id, c.user_two_id,
                gm.user_id AS member_id
            FROM ' . $config['db']['prefix'] . 'messages m
            JOIN ' . $config['db']['prefix'] . 'users su ON su.id = m.sender_id
            LEFT JOIN ' . $config['db']['prefix'] . 'conversations c ON c.id = m.conversation_id
            LEFT JOIN ' . $config['db']['prefix'] . 'group_members gm ON gm.group_id = m.group_id AND gm.user_id = ? AND gm.status = ?
            WHERE m.id = ? LIMIT 1');
        $stmt->execute([$userId, 'active', $messageId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        if ((int)$row['is_deleted_for_all'] === 1) {
            return null;
        }
        $del = $pdo->prepare('SELECT 1 FROM ' . $config['db']['prefix'] . 'message_deletions WHERE message_id = ? AND user_id = ? LIMIT 1');
        $del->execute([$messageId, $userId]);
        if ($del->fetch()) {
            return null;
        }
        if ($row['conversation_id'] !== null) {
            if ((int)$row['user_one_id'] !== $userId && (int)$row['user_two_id'] !== $userId) {
                return null;
            }
        } elseif ($row['group_id'] !== null) {
            if (empty($row['member_id'])) {
                return null;
            }
        } else {
            return null;
        }
        return $row;
    }
}
