<?php
declare(strict_types=1);


namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Logger;
use App\Core\Request;
use App\Core\RequestGuard;
use App\Core\Response;
use App\Core\Validator;

class GroupController
{
    private const TITLE_MIN = 2;
    private const TITLE_MAX = 80;
    private const INVITE_TOKEN_TTL_SECONDS = 900;
    private static $inviteTokenTableEnsured = false;

    public static function search(array $config): void
    {
        $user = Auth::requireUser($config);
        $query = trim((string)Request::param('query', Request::param('q', '')));
        if (mb_strlen($query) < 2) {
            Response::json(['ok' => true, 'data' => []]);
        }

        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query) . '%';
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT g.id, g.title, g.description, g.avatar_path, g.public_handle,
                CASE WHEN gm.user_id IS NULL THEN 0 ELSE 1 END AS is_member
            FROM ' . $config['db']['prefix'] . 'groups g
            LEFT JOIN ' . $config['db']['prefix'] . 'group_members gm
                ON gm.group_id = g.id AND gm.user_id = ? AND gm.status = ?
            WHERE g.privacy_type = ? AND (g.title LIKE ? ESCAPE \'\\\\\' OR g.public_handle LIKE ? ESCAPE \'\\\\\')
            ORDER BY is_member DESC, g.title ASC
            LIMIT 20');
        $stmt->execute([(int)$user['id'], 'active', 'public', $like, $like]);
        $groups = $stmt->fetchAll();
        foreach ($groups as &$group) {
            $group['id'] = (int)$group['id'];
            $group['is_member'] = (int)$group['is_member'] === 1;
            $group['chat_type'] = 'group';
        }

        Response::json(['ok' => true, 'data' => $groups]);
    }

