<?php

namespace App\Libraries;

class Text
{
    /**
     * Longitud en caracteres con fallback si mbstring no está disponible.
     */
    public static function length(string $value): int
    {
        if (function_exists('mb_strlen')) {
            return mb_strlen($value, 'UTF-8');
        }

        $count = preg_match_all('/./us', $value);

        return $count === false ? strlen($value) : $count;
    }
}
