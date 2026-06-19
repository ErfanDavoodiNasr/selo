#!/usr/bin/env php
<?php
declare(strict_types=1);

/**
 * Composer extracts some packages into a single nested folder on exFAT volumes.
 * Flatten those directories so autoload files resolve correctly.
 */
$vendor = __DIR__ . '/../vendor';
if (!is_dir($vendor)) {
    exit(0);
}

$iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($vendor, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
);

$packages = [];
foreach (new DirectoryIterator($vendor) as $vendorDir) {
    if (!$vendorDir->isDir() || $vendorDir->isDot()) {
        continue;
    }
    foreach (new DirectoryIterator($vendorDir->getPathname()) as $packageDir) {
        if (!$packageDir->isDir() || $packageDir->isDot()) {
            continue;
        }
        $packages[] = $packageDir->getPathname();
    }
}

foreach ($packages as $packagePath) {
    $children = array_values(array_filter(scandir($packagePath) ?: [], static fn(string $name): bool => $name !== '.' && $name !== '..' && !str_starts_with($name, '._')));
    if (count($children) !== 1) {
        continue;
    }
    $nested = $packagePath . DIRECTORY_SEPARATOR . $children[0];
    if (!is_dir($nested)) {
        continue;
    }
    foreach (scandir($nested) ?: [] as $name) {
        if ($name === '.' || $name === '..' || str_starts_with($name, '._')) {
            continue;
        }
        $from = $nested . DIRECTORY_SEPARATOR . $name;
        $to = $packagePath . DIRECTORY_SEPARATOR . $name;
        if (file_exists($to)) {
            is_dir($to) ? removeTree($to) : unlink($to);
        }
        rename($from, $to);
    }
    removeTree($nested);
}

function removeTree(string $path): void
{
    if (!is_dir($path)) {
        return;
    }
    foreach (scandir($path) ?: [] as $name) {
        if ($name === '.' || $name === '..') {
            continue;
        }
        $child = $path . DIRECTORY_SEPARATOR . $name;
        is_dir($child) ? removeTree($child) : unlink($child);
    }
    rmdir($path);
}
