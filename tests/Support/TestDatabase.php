<?php
declare(strict_types=1);

namespace Tests\Support;

use App\Core\SchemaMigrator;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;

final class TestDatabase
{
    public static function config(): array
    {
        $prefix = getenv('SELO_TEST_DB_PREFIX') ?: 't_';
        return [
            'installed' => true,
            'app' => [
                'name' => 'SELO Test',
                'url' => 'http://127.0.0.1',
                'timezone' => 'UTC',
                'jwt_secret' => 'test-only-jwt-secret-must-be-at-least-thirty-two-characters',
                'jwt_ttl_seconds' => 3600,
                'refresh_ttl_seconds' => 3600,
            ],
            'db' => [
                'host' => getenv('SELO_TEST_DB_HOST') ?: '127.0.0.1',
                'port' => (int)(getenv('SELO_TEST_DB_PORT') ?: 3307),
                'name' => getenv('SELO_TEST_DB_NAME') ?: 'selo_test',
                'user' => getenv('SELO_TEST_DB_USER') ?: 'selo',
                'pass' => getenv('SELO_TEST_DB_PASS') ?: 'selo_test',
                'prefix' => $prefix,
            ],
            'uploads' => [
                'dir' => BASE_PATH . '/storage/test-uploads',
                'media_dir' => BASE_PATH . '/storage/test-uploads/media',
                'max_files_per_request' => 10,
            ],
            'rate_limits' => [
                'max_body_bytes' => [],
                'max_array_items' => ['send_media_ids' => 10, 'ack_message_ids' => 500],
                'endpoints' => ['ttl_hours' => 1, 'default' => ['ip_burst' => 1000, 'user_burst' => 1000, 'window_seconds' => 60]],
            ],
            'groups' => ['invite_token_ttl_seconds' => 900],
            'presence' => ['online_window_seconds' => 60, 'ping_interval_seconds' => 0, 'last_seen_touch_seconds' => 0],
            'reactions' => ['cooldown_seconds' => 0, 'rate_limit' => ['max_attempts' => 100, 'window_minutes' => 1, 'lock_minutes' => 1]],
            'logging' => ['level' => 'ERROR'],
        ];
    }

    public static function connectOrSkip(TestCase $test): PDO
    {
        try {
            $config = self::config()['db'];
            $pdo = new PDO(
                sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $config['host'], $config['port'], $config['name']),
                $config['user'],
                $config['pass'],
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
            return $pdo;
        } catch (PDOException $exception) {
            $test->markTestSkipped('Test MySQL is unavailable: ' . $exception->getMessage());
        }
    }

    public static function createFreshSchema(PDO $pdo): void
    {
        SchemaMigrator::applyFile($pdo, BASE_PATH . '/database/schema.sql', self::config()['db']['prefix']);
    }

    public static function reset(PDO $pdo): void
    {
        $prefix = self::config()['db']['prefix'];
        $tables = $pdo->query('SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name LIKE ' . $pdo->quote($prefix . '%'))->fetchAll(PDO::FETCH_COLUMN);
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($tables as $table) {
            $pdo->exec('TRUNCATE TABLE `' . str_replace('`', '``', (string)$table) . '`');
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }
}
