<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Auth;
use Tests\Support\Fixtures;
use Tests\Support\HttpIntegrationTestCase;

final class MediaAuthzTest extends HttpIntegrationTestCase
{
    public function testCannotFetchOtherUsersMediaByGuessingItsId(): void
    {
        $owner = Fixtures::createUser($this->pdo, $this->config, 'mediaowner');
        $attacker = Fixtures::createUser($this->pdo, $this->config, 'mediaattacker');
        $this->pdo->prepare('INSERT INTO ' . $this->config['db']['prefix'] . 'media_files (user_id, type, file_name, original_name, mime_type, size_bytes, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())')
            ->execute([$owner, 'file', 'private-test.bin', 'private-test.bin', 'application/octet-stream', 1]);
        $mediaId = (int)$this->pdo->lastInsertId();
        $response = $this->http->request('GET', '/api/media/' . $mediaId, null, Auth::issueToken(['id' => $attacker], $this->config));
        self::assertSame(404, $response['status'], $response['body']);
    }
}
