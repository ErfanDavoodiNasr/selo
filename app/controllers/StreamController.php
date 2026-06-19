<?php
declare(strict_types=1);


namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Filesystem;
use App\Core\LogContext;
use App\Core\MessageRepository;
use App\Core\PresenceService;
use App\Core\Request;
use App\Core\Response;

class StreamController
{
    public static function stream(array $config): void
    {
        $user = self::resolveUser($config);
        if (!$user) {
            Response::json(['ok' => false, 'error' => 'احراز هویت نامعتبر است.'], 401);
        }
        if (!self::sseIsEnabled($config)) {
            http_response_code(204);
            exit;
        }

        $userId = (int)$user['id'];
        PresenceService::ping($config, $userId);

        if (headers_sent()) {
            exit;
        }

        header('Content-Type: text/event-stream; charset=UTF-8');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no');

        $retryMs = max(1000, (int)($config['realtime']['sse_retry_ms'] ?? 2000));
        $heartbeatSeconds = max(5, (int)($config['realtime']['sse_heartbeat_seconds'] ?? 20));
        $maxSeconds = max(10, min(120, (int)($config['realtime']['sse_max_seconds'] ?? 55)));
        $pollMs = max(200, (int)($config['realtime']['sse_poll_active_ms'] ?? 300));

        echo 'retry: ' . $retryMs . "\n\n";
        @ob_flush();
        flush();

        $lastMessageId = max(0, (int)Request::param('last_message_id', 0));
        $lastReceiptId = max(0, (int)Request::param('last_receipt_id', 0));
        $deadline = time() + $maxSeconds;
        $nextHeartbeat = time() + $heartbeatSeconds;

        while (time() < $deadline && !connection_aborted()) {
            $events = self::collectEvents($config, $userId, $lastMessageId, $lastReceiptId, true);
            if (!empty($events['messages']) || !empty($events['receipts'])) {
                foreach ($events['messages'] as $msg) {
                    $lastMessageId = max($lastMessageId, (int)$msg['id']);
                }
                foreach ($events['receipts'] as $receipt) {
                    $lastReceiptId = max($lastReceiptId, (int)$receipt['id']);
                }
                $payload = json_encode([
                    'ok' => true,
                    'data' => [
                        'messages' => $events['messages'],
                        'receipts' => $events['receipts'],
                        'last_message_id' => $lastMessageId,
                        'last_receipt_id' => $lastReceiptId,
                    ],
                ], JSON_UNESCAPED_UNICODE);
                echo "event: update\ndata: {$payload}\n\n";
                @ob_flush();
                flush();
            } elseif (time() >= $nextHeartbeat) {
                echo ": heartbeat\n\n";
                @ob_flush();
                flush();
                $nextHeartbeat = time() + $heartbeatSeconds;
            }

            usleep($pollMs * 1000);
        }

        exit;
    }

    private static function resolveUser(array $config): ?array
    {
        $user = Auth::user($config);
        if ($user) {
            return $user;
        }
        $cookieToken = $_COOKIE['selo_token'] ?? null;
        if (!is_string($cookieToken)) {
            return null;
        }
        $cookieToken = trim($cookieToken);
        if ($cookieToken === '') {
            return null;
        }
        return Auth::userFromToken($config, $cookieToken);
    }

    private static function sseIsEnabled(array $config): bool
    {
        if ((bool)($config['realtime']['sse_enabled'] ?? false)) {
            return true;
        }
        $mode = strtolower(trim((string)($config['realtime']['mode'] ?? 'poll')));
        return in_array($mode, ['sse', 'auto'], true);
    }

    private static function collectEvents(array $config, int $userId, int $lastMessageId, int $lastReceiptId, bool $includeReceipts = true): array
    {
        $messages = self::fetchMessages($config, $userId, $lastMessageId);
        $receipts = $includeReceipts ? self::fetchReceipts($config, $userId, $lastReceiptId) : [];
        return ['messages' => $messages, 'receipts' => $receipts];
    }

    private static function fetchMessages(array $config, int $userId, int $lastMessageId): array
    {
        $pdo = Database::pdo();
        $limit = max(20, min(100, (int)($config['realtime']['stream_message_limit'] ?? 60)));
        $messages = MessageRepository::pollSince($pdo, $config, $userId, $lastMessageId, $limit);
        return MessageRepository::hydrateForPoll($config, $messages, $userId);
    }

