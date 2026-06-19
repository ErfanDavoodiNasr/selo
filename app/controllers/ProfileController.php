<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Filesystem;
use App\Core\ImageSafety;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\UploadPaths;

class ProfileController
{
    public static function uploadPhoto(array $config): void
    {
        $user = Auth::requireUser($config);
        self::guardWrite($config, 'profile_photo_upload', (int)$user['id']);
        if (!isset($_FILES['photo'])) {
            Response::json(['ok' => false, 'error' => 'فایل ارسال نشده است.'], 422);
        }
        $file = $_FILES['photo'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            Response::json(['ok' => false, 'error' => 'آپلود فایل ناموفق بود.'], 400);
        }
        $maxSize = $config['uploads']['max_size'] ?? (2 * 1024 * 1024);
        if ($file['size'] > $maxSize) {
            Response::json(['ok' => false, 'error' => 'حجم فایل بیش از حد مجاز است.'], 422);
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        if (!isset($allowed[$mime])) {
            Response::json(['ok' => false, 'error' => 'فرمت تصویر مجاز نیست.'], 422);
        }
        $uploadsCfg = $config['uploads'] ?? [];
        $imgCheck = ImageSafety::validateForDecode($file['tmp_name'], $uploadsCfg);
        if (!$imgCheck['ok']) {
            Response::json(['ok' => false, 'error' => $imgCheck['error']], 422);
        }
        $realMime = (string)($imgCheck['mime'] ?? '');
        if (!isset($allowed[$realMime])) {
            Response::json(['ok' => false, 'error' => 'فرمت تصویر معتبر نیست.'], 422);
        }
        $ext = $allowed[$realMime];
        $filename = bin2hex(random_bytes(16)) . '.' . $ext;
        $uploadDir = rtrim(UploadPaths::baseDir($config), '/');
        if (!Filesystem::ensureDir($uploadDir)) {
            Response::json(['ok' => false, 'error' => 'مسیر آپلود قابل نوشتن نیست.'], 500);
        }
        $destination = $uploadDir . '/' . $filename;
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            Response::json(['ok' => false, 'error' => 'ذخیره فایل ممکن نیست.'], 500);
        }
        Filesystem::ensureWritableFile($destination);

        $savedCheck = ImageSafety::validateForDecode($destination, $uploadsCfg);
        if (!$savedCheck['ok']) {
            @unlink($destination);
            Response::json(['ok' => false, 'error' => $savedCheck['error']], 422);
        }
        $width = (int)$savedCheck['width'];
        $height = (int)$savedCheck['height'];
        $thumbnailName = self::createThumbnail($destination, $uploadDir, $realMime, $uploadsCfg);

        $pdo = Database::pdo();
        try {
            $pdo->beginTransaction();
            $now = date('Y-m-d H:i:s');
            $insert = $pdo->prepare('INSERT INTO ' . $config['db']['prefix'] . 'user_profile_photos (user_id, file_name, mime_type, file_size, width, height, thumbnail_name, is_active, deleted_at, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 0, NULL, ?)');
            $insert->execute([$user['id'], $filename, $realMime, $file['size'], $width, $height, $thumbnailName, $now]);
            $photoId = (int)$pdo->lastInsertId();

            self::setActiveInternal($config, $user['id'], $photoId);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if (is_file($destination)) {
                @unlink($destination);
            }
            if ($thumbnailName !== null) {
                $thumbPath = rtrim($uploadDir, '/') . '/' . $thumbnailName;
                if (is_file($thumbPath)) {
                    @unlink($thumbPath);
                }
            }
            Response::json(['ok' => false, 'error' => 'ثبت عکس پروفایل در پایگاه‌داده ممکن نیست.'], 500);
        }

        Response::json(['ok' => true, 'data' => ['photo_id' => $photoId]]);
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

    private static function createThumbnail(string $source, string $uploadDir, string $mime, array $uploadsCfg = []): ?string
    {
        if (!extension_loaded('gd')) {
            return null;
        }
        $targetSize = 256;
        $imgCheck = ImageSafety::validateForDecode($source, $uploadsCfg, $targetSize * $targetSize);
        if (!$imgCheck['ok']) {
            return null;
        }
        $width = (int)$imgCheck['width'];
        $height = (int)$imgCheck['height'];
        if ($width <= 0 || $height <= 0) {
            return null;
        }

        $size = min($width, $height);
        $srcX = (int)(($width - $size) / 2);
        $srcY = (int)(($height - $size) / 2);
        $image = null;
        switch ($mime) {
            case 'image/jpeg':
                $image = @imagecreatefromjpeg($source);
                break;
            case 'image/png':
                $image = @imagecreatefrompng($source);
                break;
            case 'image/webp':
                if (function_exists('imagecreatefromwebp')) {
                    $image = @imagecreatefromwebp($source);
                }
                break;
        }
        if (!$image) {
            return null;
        }

        $thumb = imagecreatetruecolor($targetSize, $targetSize);
        imagecopyresampled($thumb, $image, 0, 0, $srcX, $srcY, $targetSize, $targetSize, $size, $size);

        $thumbName = 'profile_' . bin2hex(random_bytes(8)) . '.jpg';
        $thumbPath = rtrim($uploadDir, '/') . '/' . $thumbName;
        imagejpeg($thumb, $thumbPath, 85);
        Filesystem::ensureWritableFile($thumbPath);

        imagedestroy($thumb);
        imagedestroy($image);

        return $thumbName;
    }

    private static function setActiveInternal(array $config, int $userId, int $photoId, bool $validate = false): void
    {
        $pdo = Database::pdo();
        if ($validate) {
            $check = $pdo->prepare('SELECT id FROM ' . $config['db']['prefix'] . 'user_profile_photos WHERE id = ? AND user_id = ? AND deleted_at IS NULL LIMIT 1');
            $check->execute([$photoId, $userId]);
            if (!$check->fetch()) {
                Response::json(['ok' => false, 'error' => 'عکس یافت نشد.'], 404);
            }
        }
        $pdo->prepare('UPDATE ' . $config['db']['prefix'] . 'user_profile_photos SET is_active = 0 WHERE user_id = ?')->execute([$userId]);
        $pdo->prepare('UPDATE ' . $config['db']['prefix'] . 'user_profile_photos SET is_active = 1 WHERE id = ? AND user_id = ? AND deleted_at IS NULL')->execute([$photoId, $userId]);
        $pdo->prepare('UPDATE ' . $config['db']['prefix'] . 'users SET active_photo_id = ? WHERE id = ?')->execute([$photoId, $userId]);
    }

    public static function setActive(array $config): void
    {
        $user = Auth::requireUser($config);
        self::guardWrite($config, 'profile_photo_set_active', (int)$user['id']);
        $data = json_decode(file_get_contents('php://input'), true) ?: [];
        $photoId = (int)($data['photo_id'] ?? 0);
        if ($photoId <= 0) {
            Response::json(['ok' => false, 'error' => 'شناسه عکس نامعتبر است.'], 422);
        }
        self::setActiveInternal($config, $user['id'], $photoId, true);
        Response::json(['ok' => true]);
    }

    public static function deletePhoto(array $config, int $photoId): void
    {
        $user = Auth::requireUser($config);
        self::guardWrite($config, 'profile_photo_delete', (int)$user['id']);
        if ($photoId <= 0) {
            Response::json(['ok' => false, 'error' => 'شناسه عکس نامعتبر است.'], 422);
        }
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT file_name, thumbnail_name, is_active FROM ' . $config['db']['prefix'] . 'user_profile_photos WHERE id = ? AND user_id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$photoId, $user['id']]);
        $photo = $stmt->fetch();
        if (!$photo) {
            Response::json(['ok' => false, 'error' => 'عکس یافت نشد.'], 404);
        }

        $now = date('Y-m-d H:i:s');
        $pdo->prepare('UPDATE ' . $config['db']['prefix'] . 'user_profile_photos SET is_active = 0, deleted_at = ? WHERE id = ? AND user_id = ?')->execute([$now, $photoId, $user['id']]);
        if ((int)$photo['is_active'] === 1) {
            $pdo->prepare('UPDATE ' . $config['db']['prefix'] . 'users SET active_photo_id = NULL WHERE id = ?')->execute([$user['id']]);
        }

        $uploadDir = rtrim(UploadPaths::baseDir($config), '/');
        $path = $uploadDir . '/' . $photo['file_name'];
        if (is_file($path)) {
            @unlink($path);
        }
        if (!empty($photo['thumbnail_name'])) {
            $thumbPath = $uploadDir . '/' . $photo['thumbnail_name'];
            if (is_file($thumbPath)) {
                @unlink($thumbPath);
            }
        }

        Response::json(['ok' => true]);
    }
}
