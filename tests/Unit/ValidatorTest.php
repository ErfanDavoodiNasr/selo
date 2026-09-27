<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Validator;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    public function testPasswordPolicy(): void
    {
        self::assertSame([], Validator::password('Strong!Pass1'));
        self::assertNotEmpty(Validator::password('password'));
    }

    public function testUsernamePolicy(): void
    {
        self::assertTrue(Validator::username('valid_user'));
        self::assertFalse(Validator::username('bad group'));
        self::assertFalse(Validator::username('mygroup'));
    }

    public function testMessageBodyBounds(): void
    {
        self::assertTrue(Validator::messageBody('hello'));
        self::assertFalse(Validator::messageBody(''));
        self::assertFalse(Validator::messageBody(str_repeat('a', 4001)));
    }
}
