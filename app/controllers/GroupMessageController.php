<?php
declare(strict_types=1);


namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\DbUtils;
use App\Core\LastSeenService;
use App\Core\MediaLifecycleService;
use App\Core\MessageAccessService;
use App\Core\MessageAttachmentService;
use App\Core\MessageMediaService;
use App\Core\MessageReactionService;
use App\Core\MessageReceiptService;
use App\Core\Request;
use App\Core\RequestGuard;
use App\Core\Response;
use App\Core\Validator;

class GroupMessageController
{
    public static function listMessages(array $config, int $groupId): void
    {
        $user = Auth::requireUser($config);
        LastSeenService::touch($config, (int)$user['id']);
        if ($groupId <= 0) {
            Response::json(['ok' => false, 'error' => 'گروه نامعتبر است.'], 422);
        }
        $pdo = Database::pdo();
        self::requireMember($pdo, $config, $groupId, (int)$user['id']);

        $limit = (int)Request::param('limit', 30);
        $limit = max(1, min(100, $limit));
        $beforeId = (int)Request::param('cursor', 0);

        $params = [$groupId, $user['id']];
        $beforeSql = '';
        if ($beforeId > 0) {
            $beforeSql = ' AND m.id < ?';
            $params[] = $beforeId;
        }

        $sql = 'SELECT m.id, m.group_id, m.client_id, m.type, m.body, m.media_id, m.attachments_count, m.sender_id, m.reply_to_message_id, m.forwarded_from_message_id, m.forwarded_from_sender_id, m.forwarded_from_sender_name, m.created_at,
                su.full_name AS sender_name,
                sup.id AS sender_photo_id,
                ru.id AS reply_id, ru.type AS reply_type, ru.body AS reply_body, ru.sender_id AS reply_sender_id,
                ruser.full_name AS reply_sender_name,
                rphoto.id AS reply_sender_photo_id,
                rmedia.original_name AS reply_media_name,
                mf.file_name AS media_file_name,
                mf.original_name AS media_original_name,
                mf.mime_type AS media_mime_type,
                mf.size_bytes AS media_size_bytes,
                mf.duration AS media_duration,
                mf.width AS media_width,
                mf.height AS media_height,
                mf.thumbnail_name AS media_thumbnail_name,
                mf.type AS media_type
                FROM ' . $config['db']['prefix'] . 'messages m
                JOIN ' . $config['db']['prefix'] . 'users su ON su.id = m.sender_id
                LEFT JOIN ' . $config['db']['prefix'] . 'user_profile_photos sup ON sup.id = su.active_photo_id
                LEFT JOIN ' . $config['db']['prefix'] . 'messages ru ON ru.id = m.reply_to_message_id
                LEFT JOIN ' . $config['db']['prefix'] . 'users ruser ON ruser.id = ru.sender_id
                LEFT JOIN ' . $config['db']['prefix'] . 'user_profile_photos rphoto ON rphoto.id = ruser.active_photo_id
                LEFT JOIN ' . $config['db']['prefix'] . 'media_files rmedia ON rmedia.id = ru.media_id
                LEFT JOIN ' . $config['db']['prefix'] . 'media_files mf ON mf.id = m.media_id
                WHERE m.group_id = ?
                AND m.is_deleted_for_all = 0
                AND NOT EXISTS (
                    SELECT 1 FROM ' . $config['db']['prefix'] . 'message_deletions md
                    WHERE md.message_id = m.id AND md.user_id = ?
                )' . $beforeSql . '
                ORDER BY m.id DESC
                LIMIT ' . $limit;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $messages = array_reverse($stmt->fetchAll());

        foreach ($messages as &$row) {
            $row['id'] = (int)$row['id'];
            $row['group_id'] = $row['group_id'] !== null ? (int)$row['group_id'] : null;
            $row['sender_id'] = (int)$row['sender_id'];
            $row['media_id'] = $row['media_id'] !== null ? (int)$row['media_id'] : null;
            $row['sender_photo_id'] = $row['sender_photo_id'] !== null ? (int)$row['sender_photo_id'] : null;
            $row['attachments_count'] = (int)$row['attachments_count'];
            $row['client_id'] = $row['client_id'] !== null && $row['client_id'] !== '' ? $row['client_id'] : null;
            if ($row['reply_id'] !== null) {
                $row['reply_id'] = (int)$row['reply_id'];
            }
            if ($row['reply_sender_id'] !== null) {
                $row['reply_sender_id'] = (int)$row['reply_sender_id'];
            }
            if ($row['reply_sender_photo_id'] !== null) {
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

            unset($row['media_type'], $row['media_file_name'], $row['media_original_name'], $row['media_mime_type'], $row['media_size_bytes'], $row['media_duration'], $row['media_width'], $row['media_height'], $row['media_thumbnail_name']);
        }

        $messages = MessageReactionService::hydrate($config, $messages, (int)$user['id']);
        $messages = MessageAttachmentService::hydrate($config, $messages);
        $messages = MessageReceiptService::hydrate($config, $messages, (int)$user['id']);
        Response::json(['ok' => true, 'data' => $messages]);
    }

    private static function requireMember($pdo, array $config, int $groupId, int $userId): void
    {
        $membership = GroupController::getMembership($pdo, $config, $groupId, $userId);
        if (!$membership || $membership['status'] !== 'active') {
            Response::json(['ok' => false, 'error' => 'دسترسی غیرمجاز.'], 403);
        }
    }

    public static function sendMessage(array $config, int $groupId): void
    {
        $user = Auth::requireUser($config);
        RequestGuard::guardWrite($config, 'send', (int)$user['id']);

        LastSeenService::touch($config, (int)$user['id']);
        if ($groupId <= 0) {
            Response::json(['ok' => false, 'error' => 'گروه نامعتبر است.'], 422);
        }
        $data = Request::json();
        $typeHint = strtolower(trim($data['type'] ?? 'text'));
        $body = trim($data['body'] ?? '');
        $clientId = trim((string)($data['client_id'] ?? ''));
        $mediaIds = MessageMediaService::normalizeMediaIds($data['media_ids'] ?? [], isset($data['media_id']) ? (int)$data['media_id'] : null);
        RequestGuard::enforceArrayLimit($config, 'send_media_ids', $mediaIds);
        $replyTo = isset($data['reply_to_message_id']) ? (int)$data['reply_to_message_id'] : null;
        $forwardedFromMessageId = isset($data['forwarded_from_message_id']) ? (int)$data['forwarded_from_message_id'] : null;
        $forwardedFromSenderId = null;
        $forwardedFromSenderName = null;

        $allowedTypes = ['text', 'voice', 'file', 'photo', 'video', 'media'];
        if (!in_array($typeHint, $allowedTypes, true)) {
            Response::json(['ok' => false, 'error' => 'نوع پیام نامعتبر است.'], 422);
        }

        if ($clientId !== '') {
            if (strlen($clientId) > 36 || !preg_match('/^[a-zA-Z0-9\\-]+$/', $clientId)) {
                Response::json(['ok' => false, 'error' => 'شناسه پیام نامعتبر است.'], 422);
            }
        }

        $pdo = Database::pdo();
        $group = GroupController::fetchGroupById($pdo, $config, $groupId);
        if (!$group) {
            Response::json(['ok' => false, 'error' => 'گروه یافت نشد.'], 404);
        }
        self::requireMember($pdo, $config, $groupId, (int)$user['id']);

        // Client-side de-duplication for retries.
        if ($clientId !== '') {
            $dupStmt = $pdo->prepare('SELECT id FROM ' . $config['db']['prefix'] . 'messages WHERE sender_id = ? AND client_id = ? AND group_id = ? LIMIT 1');
            $dupStmt->execute([$user['id'], $clientId, $groupId]);
            $dup = $dupStmt->fetch();
            if ($dup) {
                Response::json(['ok' => true, 'data' => ['message_id' => (int)$dup['id'], 'deduped' => true]]);
            }
        }

        $hasMedia = !empty($mediaIds);
        $maxAttachments = (int)($config['uploads']['max_files_per_request'] ?? 10);
        if ($hasMedia && count($mediaIds) > $maxAttachments) {
            Response::json(['ok' => false, 'error' => 'تعداد پیوست‌ها بیش از حد مجاز است.'], 422);
        }
        if (!$hasMedia) {
            if (!Validator::messageBody($body)) {
                Response::json(['ok' => false, 'error' => 'متن پیام معتبر نیست.'], 422);
            }
        } else {
            if ($body !== '' && !Validator::messageBody($body)) {
                Response::json(['ok' => false, 'error' => 'متن پیام معتبر نیست.'], 422);
            }
        }

        $mediaMap = MessageMediaService::loadUserMedia($config, (int)$user['id'], $mediaIds);
        if ($hasMedia && count($mediaMap) !== count($mediaIds)) {
            Response::json(['ok' => false, 'error' => 'فایل یافت نشد.'], 404);
        }

        foreach ($mediaMap as $mediaType) {
            if ($mediaType === 'photo' && (int)$group['allow_photos'] !== 1) {
                Response::json(['ok' => false, 'error' => 'ارسال عکس در این گروه مجاز نیست.'], 403);
            }
            if ($mediaType === 'video' && (int)$group['allow_videos'] !== 1) {
                Response::json(['ok' => false, 'error' => 'ارسال ویدیو در این گروه مجاز نیست.'], 403);
            }
            if ($mediaType === 'voice' && (int)$group['allow_voice'] !== 1) {
                Response::json(['ok' => false, 'error' => 'ارسال پیام صوتی در این گروه مجاز نیست.'], 403);
            }
            if ($mediaType === 'file' && (int)$group['allow_files'] !== 1) {
                Response::json(['ok' => false, 'error' => 'ارسال فایل در این گروه مجاز نیست.'], 403);
            }
        }

        $primaryMediaId = $hasMedia ? (int)$mediaIds[0] : null;
        $messageType = 'text';
        if ($hasMedia) {
            if (count($mediaIds) === 1) {
                $messageType = $mediaMap[$primaryMediaId] ?? $typeHint;
                if ($typeHint !== 'media' && $typeHint !== 'text' && $typeHint !== $messageType) {
                    Response::json(['ok' => false, 'error' => 'نوع فایل با پیام مطابقت ندارد.'], 422);
                }
            } else {
                $messageType = 'media';
            }
        } elseif ($typeHint !== 'text') {
            Response::json(['ok' => false, 'error' => 'فایل پیام ارسال نشده است.'], 422);
        }

        if ($replyTo) {
            $replyCheck = $pdo->prepare('SELECT id FROM ' . $config['db']['prefix'] . 'messages WHERE id = ? AND group_id = ? LIMIT 1');
            $replyCheck->execute([$replyTo, $groupId]);
            if (!$replyCheck->fetch()) {
                Response::json(['ok' => false, 'error' => 'پیام مرجع یافت نشد.'], 422);
            }
        }
        if ($forwardedFromMessageId) {
            $forwardRow = MessageAccessService::requireReadableMessage($pdo, $config, $forwardedFromMessageId, (int)$user['id']);
            if (!$forwardRow) {
                Response::json(['ok' => false, 'error' => 'پیام فوروارد یافت نشد.'], 422);
            }
            $forwardedFromSenderId = (int)$forwardRow['sender_id'];
            $forwardedFromSenderName = (string)$forwardRow['sender_name'];
        }

        $now = date('Y-m-d H:i:s');
        $bodyValue = ($hasMedia || $body !== '') ? $body : null;
        $attachmentsCount = $hasMedia ? count($mediaIds) : 0;
        try {
            $pdo->beginTransaction();
            $insert = $pdo->prepare('INSERT INTO ' . $config['db']['prefix'] . 'messages (conversation_id, group_id, sender_id, recipient_id, client_id, type, body, media_id, attachments_count, reply_to_message_id, forwarded_from_message_id, forwarded_from_sender_id, forwarded_from_sender_name, created_at) VALUES (NULL, ?, ?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $insert->execute([$groupId, $user['id'], $clientId !== '' ? $clientId : null, $messageType, $bodyValue, $primaryMediaId, $attachmentsCount, $replyTo, $forwardedFromMessageId ?: null, $forwardedFromSenderId, $forwardedFromSenderName, $now]);
            $messageId = (int)$pdo->lastInsertId();

            if ($hasMedia) {
                $attInsert = $pdo->prepare('INSERT INTO ' . $config['db']['prefix'] . 'message_attachments (message_id, media_id, sort_order, created_at) VALUES (?, ?, ?, ?)');
                $sort = 0;
                foreach ($mediaIds as $mid) {
                    $attInsert->execute([$messageId, $mid, $sort, $now]);
                    $sort++;
                }
                MediaLifecycleService::markAttached($config, $mediaIds);
            }

            $update = $pdo->prepare('UPDATE ' . $config['db']['prefix'] . 'groups SET updated_at = ? WHERE id = ?');
            $update->execute([$now, $groupId]);
            $pdo->commit();
        } catch (\PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($clientId !== '' && DbUtils::isUniqueViolation($e)) {
                $dupStmt = $pdo->prepare('SELECT id FROM ' . $config['db']['prefix'] . 'messages WHERE sender_id = ? AND client_id = ? AND group_id = ? LIMIT 1');
                $dupStmt->execute([$user['id'], $clientId, $groupId]);
                $dup = $dupStmt->fetch();
                if ($dup) {
                    Response::json(['ok' => true, 'data' => ['message_id' => (int)$dup['id'], 'deduped' => true]]);
                }
            }
            Response::json(['ok' => false, 'error' => 'ارسال پیام ناموفق بود.'], 500);
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Response::json(['ok' => false, 'error' => 'ارسال پیام ناموفق بود.'], 500);
        }

        Response::json(['ok' => true, 'data' => ['message_id' => $messageId]]);
    }
}
