<?php

namespace App\Core;

class SqlLike
{
    public static function escape(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    public static function prefixPattern(string $value): string
    {
        return self::escape($value) . '%';
    }
}
