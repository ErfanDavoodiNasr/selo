<?php
declare(strict_types=1);


namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\DbUtils;
use App\Core\LastSeenService;
use App\Core\MediaLifecycleService;
use App\Core\MessageAccessService;
use App\Core\MessageMediaService;
use App\Core\MessageRepository;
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

        $messages = MessageRepository::listForGroup($pdo, $config, $groupId, (int)$user['id'], $beforeId, $limit);
        $messages = MessageRepository::hydrateForList($config, $messages, (int)$user['id']);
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
