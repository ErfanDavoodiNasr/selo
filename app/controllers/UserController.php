<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\LastSeenService;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use PDOException;

class UserController
{
    public static function me(array $config): void
    {
        $user = Auth::requireUser($config);
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT id, full_name, username, email, phone, bio, language, active_photo_id, last_seen_privacy FROM ' . $config['db']['prefix'] . 'users WHERE id = ? LIMIT 1');
        $stmt->execute([$user['id']]);
        $fresh = $stmt->fetch();
        $photosStmt = $pdo->prepare('SELECT id, file_name, thumbnail_name, width, height, is_active FROM ' . $config['db']['prefix'] . 'user_profile_photos WHERE user_id = ? AND deleted_at IS NULL ORDER BY created_at DESC');
        $photosStmt->execute([$user['id']]);
        $photos = $photosStmt->fetchAll();
        Response::json(['ok' => true, 'data' => ['user' => $fresh, 'photos' => $photos]]);
    }

    public static function update(array $config): void
    {
        $user = Auth::requireUser($config);
        self::guardWrite($config, 'me_update', (int)$user['id']);
        $data = Request::json();
        $fullName = trim($data['full_name'] ?? $user['full_name']);
        $username = strtolower(trim($data['username'] ?? $user['username']));
        $bio = trim($data['bio'] ?? ($user['bio'] ?? ''));
        $phone = trim($data['phone'] ?? ($user['phone'] ?? ''));
        $email = strtolower(trim($data['email'] ?? $user['email']));
        $password = $data['password'] ?? '';

        if (!Validator::fullName($fullName)) {
            Response::json(['ok' => false, 'error' => 'نام کامل معتبر نیست.'], 422);
        }
        if (Validator::usernameEndsWithGroup($username)) {
            Response::json(['ok' => false, 'error' => 'نام کاربری نباید با "group" تمام شود.'], 422);
        }
        if (!Validator::username($username)) {
            Response::json(['ok' => false, 'error' => 'نام کاربری معتبر نیست.'], 422);
        }
        if (!Validator::bio($bio)) {
            Response::json(['ok' => false, 'error' => 'بیوگرافی بیش از حد طولانی است.'], 422);
        }
        if (!Validator::phone($phone)) {
            Response::json(['ok' => false, 'error' => 'شماره تلفن معتبر نیست.'], 422);
        }
        if (!Validator::gmail($email)) {
            Response::json(['ok' => false, 'error' => 'ایمیل باید از نوع Gmail باشد.'], 422);
        }

        $passwordHash = null;
        if ($password !== '') {
            $passwordErrors = Validator::password($password);
            if (!empty($passwordErrors)) {
                Response::json(['ok' => false, 'error' => implode(' ', $passwordErrors)], 422);
            }
            $passwordHash = password_hash($password, PASSWORD_BCRYPT);
        }

        $pdo = Database::pdo();
        if ($username !== $user['username']) {
            $checkUsername = $pdo->prepare('SELECT id FROM ' . $config['db']['prefix'] . 'users WHERE username = ? AND id != ? LIMIT 1');
            $checkUsername->execute([$username, $user['id']]);
            if ($checkUsername->fetch()) {
                Response::json(['ok' => false, 'error' => 'این نام کاربری قبلاً استفاده شده است.'], 409);
            }
        }
        $check = $pdo->prepare('SELECT id FROM ' . $config['db']['prefix'] . 'users WHERE email = ? AND id != ? LIMIT 1');
        $check->execute([$email, $user['id']]);
        if ($check->fetch()) {
            Response::json(['ok' => false, 'error' => 'این ایمیل قبلاً استفاده شده است.'], 409);
        }

        $now = date('Y-m-d H:i:s');
        if ($passwordHash !== null) {
            $stmt = $pdo->prepare('UPDATE ' . $config['db']['prefix'] . 'users SET full_name = ?, username = ?, bio = ?, phone = ?, email = ?, password_hash = ?, updated_at = ? WHERE id = ?');
            $params = [$fullName, $username, $bio, $phone, $email, $passwordHash, $now, $user['id']];
        } else {
            $stmt = $pdo->prepare('UPDATE ' . $config['db']['prefix'] . 'users SET full_name = ?, username = ?, bio = ?, phone = ?, email = ?, updated_at = ? WHERE id = ?');
            $params = [$fullName, $username, $bio, $phone, $email, $now, $user['id']];
        }

        try {
            $stmt->execute($params);
        } catch (PDOException $e) {
            if (self::isUniqueViolation($e)) {
                Response::json(['ok' => false, 'error' => 'نام کاربری/ایمیل تکراری است.'], 409);
            }
            throw $e;
        }
        Response::json(['ok' => true]);
    }

    private static function guardWrite(array $config, string $endpoint, int $userId): void
    {
        self::enforceBodyLimit($config, $endpoint);
        if (RateLimiter::endpointIsLimited($config, $endpoint, $userId)) {
            Response::json(['ok' => false, 'error' => 'درخواست‌ها بیش از حد مجاز است. کمی بعد تلاش کنید.'], 429);
        }
        RateLimiter::hitEndpoint($config, $endpoint, $userId);
    }

