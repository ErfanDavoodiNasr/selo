<?php

namespace App\Core;

use PDOException;

class DbUtils
{
    public static function isUniqueViolation(PDOException $e): bool
    {
        $sqlState = (string)$e->getCode();
        $driverCode = (int)($e->errorInfo[1] ?? 0);
        return $sqlState === '23000' || $driverCode === 1062;
    }
}
