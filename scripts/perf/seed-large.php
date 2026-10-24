#!/usr/bin/env php
<?php
declare(strict_types=1);

/**
 * Large-data seed for performance baselines.
 * Usage:
 *   SELO_PERF_CONFIG=config/config.perf.php php scripts/perf/seed-large.php \
 *     --users=10000 --messages=1000000 --groups=2000 --media=0 --conversations=5000
 *
 * Defaults are smaller for a quick baseline pass; pass full sizes for DB bottleneck hunting.
 */

if ($argc > 1 && in_array($argv[1], ['-h', '--help'], true)) {
    fwrite(STDOUT, "See script header for usage.\n");
    exit(0);
}

define('BASE_PATH', dirname(__DIR__, 2));
require BASE_PATH . '/vendor/autoload.php';
require BASE_PATH . '/app/bootstrap.php';

$configPath = getenv('SELO_PERF_CONFIG') ?: (BASE_PATH . '/config/config.perf.php');
if (!is_file($configPath)) {
    fwrite(STDERR, "Missing config: {$configPath}\n");
    exit(1);
}
/** @var array $config */
$config = require $configPath;

$opts = [
    'users' => 1000,
    'messages' => 50000,
    'groups' => 200,
    'media' => 0,
    'conversations' => 500,
    'messages_per_hot_chat' => 10000,
];
foreach (array_slice($argv, 1) as $arg) {
    if (preg_match('/^--([a-z_]+)=(\d+)$/', $arg, $m)) {
        $opts[$m[1]] = (int)$m[2];
    }
}