    private static function enforceBodyLimit(array $config, string $endpoint): void
    {
        $max = (int)($config['rate_limits']['max_body_bytes'][$endpoint] ?? 0);
        if ($max <= 0) {
            return;
        }
        if (Request::contentLength() > $max) {
            Response::json(['ok' => false, 'error' => 'حجم درخواست بیش از حد مجاز است.'], 413);
        }
    }

    private static function isUniqueViolation(PDOException $e): bool
    {
        $sqlState = (string)$e->getCode();
        $driverCode = (int)($e->errorInfo[1] ?? 0);
        return $sqlState === '23000' || $driverCode === 1062;
    }

    public static function updateSettings(array $config): void
    {
        $user = Auth::requireUser($config);
        self::guardWrite($config, 'me_settings', (int)$user['id']);
        $data = Request::json();
        $updates = [];
        $values = [];
        $response = [];

        if (array_key_exists('last_seen_privacy', $data)) {
            $privacy = LastSeenService::normalizePrivacy($data['last_seen_privacy'] ?? null);
            if ($privacy === null) {
                Response::json(['ok' => false, 'error' => 'مقدار حریم خصوصی نامعتبر است.'], 422);
            }
            $updates[] = 'last_seen_privacy = ?';
            $values[] = $privacy;
            $response['last_seen_privacy'] = $privacy;
        }

        if (empty($updates)) {
            Response::json(['ok' => false, 'error' => 'پارامتر نامعتبر است.'], 422);
        }

        $pdo = Database::pdo();
        $now = date('Y-m-d H:i:s');
        $sql = 'UPDATE ' . $config['db']['prefix'] . 'users SET ' . implode(', ', $updates) . ', updated_at = ? WHERE id = ?';
        $values[] = $now;
        $values[] = $user['id'];
        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);

        Response::json(['ok' => true, 'data' => $response]);
    }

    public static function getProfile(array $config, int $userId): void
    {
        $me = Auth::requireUser($config);
        $viewerId = (int)$me['id'];
        $pdo = Database::pdo();

        if (!self::canViewProfile($pdo, $config, $viewerId, $userId)) {
            Response::json(['ok' => false, 'error' => 'دسترسی غیرمجاز.'], 403);
        }

        $stmt = $pdo->prepare('SELECT id, full_name, username, email, phone, bio, language, active_photo_id, last_seen_privacy, last_seen_at FROM ' . $config['db']['prefix'] . 'users WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        if (!$user) {
            Response::json(['ok' => false, 'error' => 'کاربر یافت نشد.'], 404);
        }

        $photosStmt = $pdo->prepare('SELECT id, file_name, thumbnail_name, width, height, is_active FROM ' . $config['db']['prefix'] . 'user_profile_photos WHERE user_id = ? AND deleted_at IS NULL ORDER BY created_at DESC');
        $photosStmt->execute([$userId]);
        $photos = $photosStmt->fetchAll();

        // Calculate active online status
        $onlineMap = \App\Core\PresenceService::onlineMap($config, [$userId]);
        $isOnline = isset($onlineMap[$userId]);
        $status = LastSeenService::statusFor($user['last_seen_at'] ?? null, $user['last_seen_privacy'] ?? null, $config, $isOnline);
        $user['status_text'] = $status['text'];
        $user['is_online'] = $status['is_online'];

        if ($viewerId !== $userId) {
            unset($user['email'], $user['phone'], $user['last_seen_privacy']);
        }

        Response::json(['ok' => true, 'data' => ['user' => $user, 'photos' => $photos]]);
    }

    private static function canViewProfile($pdo, array $config, int $viewerId, int $targetId): bool
    {
        if ($viewerId === $targetId) {
            return true;
        }

        $prefix = $config['db']['prefix'];
        $userOne = min($viewerId, $targetId);
        $userTwo = max($viewerId, $targetId);
        $conv = $pdo->prepare('SELECT id FROM ' . $prefix . 'conversations WHERE user_one_id = ? AND user_two_id = ? LIMIT 1');
        $conv->execute([$userOne, $userTwo]);
        if ($conv->fetch()) {
            return true;
        }

        $group = $pdo->prepare('SELECT gm1.group_id FROM ' . $prefix . 'group_members gm1
            INNER JOIN ' . $prefix . 'group_members gm2 ON gm2.group_id = gm1.group_id AND gm2.user_id = ? AND gm2.status = ?
            WHERE gm1.user_id = ? AND gm1.status = ?
            LIMIT 1');
        $group->execute([$targetId, 'active', $viewerId, 'active']);

        return (bool)$group->fetch();
    }

    public static function search(array $config): void
    {
        Auth::requireUser($config);
        $query = strtolower(trim(Request::param('query', '')));
        if ($query === '' || strlen($query) < 2) {
            Response::json(['ok' => true, 'data' => []]);
        }
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT id, full_name, username, active_photo_id FROM ' . $config['db']['prefix'] . 'users WHERE username LIKE ? ORDER BY username ASC LIMIT 20');
        $stmt->execute([$query . '%']);
        $users = $stmt->fetchAll();
        Response::json(['ok' => true, 'data' => $users]);
    }
}
