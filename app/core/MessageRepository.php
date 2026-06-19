<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

class MessageRepository
{
    /** @return array<int, array<string, mixed>> */
    public static function listForConversation(PDO $pdo, array $config, int $conversationId, int $userId, int $beforeId, int $limit): array
    {
        $options = ['includeRecipient' => true];
        $params = [$conversationId, $userId];
        $beforeSql = '';
        if ($beforeId > 0) {
            $beforeSql = ' AND m.id < ?';
            $params[] = $beforeId;
        }

        $sql = 'SELECT ' . self::selectColumns($options)
            . self::baseJoins($config, $options)
            . ' WHERE m.conversation_id = ?'
            . self::visibilitySql($config)
            . $beforeSql
            . ' ORDER BY m.id DESC
                LIMIT ' . $limit;

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $messages = array_reverse($stmt->fetchAll() ?: []);

        return self::normalizeRows($messages, ['nullableRecipient' => false]);
    }

    /** @param array<string, bool> $options */
    public static function selectColumns(array $options = []): string
    {
        $includeRecipient = (bool)($options['includeRecipient'] ?? true);
        $includeSenderPhoto = (bool)($options['includeSenderPhoto'] ?? false);
        $includeReplySenderPhoto = (bool)($options['includeReplySenderPhoto'] ?? false);

        $columns = 'm.id, m.group_id, m.client_id, m.type, m.body, m.media_id, m.attachments_count, m.sender_id, m.reply_to_message_id, m.forwarded_from_message_id, m.forwarded_from_sender_id, m.forwarded_from_sender_name, m.created_at';
        if ($includeRecipient) {
            $columns = 'm.id, m.conversation_id, m.group_id, m.client_id, m.type, m.body, m.media_id, m.attachments_count, m.sender_id, m.recipient_id, m.reply_to_message_id, m.forwarded_from_message_id, m.forwarded_from_sender_id, m.forwarded_from_sender_name, m.created_at';
        }

        $columns .= ',
                su.full_name AS sender_name';
        if ($includeSenderPhoto) {
            $columns .= ',
                sup.id AS sender_photo_id';
        }
        $columns .= ',
                ru.id AS reply_id, ru.type AS reply_type, ru.body AS reply_body, ru.sender_id AS reply_sender_id,
                ruser.full_name AS reply_sender_name';
        if ($includeReplySenderPhoto) {
            $columns .= ',
                rphoto.id AS reply_sender_photo_id';
        }
        $columns .= ',
                rmedia.original_name AS reply_media_name,
                mf.file_name AS media_file_name,
                mf.original_name AS media_original_name,
                mf.mime_type AS media_mime_type,
                mf.size_bytes AS media_size_bytes,
                mf.duration AS media_duration,
                mf.width AS media_width,
                mf.height AS media_height,
                mf.thumbnail_name AS media_thumbnail_name,
                mf.type AS media_type';

        return $columns;
    }

    /** @param array<string, bool> $options */
    public static function baseJoins(array $config, array $options = []): string
    {
        $prefix = $config['db']['prefix'];
        $includeSenderPhoto = (bool)($options['includeSenderPhoto'] ?? false);
        $includeReplySenderPhoto = (bool)($options['includeReplySenderPhoto'] ?? false);

        $joins = ' FROM ' . $prefix . 'messages m
                JOIN ' . $prefix . 'users su ON su.id = m.sender_id';
        if ($includeSenderPhoto) {
            $joins .= '
                LEFT JOIN ' . $prefix . 'user_profile_photos sup ON sup.id = su.active_photo_id';
        }
        $joins .= '
                LEFT JOIN ' . $prefix . 'messages ru ON ru.id = m.reply_to_message_id
                LEFT JOIN ' . $prefix . 'users ruser ON ruser.id = ru.sender_id';
        if ($includeReplySenderPhoto) {
            $joins .= '
                LEFT JOIN ' . $prefix . 'user_profile_photos rphoto ON rphoto.id = ruser.active_photo_id';
        }
        $joins .= '
                LEFT JOIN ' . $prefix . 'media_files rmedia ON rmedia.id = ru.media_id
                LEFT JOIN ' . $prefix . 'media_files mf ON mf.id = m.media_id';

        return $joins;
    }

    public static function visibilitySql(array $config): string
    {
        $prefix = $config['db']['prefix'];

        return ' AND m.is_deleted_for_all = 0
                AND NOT EXISTS (
                    SELECT 1 FROM ' . $prefix . 'message_deletions md
                    WHERE md.message_id = m.id AND md.user_id = ?
                )';
    }

