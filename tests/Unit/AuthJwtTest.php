<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Auth;
use App\Core\Utils;
use Tests\Support\ControllerTestCase;
use Tests\Support\Fixtures;

final class AuthJwtTest extends ControllerTestCase
{
    public function testWeakSecretIsRejected(): void
    {
        self::assertFalse(Auth::isConfiguredJwtSecret('CHANGE_ME'));
        self::assertFalse(Auth::isConfiguredJwtSecret(str_repeat('a', 31)));
    }

    public function testValidTokenRoundTripsToExistingUser(): void
    {
        $id = Fixtures::createUser($this->pdo, $this->config, 'jwtuser');
        $token = Auth::issueToken(['id' => $id], $this->config);
        self::assertSame($id, (int)Auth::userFromToken($this->config, $token)['id']);
    }

    public function testExpiredTokenIsRejected(): void
    {
        $id = Fixtures::createUser($this->pdo, $this->config, 'expireduser');
        $header = Utils::base64UrlEncode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = Utils::base64UrlEncode(json_encode(['sub' => $id, 'exp' => time() - 1, 'jti' => 'expired']));
        $signature = Utils::base64UrlEncode(hash_hmac('sha256', $header . '.' . $payload, $this->config['app']['jwt_secret'], true));
        self::assertNull(Auth::userFromToken($this->config, $header . '.' . $payload . '.' . $signature));
    }

    public function testAlgorithmConfusionTokenIsRejected(): void
    {
        $id = Fixtures::createUser($this->pdo, $this->config, 'alguser');
        $header = Utils::base64UrlEncode(json_encode(['alg' => 'none', 'typ' => 'JWT']));
        $payload = Utils::base64UrlEncode(json_encode(['sub' => $id, 'exp' => time() + 3600, 'jti' => 'badalg']));
        $signature = Utils::base64UrlEncode(hash_hmac('sha256', $header . '.' . $payload, $this->config['app']['jwt_secret'], true));
        self::assertNull(Auth::userFromToken($this->config, $header . '.' . $payload . '.' . $signature));
    }
}