$pdo = new PDO(
    sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $config['db']['host'],
        (int)($config['db']['port'] ?? 3306),
        $config['db']['name']
    ),
    $config['db']['user'],
    $config['db']['pass'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$prefix = $config['db']['prefix'];
$now = date('Y-m-d H:i:s');
$hash = password_hash('Strong!Pass1', PASSWORD_BCRYPT, ['cost' => 10]);

function trunc(PDO $pdo, string $prefix): void
{
    $tables = $pdo->query(
        "SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name LIKE " . $pdo->quote($prefix . '%')
    )->fetchAll(PDO::FETCH_COLUMN);
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    foreach ($tables as $table) {
        $pdo->exec('TRUNCATE TABLE `' . str_replace('`', '``', (string)$table) . '`');
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
}

$t0 = microtime(true);
fwrite(STDOUT, sprintf("Seeding users=%d conversations=%d messages=%d groups=%d ...\n", $opts['users'], $opts['conversations'], $opts['messages'], $opts['groups']));
trunc($pdo, $prefix);

// Users
$batch = 500;
$userSql = 'INSERT INTO `' . $prefix . 'users` (full_name, username, email, password_hash, language, created_at, updated_at) VALUES ';
for ($i = 1; $i <= $opts['users']; $i += $batch) {
    $values = [];
    $params = [];
    $end = min($opts['users'], $i + $batch - 1);
    for ($u = $i; $u <= $end; $u++) {
        $values[] = '(?,?,?,?,?,?,?)';
        $params[] = 'User ' . $u;
        $params[] = 'user' . $u;
        $params[] = 'user' . $u . '@gmail.com';
        $params[] = $hash;
        $params[] = 'fa';
        $params[] = $now;
        $params[] = $now;
    }
    $pdo->prepare($userSql . implode(',', $values))->execute($params);
}
fwrite(STDOUT, 'users done in ' . round(microtime(true) - $t0, 2) . "s\n");

// Conversations between user1 and others (and some pairs)
$convIds = [];
$insConv = $pdo->prepare('INSERT INTO `' . $prefix . 'conversations` (user_one_id, user_two_id, created_at) VALUES (?,?,?)');
$maxPairs = min($opts['conversations'], max(1, $opts['users'] - 1));
for ($c = 1; $c <= $maxPairs; $c++) {
    $a = 1;
    $b = $c + 1;
    if ($b > $opts['users']) {
        $a = (($c - 1) % $opts['users']) + 1;
        $b = (($c) % $opts['users']) + 1;
        if ($a === $b) {
            $b = ($b % $opts['users']) + 1;
        }
    }
    $one = min($a, $b);
    $two = max($a, $b);
    try {
        $insConv->execute([$one, $two, $now]);
        $convIds[] = (int)$pdo->lastInsertId();
    } catch (PDOException $e) {
        // unique pair collision
    }
}
fwrite(STDOUT, 'conversations=' . count($convIds) . ' in ' . round(microtime(true) - $t0, 2) . "s\n");

// Hot chat: first conversation gets many messages
$hotConv = $convIds[0] ?? null;
$msgLeft = $opts['messages'];
$msgBatch = 1000;
$insMsg = 'INSERT INTO `' . $prefix . 'messages` (conversation_id, group_id, sender_id, recipient_id, type, body, created_at) VALUES ';

if ($hotConv !== null) {
    $hotCount = min($opts['messages_per_hot_chat'], $msgLeft);
    for ($i = 0; $i < $hotCount; $i += $msgBatch) {
        $n = min($msgBatch, $hotCount - $i);
        $values = [];
        $params = [];
        for ($m = 0; $m < $n; $m++) {
            $sender = (($i + $m) % 2 === 0) ? 1 : 2;
            $recipient = $sender === 1 ? 2 : 1;
            $values[] = '(?,?,?,?,?,?,?)';
            $params[] = $hotConv;
            $params[] = null;
            $params[] = $sender;
            $params[] = $recipient;
            $params[] = 'text';
            $params[] = 'hot-msg-' . ($i + $m);
            $params[] = $now;
        }
        $pdo->prepare($insMsg . implode(',', $values))->execute($params);
    }
    $msgLeft -= $hotCount;
    fwrite(STDOUT, "hot_chat_messages={$hotCount}\n");
}

// Spread remaining messages across conversations
$convCount = max(1, count($convIds));
$idx = 0;
while ($msgLeft > 0 && $convCount > 0) {
    $n = min($msgBatch, $msgLeft);
    $values = [];
    $params = [];
    for ($m = 0; $m < $n; $m++) {
        $convId = $convIds[$idx % $convCount];
        $idx++;
        $sender = 1;
        $recipient = 2;
        $values[] = '(?,?,?,?,?,?,?)';
        $params[] = $convId;
        $params[] = null;
        $params[] = $sender;
        $params[] = $recipient;
        $params[] = 'text';
        $params[] = 'msg-' . $msgLeft;
        $params[] = $now;
    }
    $pdo->prepare($insMsg . implode(',', $values))->execute($params);
    $msgLeft -= $n;
}
fwrite(STDOUT, 'messages done in ' . round(microtime(true) - $t0, 2) . "s\n");

// Groups
$insGroup = $pdo->prepare('INSERT INTO `' . $prefix . 'groups` (owner_user_id, title, privacy_type, public_handle, created_at, updated_at) VALUES (?,?,?,?,?,?)');
$insMember = $pdo->prepare('INSERT INTO `' . $prefix . 'group_members` (group_id, user_id, role, status, joined_at, removed_at) VALUES (?,?,?,?,?,NULL)');
for ($g = 1; $g <= $opts['groups']; $g++) {
    $owner = (($g - 1) % $opts['users']) + 1;
    $handle = 'g' . $g;
    $insGroup->execute([$owner, 'Group ' . $g, 'public', $handle, $now, $now]);
    $gid = (int)$pdo->lastInsertId();
    $insMember->execute([$gid, $owner, 'owner', 'active', $now]);
    // a few members
    for ($k = 1; $k <= 5; $k++) {
        $uid = (($owner + $k - 1) % $opts['users']) + 1;
        if ($uid === $owner) {
            continue;
        }
        try {
            $insMember->execute([$gid, $uid, 'member', 'active', $now]);
        } catch (PDOException $e) {
        }
    }
}
fwrite(STDOUT, 'groups done in ' . round(microtime(true) - $t0, 2) . "s\n");

$counts = [
    'users' => (int)$pdo->query('SELECT COUNT(*) FROM `' . $prefix . 'users`')->fetchColumn(),
    'conversations' => (int)$pdo->query('SELECT COUNT(*) FROM `' . $prefix . 'conversations`')->fetchColumn(),
    'messages' => (int)$pdo->query('SELECT COUNT(*) FROM `' . $prefix . 'messages`')->fetchColumn(),
    'groups' => (int)$pdo->query('SELECT COUNT(*) FROM `' . $prefix . 'groups`')->fetchColumn(),
    'group_members' => (int)$pdo->query('SELECT COUNT(*) FROM `' . $prefix . 'group_members`')->fetchColumn(),
];
fwrite(STDOUT, 'SEED_OK ' . json_encode($counts, JSON_UNESCAPED_UNICODE) . ' elapsed_s=' . round(microtime(true) - $t0, 2) . "\n");
