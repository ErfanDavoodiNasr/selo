<?php
declare(strict_types=1);

namespace Tests\Support;

use RuntimeException;

final class TestServer
{
    private static $process = null;
    private static ?int $port = null;
    private static ?string $configPath = null;

    public static function start(): string
    {
        if (self::$process !== null) {
            return self::url();
        }
        self::$port = self::freePort();
        self::$configPath = tempnam(sys_get_temp_dir(), 'selo-test-config-');
        if (self::$configPath === false) {
            throw new RuntimeException('Could not create test config.');
        }
        file_put_contents(self::$configPath, "<?php\nreturn " . var_export(TestDatabase::config(), true) . ";\n");
        $command = escapeshellarg(PHP_BINARY) . ' -S 127.0.0.1:' . self::$port . ' -t ' . escapeshellarg(BASE_PATH . '/public') . ' ' . escapeshellarg(BASE_PATH . '/public/index.php');
        $env = [];
        foreach ($_ENV as $key => $value) {
            if (is_string($key) && (is_string($value) || is_numeric($value))) {
                $env[$key] = (string)$value;
            }
        }
        foreach (['PATH', 'HOME', 'TMPDIR', 'TMP', 'TEMP', 'USER', 'LOGNAME', 'SHELL', 'LANG', 'LC_ALL'] as $key) {
            $value = getenv($key);
            if (is_string($value) && $value !== '') {
                $env[$key] = $value;
            }
        }
        $env['SELO_TESTING'] = '1';
        $env['SELO_TEST_CONFIG'] = self::$configPath;
        self::$process = proc_open($command, [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes, BASE_PATH, $env);
        if (!is_resource(self::$process)) {
            throw new RuntimeException('Could not start PHP test server.');
        }
        foreach ($pipes as $pipe) {
            fclose($pipe);
        }
        for ($i = 0; $i < 30; $i++) {
            if (@file_get_contents(self::url() . '/api/me') !== false || isset($http_response_header)) {
                return self::url();
            }
            usleep(100000);
        }
        self::stop();
        throw new RuntimeException('PHP test server did not start.');
    }

    public static function url(): string
    {
        return 'http://127.0.0.1:' . self::$port;
    }

    public static function stop(): void
    {
        if (is_resource(self::$process)) {
            proc_terminate(self::$process);
            proc_close(self::$process);
        }
        self::$process = null;
        if (self::$configPath !== null && is_file(self::$configPath)) {
            unlink(self::$configPath);
        }
        self::$configPath = null;
        self::$port = null;
    }

    private static function freePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
        if ($socket === false) {
            throw new RuntimeException('Could not allocate test port: ' . $error);
        }
        $name = stream_socket_get_name($socket, false);
        fclose($socket);
        return (int)substr(strrchr((string)$name, ':'), 1);
    }
}
