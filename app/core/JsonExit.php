<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Thrown instead of exit when SELO_TESTING=1 so PHPUnit's built-in server
 * can keep serving requests inside the same long-lived PHP process.
 */
final class JsonExit extends RuntimeException
{
    public function __construct(private int $statusCode = 200)
    {
        parent::__construct('selo_json_exit', $statusCode);
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }
}