    public static function create(array $config): void
    {
        $user = Auth::requireUser($config);
        RequestGuard::guardWrite($config, 'group_create', (int)$user['id']);
        $data = Request::json();
        $title = trim($data['title'] ?? '');
        $privacy = strtolower(trim($data['privacy_type'] ?? 'private'));
        $description = trim($data['description'] ?? '');
        $publicHandle = strtolower(trim($data['public_handle'] ?? ''));

        if (!self::validTitle($title)) {
            Response::json(['ok' => false, 'error' => 'عنوان گروه نامعتبر است.'], 422);
        }
        if ($description !== '' && mb_strlen($description) > 255) {
            Response::json(['ok' => false, 'error' => 'توضیحات بیش از حد طولانی است.'], 422);
        }
        if (!in_array($privacy, ['private', 'public'], true)) {
            Response::json(['ok' => false, 'error' => 'نوع گروه نامعتبر است.'], 422);
        }
        if ($privacy === 'public') {
            if (!Validator::groupHandle($publicHandle)) {
                Response::json(['ok' => false, 'error' => 'شناسه عمومی گروه نامعتبر است.'], 422);
            }
        } else {
            $publicHandle = '';
        }

        $pdo = Database::pdo();
        if ($privacy === 'public') {
            $checkHandle = $pdo->prepare('SELECT id FROM ' . $config['db']['prefix'] . 'groups WHERE public_handle = ? LIMIT 1');
            $checkHandle->execute([$publicHandle]);
            if ($checkHandle->fetch()) {
                Response::json(['ok' => false, 'error' => 'این شناسه قبلاً استفاده شده است.'], 409);
            }
        }

        $allowInvites = isset($data['allow_member_invites']) ? (int)!!$data['allow_member_invites'] : 1;
        $allowPhotos = isset($data['allow_photos']) ? (int)!!$data['allow_photos'] : 1;
        $allowVideos = isset($data['allow_videos']) ? (int)!!$data['allow_videos'] : 1;
        $allowVoice = isset($data['allow_voice']) ? (int)!!$data['allow_voice'] : 1;
        $allowFiles = isset($data['allow_files']) ? (int)!!$data['allow_files'] : 1;

        $token = null;

        try {
            $pdo->beginTransaction();
            $now = date('Y-m-d H:i:s');
            $insert = $pdo->prepare('INSERT INTO ' . $config['db']['prefix'] . 'groups (owner_user_id, title, description, avatar_path, privacy_type, public_handle, private_invite_token, allow_member_invites, allow_photos, allow_videos, allow_voice, allow_files, created_at, updated_at)
                VALUES (?, ?, ?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $insert->execute([
                $user['id'],
                $title,
                $description !== '' ? $description : null,
                $privacy,
                $publicHandle !== '' ? $publicHandle : null,
                $token,
                $allowInvites,
                $allowPhotos,
                $allowVideos,
                $allowVoice,
                $allowFiles,
                $now,
                $now,
            ]);
            $groupId = (int)$pdo->lastInsertId();

            $member = $pdo->prepare('INSERT INTO ' . $config['db']['prefix'] . 'group_members (group_id, user_id, role, status, joined_at, removed_at) VALUES (?, ?, ?, ?, ?, NULL)');
            $member->execute([$groupId, $user['id'], 'owner', 'active', $now]);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Logger::error('group_create_failed', [
                'user_id' => (int)$user['id'],
                'privacy' => $privacy,
                'error' => $e->getMessage(),
            ], 'group');
            Response::json(['ok' => false, 'error' => 'ایجاد گروه ممکن نیست.'], 500);
        }

        Logger::info('group_created', [
            'group_id' => $groupId,
            'privacy' => $privacy,
            'allow_invites' => $allowInvites,
            'allow_photos' => $allowPhotos,
            'allow_videos' => $allowVideos,
            'allow_voice' => $allowVoice,
            'allow_files' => $allowFiles,
        ], 'group');

        Response::json(['ok' => true, 'data' => ['group_id' => $groupId]]);
    }

    private static function validTitle(string $title): bool
    {
        $len = mb_strlen($title);
        return $len >= self::TITLE_MIN && $len <= self::TITLE_MAX;
    }

    public static function info(array $config, string $groupKey): void
    {
        $user = Auth::requireUser($config);
        $pdo = Database::pdo();
        $group = self::resolveGroup($pdo, $config, $groupKey);
        if (!$group) {
            Response::json(['ok' => false, 'error' => 'گروه یافت نشد.'], 404);
        }

        $membership = self::getMembership($pdo, $config, (int)$group['id'], (int)$user['id']);
        $isMember = $membership && $membership['status'] === 'active';
        if (!$isMember && $group['privacy_type'] === 'private') {
            Response::json(['ok' => false, 'error' => 'گروه یافت نشد.'], 404);
        }

        $isOwner = ((int)$group['owner_user_id'] === (int)$user['id']);
        $canInvite = $isMember && ($isOwner || ((int)$group['allow_member_invites'] === 1));
        $inviteToken = null;
        if ($group['privacy_type'] === 'private' && $canInvite) {
            $inviteToken = self::issuePrivateInviteToken($pdo, $config, (int)$group['id'], (int)$user['id']);
        }

        $members = [];
        $onlineCount = 0;
        if ($isMember) {
            $membersStmt = $pdo->prepare('SELECT gm.user_id AS id, gm.role, u.full_name, u.username, up.id AS photo_id
                FROM ' . $config['db']['prefix'] . 'group_members gm
                JOIN ' . $config['db']['prefix'] . 'users u ON u.id = gm.user_id
                LEFT JOIN ' . $config['db']['prefix'] . 'user_profile_photos up ON up.id = u.active_photo_id
                WHERE gm.group_id = ? AND gm.status = ?
                ORDER BY gm.role DESC, u.full_name ASC');
            $membersStmt->execute([$group['id'], 'active']);
            $members = $membersStmt->fetchAll();
            $userIds = [];
            foreach ($members as $m) {
                $userIds[] = (int)$m['id'];
            }
            $onlineMap = \App\Core\PresenceService::onlineMap($config, $userIds);
            foreach ($members as &$member) {
                $member['id'] = (int)$member['id'];
                if ($member['photo_id'] !== null) {
                    $member['photo_id'] = (int)$member['photo_id'];
                }
                $member['is_online'] = isset($onlineMap[$member['id']]);
                if ($member['is_online']) {
                    $onlineCount++;
                }
            }
        }

        Response::json([
            'ok' => true,
            'data' => [
                'group' => [
                    'id' => (int)$group['id'],
                    'owner_user_id' => (int)$group['owner_user_id'],
                    'title' => $group['title'],
                    'description' => $group['description'],
                    'avatar_path' => $group['avatar_path'],
                    'privacy_type' => $group['privacy_type'],
                    'public_handle' => $group['public_handle'],
                    'allow_member_invites' => (int)$group['allow_member_invites'],
                    'allow_photos' => (int)$group['allow_photos'],
                    'allow_videos' => (int)$group['allow_videos'],
                    'allow_voice' => (int)$group['allow_voice'],
                    'allow_files' => (int)$group['allow_files'],
                    'created_at' => $group['created_at'],
                    'updated_at' => $group['updated_at'],
                    'members_count' => count($members),
                    'online_count' => $onlineCount,
                ],
                'is_owner' => $isOwner,
                'is_member' => $isMember,
                'can_invite' => $canInvite,
                'invite_token' => $inviteToken,
                'members' => $members,
            ],
        ]);
    }

    private static function resolveGroup($pdo, array $config, string $groupKey): ?array
    {
        if (ctype_digit($groupKey)) {
            return self::fetchGroupById($pdo, $config, (int)$groupKey);
        }
        $handle = strtolower(trim($groupKey));
        if (!Validator::groupHandle($handle)) {
            return null;
        }
        return self::fetchGroupByHandle($pdo, $config, $handle);
    }

    public static function fetchGroupById($pdo, array $config, int $groupId): ?array
    {
        $stmt = $pdo->prepare('SELECT * FROM ' . $config['db']['prefix'] . 'groups WHERE id = ? LIMIT 1');
        $stmt->execute([$groupId]);
        $group = $stmt->fetch();
        return $group ?: null;
    }

    private static function fetchGroupByHandle($pdo, array $config, string $handle): ?array
    {
        $stmt = $pdo->prepare('SELECT * FROM ' . $config['db']['prefix'] . 'groups WHERE public_handle = ? LIMIT 1');
        $stmt->execute([$handle]);
        $group = $stmt->fetch();
        return $group ?: null;
    }

    public static function getMembership($pdo, array $config, int $groupId, int $userId): ?array
    {
        $stmt = $pdo->prepare('SELECT role, status FROM ' . $config['db']['prefix'] . 'group_members WHERE group_id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$groupId, $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private static function issuePrivateInviteToken($pdo, array $config, int $groupId, int $issuedByUserId): string
    {
        self::ensureInviteTokenTable($pdo, $config);
        self::cleanupExpiredInviteTokens($pdo, $config);
        $table = $config['db']['prefix'] . 'group_invite_tokens';
        $groupsTable = $config['db']['prefix'] . 'groups';
        $reuseStmt = $pdo->prepare('SELECT g.private_invite_token, t.expires_at
            FROM ' . $groupsTable . ' g
            LEFT JOIN ' . $table . ' t
              ON t.group_id = g.id
             AND t.token_hash = SHA2(g.private_invite_token, 256)
             AND t.used_at IS NULL
             AND t.expires_at > NOW()
            WHERE g.id = ?
            LIMIT 1');
        $reuseStmt->execute([$groupId]);
        $existing = $reuseStmt->fetch();
        if ($existing && !empty($existing['private_invite_token']) && !empty($existing['expires_at'])) {
            return (string)$existing['private_invite_token'];
        }
        $rawToken = bin2hex(random_bytes(24));
        $tokenHash = hash('sha256', $rawToken);
        $ttl = (int)($config['groups']['invite_token_ttl_seconds'] ?? self::INVITE_TOKEN_TTL_SECONDS);
        if ($ttl <= 0) {
            $ttl = self::INVITE_TOKEN_TTL_SECONDS;
        }
        $expiresAt = date('Y-m-d H:i:s', time() + $ttl);
        $insert = $pdo->prepare('INSERT INTO ' . $table . ' (group_id, token_hash, issued_by_user_id, expires_at, used_at, used_by_user_id, created_at) VALUES (?, ?, ?, ?, NULL, NULL, NOW())');
        $insert->execute([$groupId, $tokenHash, $issuedByUserId, $expiresAt]);
        $pdo->prepare('UPDATE ' . $groupsTable . ' SET private_invite_token = ?, updated_at = NOW() WHERE id = ?')->execute([$rawToken, $groupId]);
        return $rawToken;
    }

    private static function ensureInviteTokenTable($pdo, array $config): void
    {
        if (self::$inviteTokenTableEnsured) {
            return;
        }
        $table = $config['db']['prefix'] . 'group_invite_tokens';
        if (!Database::tableExists($table)) {
            Response::json(['ok' => false, 'error' => 'ساختار پایگاه‌داده ناقص است. لطفاً migration نصب را اجرا کنید.'], 500);
        }
        self::$inviteTokenTableEnsured = true;
    }

    private static function cleanupExpiredInviteTokens($pdo, array $config): void
    {
        if (mt_rand(1, 30) !== 1) {
            return;
        }
        $table = $config['db']['prefix'] . 'group_invite_tokens';
        $pdo->exec('DELETE FROM `' . $table . '` WHERE expires_at < NOW() OR used_at IS NOT NULL LIMIT 300');
    }

    public static function update(array $config, int $groupId): void
    {
        $user = Auth::requireUser($config);
        RequestGuard::guardWrite($config, 'group_update', (int)$user['id']);
        $pdo = Database::pdo();
        $group = self::fetchGroupById($pdo, $config, $groupId);
        if (!$group) {
            Response::json(['ok' => false, 'error' => 'گروه یافت نشد.'], 404);
        }
        if ((int)$group['owner_user_id'] !== (int)$user['id']) {
            Response::json(['ok' => false, 'error' => 'دسترسی غیرمجاز.'], 403);
        }

        $data = Request::json();
        $fields = [];
        $params = [];
        $changed = [];

        if (array_key_exists('title', $data)) {
            $title = trim((string)$data['title']);
            if (!self::validTitle($title)) {
                Response::json(['ok' => false, 'error' => 'عنوان گروه نامعتبر است.'], 422);
            }
            $fields[] = 'title = ?';
            $params[] = $title;
            $changed[] = 'title';
        }

        if (array_key_exists('description', $data)) {
            $desc = trim((string)$data['description']);
            if ($desc !== '' && mb_strlen($desc) > 255) {
                Response::json(['ok' => false, 'error' => 'توضیحات بیش از حد طولانی است.'], 422);
            }
            $fields[] = 'description = ?';
            $params[] = $desc !== '' ? $desc : null;
            $changed[] = 'description';
        }

        $flags = ['allow_member_invites', 'allow_photos', 'allow_videos', 'allow_voice', 'allow_files'];
        foreach ($flags as $flag) {
            if (array_key_exists($flag, $data)) {
                $fields[] = $flag . ' = ?';
                $params[] = (int)!!$data[$flag];
                $changed[] = $flag;
            }
        }

        if (empty($fields)) {
            Response::json(['ok' => true]);
        }

        $fields[] = 'updated_at = ?';
        $params[] = date('Y-m-d H:i:s');
        $params[] = $groupId;

        $stmt = $pdo->prepare('UPDATE ' . $config['db']['prefix'] . 'groups SET ' . implode(', ', $fields) . ' WHERE id = ?');
        $stmt->execute($params);

        Logger::info('group_updated', [
            'group_id' => $groupId,
            'fields' => implode(',', $changed),
        ], 'group');

        Response::json(['ok' => true]);
    }

    public static function join(array $config, string $groupKey): void
    {
        $user = Auth::requireUser($config);
        RequestGuard::guardWrite($config, 'group_join', (int)$user['id']);
        $pdo = Database::pdo();
        $group = self::resolveGroup($pdo, $config, $groupKey);
        if (!$group) {
            Response::json(['ok' => false, 'error' => 'گروه یافت نشد.'], 404);
        }

        $data = Request::json();
        if ($group['privacy_type'] === 'private') {
            $token = trim((string)($data['token'] ?? ''));
            if ($token === '') {
                Response::json(['ok' => false, 'error' => 'لینک دعوت نامعتبر است.'], 403);
            }
            $tokenGroup = self::consumePrivateInviteToken($pdo, $config, $token, (int)$user['id'], (int)$group['id']);
            if (!$tokenGroup) {
                Response::json(['ok' => false, 'error' => 'لینک دعوت نامعتبر است.'], 403);
            }
        }

        if ($group['privacy_type'] === 'public' && $group['public_handle'] === null) {
            Response::json(['ok' => false, 'error' => 'شناسه گروه نامعتبر است.'], 422);
        }

        self::upsertMember($pdo, $config, (int)$group['id'], (int)$user['id']);
        Response::json(['ok' => true, 'data' => ['group_id' => (int)$group['id']]]);
    }

    private static function consumePrivateInviteToken($pdo, array $config, string $token, int $userId, int $expectedGroupId = 0): ?array
    {
        self::ensureInviteTokenTable($pdo, $config);
        $table = $config['db']['prefix'] . 'group_invite_tokens';
        $tokenHash = hash('sha256', $token);

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT id, group_id FROM ' . $table . ' WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1 FOR UPDATE');
            $stmt->execute([$tokenHash]);
            $tokenRow = $stmt->fetch();
            if (!$tokenRow) {
                // Idempotent retry only for the same user who already consumed the token,
                // only while they remain an active member, and only shortly after use.
                // This prevents removed members from rejoining via a previously used invite link.
                $retrySql = 'SELECT t.group_id FROM ' . $table . ' t
                    INNER JOIN ' . $config['db']['prefix'] . 'group_members gm
                        ON gm.group_id = t.group_id AND gm.user_id = ? AND gm.status = ?
                    WHERE t.token_hash = ? AND t.used_by_user_id = ? AND t.used_at IS NOT NULL
                      AND t.used_at > DATE_SUB(NOW(), INTERVAL 2 MINUTE)';
                $retryParams = [$userId, 'active', $tokenHash, $userId];
                if ($expectedGroupId > 0) {
                    $retrySql .= ' AND t.group_id = ?';
                    $retryParams[] = $expectedGroupId;
                }
                $retrySql .= ' LIMIT 1';
                $retryStmt = $pdo->prepare($retrySql);
                $retryStmt->execute($retryParams);
                $retryRow = $retryStmt->fetch();
                if ($retryRow) {
                    $groupStmt = $pdo->prepare('SELECT * FROM ' . $config['db']['prefix'] . 'groups WHERE id = ? AND privacy_type = ? LIMIT 1');
                    $groupStmt->execute([(int)$retryRow['group_id'], 'private']);
                    $group = $groupStmt->fetch();
                    $pdo->rollBack();
                    return $group ?: null;
                }
                $pdo->rollBack();
                return null;
            }
            if ($expectedGroupId > 0 && (int)$tokenRow['group_id'] !== $expectedGroupId) {
                $pdo->rollBack();
                return null;
            }

            $groupStmt = $pdo->prepare('SELECT * FROM ' . $config['db']['prefix'] . 'groups WHERE id = ? AND privacy_type = ? LIMIT 1');
            $groupStmt->execute([(int)$tokenRow['group_id'], 'private']);
            $group = $groupStmt->fetch();
            if (!$group) {
                $pdo->rollBack();
                return null;
            }

            $use = $pdo->prepare('UPDATE ' . $table . ' SET used_at = NOW(), used_by_user_id = ? WHERE id = ? AND used_at IS NULL');
            $use->execute([$userId, (int)$tokenRow['id']]);
            if ((int)$use->rowCount() !== 1) {
                $pdo->rollBack();
                return null;
            }
            $pdo->prepare('UPDATE ' . $config['db']['prefix'] . 'groups SET private_invite_token = NULL, updated_at = NOW() WHERE id = ? AND private_invite_token = ?')
                ->execute([(int)$tokenRow['group_id'], $token]);

            $pdo->commit();
            return $group;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return null;
        }
    }

    private static function upsertMember($pdo, array $config, int $groupId, int $userId): void
    {
        $stmt = $pdo->prepare('SELECT role FROM ' . $config['db']['prefix'] . 'group_members WHERE group_id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$groupId, $userId]);
        $row = $stmt->fetch();
        $now = date('Y-m-d H:i:s');

        if ($row) {
            if ($row['role'] === 'owner') {
                $pdo->prepare('UPDATE ' . $config['db']['prefix'] . 'group_members SET status = ?, removed_at = NULL WHERE group_id = ? AND user_id = ?')
                    ->execute(['active', $groupId, $userId]);
                return;
            }
            $update = $pdo->prepare('UPDATE ' . $config['db']['prefix'] . 'group_members SET role = ?, status = ?, joined_at = ?, removed_at = NULL WHERE group_id = ? AND user_id = ?');
            $update->execute(['member', 'active', $now, $groupId, $userId]);
            return;
        }

        $insert = $pdo->prepare('INSERT INTO ' . $config['db']['prefix'] . 'group_members (group_id, user_id, role, status, joined_at, removed_at) VALUES (?, ?, ?, ?, ?, NULL)');
        $insert->execute([$groupId, $userId, 'member', 'active', $now]);
    }

    public static function joinByLink(array $config): void
    {
        $user = Auth::requireUser($config);
        RequestGuard::guardWrite($config, 'group_join', (int)$user['id']);
        $data = Request::json();
        $token = trim((string)($data['token'] ?? ''));
        if ($token === '') {
            Response::json(['ok' => false, 'error' => 'لینک دعوت نامعتبر است.'], 422);
        }

        $pdo = Database::pdo();
        $group = self::consumePrivateInviteToken($pdo, $config, $token, (int)$user['id']);
        if (!$group) {
            Response::json(['ok' => false, 'error' => 'لینک دعوت نامعتبر است.'], 404);
        }

        self::upsertMember($pdo, $config, (int)$group['id'], (int)$user['id']);
        Response::json(['ok' => true, 'data' => ['group_id' => (int)$group['id']]]);
    }

    public static function invite(array $config, int $groupId): void
    {
        $user = Auth::requireUser($config);
        RequestGuard::guardWrite($config, 'group_invite', (int)$user['id']);
        $pdo = Database::pdo();
        $group = self::fetchGroupById($pdo, $config, $groupId);
        if (!$group) {
            Response::json(['ok' => false, 'error' => 'گروه یافت نشد.'], 404);
        }

        $membership = self::getMembership($pdo, $config, $groupId, (int)$user['id']);
        if (!$membership || $membership['status'] !== 'active') {
            Response::json(['ok' => false, 'error' => 'گروه یافت نشد.'], 404);
        }

        $isOwner = ((int)$group['owner_user_id'] === (int)$user['id']);
        if (!$isOwner && (int)$group['allow_member_invites'] !== 1) {
            Response::json(['ok' => false, 'error' => 'دسترسی غیرمجاز.'], 403);
        }

        $data = Request::json();
        $targetId = isset($data['user_id']) ? (int)$data['user_id'] : 0;
        $username = strtolower(trim((string)($data['username'] ?? '')));

        if ($targetId <= 0 && $username === '') {
            Response::json(['ok' => false, 'error' => 'کاربر نامعتبر است.'], 422);
        }

        if ($targetId <= 0) {
            $uStmt = $pdo->prepare('SELECT id FROM ' . $config['db']['prefix'] . 'users WHERE username = ? LIMIT 1');
            $uStmt->execute([$username]);
            $userRow = $uStmt->fetch();
            if (!$userRow) {
                Response::json(['ok' => false, 'error' => 'کاربر یافت نشد.'], 404);
            }
            $targetId = (int)$userRow['id'];
        }

        if ($targetId === (int)$user['id']) {
            Response::json(['ok' => false, 'error' => 'نمی‌توانید خودتان را دعوت کنید.'], 422);
        }

        self::upsertMember($pdo, $config, $groupId, $targetId);
        Logger::info('group_invite', ['group_id' => $groupId, 'target_id' => $targetId], 'group');
        Response::json(['ok' => true]);
    }

    public static function removeMember(array $config, int $groupId, int $memberId): void
    {
        $user = Auth::requireUser($config);
        RequestGuard::guardWrite($config, 'group_remove_member', (int)$user['id']);
        $pdo = Database::pdo();
        $group = self::fetchGroupById($pdo, $config, $groupId);
        if (!$group) {
            Response::json(['ok' => false, 'error' => 'گروه یافت نشد.'], 404);
        }
        if ((int)$group['owner_user_id'] !== (int)$user['id']) {
            Response::json(['ok' => false, 'error' => 'دسترسی غیرمجاز.'], 403);
        }
        if ($memberId === (int)$group['owner_user_id']) {
            Response::json(['ok' => false, 'error' => 'امکان حذف مالک وجود ندارد.'], 422);
        }

        $stmt = $pdo->prepare('SELECT status FROM ' . $config['db']['prefix'] . 'group_members WHERE group_id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$groupId, $memberId]);
        $row = $stmt->fetch();
        if (!$row || $row['status'] !== 'active') {
            Response::json(['ok' => false, 'error' => 'عضو یافت نشد.'], 404);
        }

        $now = date('Y-m-d H:i:s');
        $update = $pdo->prepare('UPDATE ' . $config['db']['prefix'] . 'group_members SET status = ?, removed_at = ? WHERE group_id = ? AND user_id = ?');
        $update->execute(['removed', $now, $groupId, $memberId]);
        self::invalidatePrivateInviteTokens($pdo, $config, $groupId);
        Logger::info('group_remove_member', ['group_id' => $groupId, 'member_id' => $memberId], 'group');
        Response::json(['ok' => true]);
    }

    public static function leave(array $config, int $groupId): void
    {
        $user = Auth::requireUser($config);
        RequestGuard::guardWrite($config, 'group_leave', (int)$user['id']);
        $pdo = Database::pdo();
        $group = self::fetchGroupById($pdo, $config, $groupId);
        if (!$group) {
            Response::json(['ok' => false, 'error' => 'گروه یافت نشد.'], 404);
        }

        $membership = self::getMembership($pdo, $config, $groupId, (int)$user['id']);
        if (!$membership || $membership['status'] !== 'active') {
            Response::json(['ok' => false, 'error' => 'گروه یافت نشد.'], 404);
        }
        if ((int)$group['owner_user_id'] === (int)$user['id'] || $membership['role'] === 'owner') {
            Response::json(['ok' => false, 'error' => 'مالک نمی‌تواند گروه را ترک کند. ابتدا مالکیت را واگذار کنید یا عضو را حذف کنید.'], 422);
        }

        $now = date('Y-m-d H:i:s');
        $update = $pdo->prepare('UPDATE ' . $config['db']['prefix'] . 'group_members SET status = ?, removed_at = ? WHERE group_id = ? AND user_id = ? AND status = ?');
        $update->execute(['removed', $now, $groupId, (int)$user['id'], 'active']);
        if ((int)$update->rowCount() !== 1) {
            Response::json(['ok' => false, 'error' => 'خروج از گروه ممکن نیست.'], 409);
        }

        $pdo->prepare('DELETE FROM ' . $config['db']['prefix'] . 'user_conversation_settings WHERE user_id = ? AND chat_type = ? AND chat_id = ?')
            ->execute([(int)$user['id'], 'group', $groupId]);

        Logger::info('group_leave', ['group_id' => $groupId, 'user_id' => (int)$user['id']], 'group');
        Response::json(['ok' => true]);
    }

    private static function invalidatePrivateInviteTokens($pdo, array $config, int $groupId): void
    {
        self::ensureInviteTokenTable($pdo, $config);
        $table = $config['db']['prefix'] . 'group_invite_tokens';
        $pdo->prepare('UPDATE ' . $table . ' SET expires_at = NOW() WHERE group_id = ? AND used_at IS NULL AND expires_at > NOW()')
            ->execute([$groupId]);
        $pdo->prepare('UPDATE ' . $config['db']['prefix'] . 'groups SET private_invite_token = NULL, updated_at = NOW() WHERE id = ?')
            ->execute([$groupId]);
    }

    public static function listMessages(array $config, int $groupId): void
    {
        GroupMessageController::listMessages($config, $groupId);
    }

    public static function sendMessage(array $config, int $groupId): void
    {
        GroupMessageController::sendMessage($config, $groupId);
    }

}
