<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Auth;
use Tests\Support\Fixtures;
use Tests\Support\HttpIntegrationTestCase;

final class GroupAuthzTest extends HttpIntegrationTestCase
{
    public function testMemberCanLeaveGroup(): void
    {
        $owner = Fixtures::createUser($this->pdo, $this->config, 'groupowner');
        $member = Fixtures::createUser($this->pdo, $this->config, 'groupleaver');
        $group = Fixtures::createGroup($this->pdo, $this->config, $owner);
        Fixtures::addMember($this->pdo, $this->config, $group, $member);
        $response = $this->http->request('POST', '/api/groups/' . $group . '/leave', [], Auth::issueToken(['id' => $member], $this->config));
        self::assertSame(200, $response['status'], $response['body']);
        self::assertSame('removed', $this->pdo->query('SELECT status FROM ' . $this->config['db']['prefix'] . 'group_members WHERE group_id = ' . $group . ' AND user_id = ' . $member)->fetchColumn());
    }

    public function testRemovedMemberCannotReadGroupMessages(): void
    {
        $owner = Fixtures::createUser($this->pdo, $this->config, 'readowner');
        $removed = Fixtures::createUser($this->pdo, $this->config, 'readremoved');
        $group = Fixtures::createGroup($this->pdo, $this->config, $owner);
        Fixtures::addMember($this->pdo, $this->config, $group, $removed, 'member', 'removed');
        $response = $this->http->request('GET', '/api/groups/' . $group . '/messages', null, Auth::issueToken(['id' => $removed], $this->config));
        self::assertSame(403, $response['status'], $response['body']);
    }

    public function testRemovedMemberCannotReuseConsumedInviteToken(): void
    {
        $owner = Fixtures::createUser($this->pdo, $this->config, 'inviteowner');
        $removed = Fixtures::createUser($this->pdo, $this->config, 'inviteremoved');
        $group = Fixtures::createGroup($this->pdo, $this->config, $owner);
        Fixtures::addMember($this->pdo, $this->config, $group, $removed, 'member', 'removed');
        $token = str_repeat('a', 48);
        $this->pdo->prepare('INSERT INTO ' . $this->config['db']['prefix'] . 'group_invite_tokens (group_id, token_hash, issued_by_user_id, expires_at, used_at, used_by_user_id, created_at) VALUES (?, SHA2(?, 256), ?, DATE_ADD(NOW(), INTERVAL 5 MINUTE), NOW(), ?, NOW())')->execute([$group, $token, $owner, $removed]);
        $response = $this->http->request('POST', '/api/groups/join-by-link', ['token' => $token], Auth::issueToken(['id' => $removed], $this->config));
        self::assertContains($response['status'], [403, 404], $response['body']);
        self::assertSame('removed', $this->pdo->query('SELECT status FROM ' . $this->config['db']['prefix'] . 'group_members WHERE group_id = ' . $group . ' AND user_id = ' . $removed)->fetchColumn());
    }
}
