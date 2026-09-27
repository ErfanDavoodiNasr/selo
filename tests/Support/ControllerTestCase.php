<?php
declare(strict_types=1);

namespace Tests\Support;

use App\Core\Database;
use PDO;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

abstract class ControllerTestCase extends TestCase
{
    protected PDO $pdo;
    protected array $config;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pdo = TestDatabase::connectOrSkip($this);
        $this->config = TestDatabase::config();
        TestDatabase::createFreshSchema($this->pdo);
        TestDatabase::reset($this->pdo);
        $reflection = new ReflectionClass(Database::class);
        $property = $reflection->getProperty('pdo');
        $property->setAccessible(true);
        $property->setValue(null, $this->pdo);
    }
}
