<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\InstallerCleanup;
use PHPUnit\Framework\TestCase;

final class InstallerCleanupGuardTest extends TestCase
{
    public function testTestingModeSkipsInstallerRemoval(): void
    {
        putenv('SELO_TESTING=1');
        $_ENV['SELO_TESTING'] = '1';
        $base = sys_get_temp_dir() . '/selo-installer-guard-' . bin2hex(random_bytes(4));
        mkdir($base . '/public/install', 0777, true);
        file_put_contents($base . '/public/install/index.php', '<?php // probe');
        file_put_contents($base . '/install.php', '<?php // probe');

        // Mimic bootstrap guard.
        if (getenv('SELO_TESTING') !== '1') {
            InstallerCleanup::removeIfPresent($base);
        }

        self::assertFileExists($base . '/public/install/index.php');
        self::assertFileExists($base . '/install.php');

        putenv('SELO_TESTING');
        unset($_ENV['SELO_TESTING']);
        InstallerCleanup::removeIfPresent($base);
        self::assertFileDoesNotExist($base . '/public/install/index.php');
        self::assertFileDoesNotExist($base . '/install.php');
        @rmdir($base . '/public/install');
        @rmdir($base . '/public');
        @rmdir($base);
    }
}