    private static function fetchReceipts(array $config, int $userId, int $lastReceiptId): array
    {
        $pdo = Database::pdo();
        $limit = max(20, min(100, (int)($config['realtime']['stream_receipt_limit'] ?? 80)));
        $sql = 'SELECT mr.id, mr.message_id, mr.user_id, mr.status, mr.created_at
            FROM ' . $config['db']['prefix'] . 'message_receipts mr
            JOIN ' . $config['db']['prefix'] . 'messages m ON m.id = mr.message_id
            WHERE mr.id > ? AND m.sender_id = ?
            ORDER BY mr.id ASC
            LIMIT ' . $limit;
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$lastReceiptId, $userId]);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $row['id'] = (int)$row['id'];
            $row['message_id'] = (int)$row['message_id'];
            $row['user_id'] = (int)$row['user_id'];
        }
        unset($row);
        return $rows;
    }

    public static function poll(array $config): void
    {
        $user = self::resolveUser($config);
        if (!$user) {
            Response::json(['ok' => false, 'error' => 'احراز هویت نامعتبر است.'], 401);
        }
        PresenceService::ping($config, (int)$user['id']);

        $ip = LogContext::getIp() ?: 'unknown';
        $userId = (int)$user['id'];
        $perUserLimit = max(1, min(4, (int)($config['realtime']['poll_per_user_concurrency'] ?? 1)));
        $perIpLimit = max(1, min(12, (int)($config['realtime']['poll_per_ip_concurrency'] ?? 4)));

        $userLock = self::acquireConcurrencyLock('user', (string)$userId, $perUserLimit);
        if ($userLock === null) {
            Response::json(['ok' => false, 'error' => 'تعداد درخواست‌های همزمان زیاد است.'], 429);
        }
        $ipLock = self::acquireConcurrencyLock('ip', $ip, $perIpLimit);
        if ($ipLock === null) {
            self::releaseLock($userLock);
            Response::json(['ok' => false, 'error' => 'فشار درخواست از این IP زیاد است.'], 429);
        }

        $status = 200;
        $payload = null;
        try {
            $lastMessageId = max(0, (int)Request::param('last_message_id', 0));
            $lastReceiptId = max(0, (int)Request::param('last_receipt_id', 0));
            $events = self::collectEvents($config, $userId, $lastMessageId, $lastReceiptId, true);

            if (empty($events['messages']) && empty($events['receipts'])) {
                $status = 204;
            } else {
                foreach ($events['messages'] as $msg) {
                    $lastMessageId = max($lastMessageId, (int)$msg['id']);
                }
                foreach ($events['receipts'] as $receipt) {
                    $lastReceiptId = max($lastReceiptId, (int)$receipt['id']);
                }

                $payload = [
                    'ok' => true,
                    'data' => [
                        'messages' => $events['messages'],
                        'receipts' => $events['receipts'],
                        'last_message_id' => $lastMessageId,
                        'last_receipt_id' => $lastReceiptId,
                    ],
                ];
            }
        } finally {
            self::releaseLock($ipLock);
            self::releaseLock($userLock);
        }

        if ($status === 204) {
            http_response_code(204);
            exit;
        }
        Response::json($payload, 200);
    }

    private static function acquireConcurrencyLock(string $scope, string $id, int $limit): ?array
    {
        $dir = rtrim(sys_get_temp_dir(), '/\\') . '/selo-realtime-locks';
        if (!Filesystem::ensureDir($dir)) {
            return null;
        }
        $key = sha1($scope . ':' . $id);
        for ($slot = 0; $slot < $limit; $slot++) {
            $path = $dir . '/' . $scope . '-' . $key . '-' . $slot . '.lock';
            $fh = @fopen($path, 'c');
            if (!is_resource($fh)) {
                continue;
            }
            if (@flock($fh, LOCK_EX | LOCK_NB)) {
                @ftruncate($fh, 0);
                @fwrite($fh, (string)getmypid());
                return ['handle' => $fh];
            }
            @fclose($fh);
        }
        return null;
    }

    private static function releaseLock(?array $lock): void
    {
        if ($lock === null || !isset($lock['handle']) || !is_resource($lock['handle'])) {
            return;
        }
        @flock($lock['handle'], LOCK_UN);
        @fclose($lock['handle']);
    }
}
