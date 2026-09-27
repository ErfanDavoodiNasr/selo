<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('SELO_SKIP_DB_BOOTSTRAP', true);

$autoload = BASE_PATH . '/vendor/autoload.php';
if (!is_file($autoload)) {
    fwrite(STDERR, "Composer dependencies are not installed. Run composer install.\n");
    exit(1);
}
require_once $autoload;

require_once BASE_PATH . '/app/bootstrap.php';

spl_autoload_register(static function (string $class): void {
    $prefix = 'Tests\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $path = BASE_PATH . '/tests/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});