    /** @param array<int, array<string, mixed>> $messages
     * @param array<string, bool> $options
     */
    public static function normalizeRows(array $messages, array $options = []): array
    {
        $nullableRecipient = (bool)($options['nullableRecipient'] ?? false);
        $includeSenderPhoto = (bool)($options['includeSenderPhoto'] ?? false);
        $includeReplySenderPhoto = (bool)($options['includeReplySenderPhoto'] ?? false);

        foreach ($messages as &$row) {
            $row['id'] = (int)$row['id'];
            if (array_key_exists('conversation_id', $row)) {
                $row['conversation_id'] = $row['conversation_id'] !== null ? (int)$row['conversation_id'] : null;
            }
            $row['group_id'] = $row['group_id'] !== null ? (int)$row['group_id'] : null;
            $row['sender_id'] = (int)$row['sender_id'];
            if (array_key_exists('recipient_id', $row)) {
                $row['recipient_id'] = $nullableRecipient
                    ? ($row['recipient_id'] !== null ? (int)$row['recipient_id'] : null)
                    : (int)$row['recipient_id'];
            }
            $row['attachments_count'] = (int)$row['attachments_count'];
            $row['client_id'] = $row['client_id'] !== null && $row['client_id'] !== '' ? $row['client_id'] : null;
            $row['media_id'] = $row['media_id'] !== null ? (int)$row['media_id'] : null;
            if ($includeSenderPhoto) {
                $row['sender_photo_id'] = $row['sender_photo_id'] !== null ? (int)$row['sender_photo_id'] : null;
            }
            if ($row['reply_id'] !== null) {
                $row['reply_id'] = (int)$row['reply_id'];
            }
            if ($row['reply_sender_id'] !== null) {
                $row['reply_sender_id'] = (int)$row['reply_sender_id'];
            }
            if ($includeReplySenderPhoto && $row['reply_sender_photo_id'] !== null) {
                $row['reply_sender_photo_id'] = (int)$row['reply_sender_photo_id'];
            }

            if (!empty($row['media_id'])) {
                $row['media'] = [
                    'id' => (int)$row['media_id'],
                    'type' => $row['media_type'],
                    'file_name' => $row['media_file_name'],
                    'original_name' => $row['media_original_name'],
                    'mime_type' => $row['media_mime_type'],
                    'size_bytes' => (int)$row['media_size_bytes'],
                    'duration' => $row['media_duration'] !== null ? (int)$row['media_duration'] : null,
                    'width' => $row['media_width'] !== null ? (int)$row['media_width'] : null,
                    'height' => $row['media_height'] !== null ? (int)$row['media_height'] : null,
                    'thumbnail_name' => $row['media_thumbnail_name'],
                ];
            } else {
                $row['media'] = null;
            }

            unset(
                $row['media_type'],
                $row['media_file_name'],
                $row['media_original_name'],
                $row['media_mime_type'],
                $row['media_size_bytes'],
                $row['media_duration'],
                $row['media_width'],
                $row['media_height'],
                $row['media_thumbnail_name']
            );
        }
        unset($row);

        return $messages;
    }

    /** @return array<int, array<string, mixed>> */
    public static function listForGroup(PDO $pdo, array $config, int $groupId, int $userId, int $beforeId, int $limit): array
    {
        $options = [
            'includeRecipient' => false,
            'includeSenderPhoto' => true,
            'includeReplySenderPhoto' => true,
        ];
        $params = [$groupId, $userId];
        $beforeSql = '';
        if ($beforeId > 0) {
            $beforeSql = ' AND m.id < ?';
            $params[] = $beforeId;
        }

        $sql = 'SELECT ' . self::selectColumns($options)
            . self::baseJoins($config, $options)
            . ' WHERE m.group_id = ?'
            . self::visibilitySql($config)
            . $beforeSql
            . ' ORDER BY m.id DESC
                LIMIT ' . $limit;

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $messages = array_reverse($stmt->fetchAll() ?: []);

        return self::normalizeRows($messages, [
            'includeSenderPhoto' => true,
            'includeReplySenderPhoto' => true,
        ]);
    }

    /** @return array<int, array<string, mixed>> */
    public static function pollSince(PDO $pdo, array $config, int $userId, int $lastMessageId, int $limit): array
    {
        $options = [
            'includeRecipient' => true,
            'includeSenderPhoto' => true,
        ];
        $select = self::selectColumns($options);
        $joins = self::baseJoins($config, $options);
        $visibility = self::visibilitySql($config);
        $prefix = $config['db']['prefix'];

        $sql = 'SELECT * FROM (
                    SELECT ' . $select . $joins . '
                    JOIN ' . $prefix . 'conversations c ON c.id = m.conversation_id
                    WHERE m.id > ?
                      AND (c.user_one_id = ? OR c.user_two_id = ?)'
            . $visibility . '
                    UNION ALL
                    SELECT ' . $select . $joins . '
                    JOIN ' . $prefix . 'group_members gm
                      ON gm.group_id = m.group_id AND gm.user_id = ? AND gm.status = ?
                    WHERE m.id > ?'
            . $visibility . '
                ) q
                ORDER BY q.id ASC
                LIMIT ' . $limit;

        $params = [
            $lastMessageId, $userId, $userId, $userId,
            $userId, 'active', $lastMessageId, $userId,
        ];
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $messages = $stmt->fetchAll() ?: [];

        return self::normalizeRows($messages, [
            'nullableRecipient' => true,
            'includeSenderPhoto' => true,
        ]);
    }

    /** @param array<int, array<string, mixed>> $messages */
    public static function hydrateForPoll(array $config, array $messages, int $userId): array
    {
        $messages = MessageAttachmentService::hydrate($config, $messages);
        $hydrateMax = max(10, min(100, (int)($config['realtime']['stream_hydrate_max_messages'] ?? 40)));
        if (count($messages) <= $hydrateMax) {
            return self::hydrateForList($config, $messages, $userId);
        }

        foreach ($messages as &$msg) {
            $msg['reactions'] = [];
            $msg['current_user_reaction'] = null;
            if (!isset($msg['receipt'])) {
                $msg['receipt'] = null;
            }
        }
        unset($msg);

        return $messages;
    }

    /** @param array<int, array<string, mixed>> $messages */
    public static function hydrateForList(array $config, array $messages, int $userId): array
    {
        $messages = MessageReactionService::hydrate($config, $messages, $userId);
        $messages = MessageAttachmentService::hydrate($config, $messages);
        return MessageReceiptService::hydrate($config, $messages, $userId);
    }
}
