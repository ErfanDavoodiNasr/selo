<?php
declare(strict_types=1);

namespace App\Core;

class InstallerCleanup
{
    public static function removeIfPresent(string $basePath): bool
    {
        $removed = false;
        $targets = [
            $basePath . '/public/install',
            $basePath . '/install',
            $basePath . '/install.php',
            $basePath . '/public/install.php',
            $basePath . '/install/index.php',
        ];

        foreach ($targets as $target) {
            if (is_dir($target)) {
                self::removeDirectory($target);
                $removed = true;
                continue;
            }
            if (is_file($target) && @unlink($target)) {
                $removed = true;
            }
        }

        return $removed;
    }

    private static function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $items = @scandir($dir);
        if (!is_array($items)) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path)) {
                self::removeDirectory($path);
            } elseif (is_file($path)) {
                @unlink($path);
            }
        }

        @rmdir($dir);
    }

    public static function isInstallRequest(): bool
    {
        $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
        if ($script === '') {
            return false;
        }

        return str_contains($script, '/install')
            || str_ends_with($script, '/install.php');
    }
}
