<?php

namespace App\Support;

class Phone
{
    // 05XXXXXXXX, 5XXXXXXXX, 9665XXXXXXXX or +9665XXXXXXXX.
    public const PATTERN = '/^(\+?966|0)?5\d{8}$/';

    // "+966 50 123 4567", "966501234567" and "501234567" all become "0501234567".
    // Something that doesn't look like a mobile number comes back as typed (just without spaces and dashes),
    // so the validation rule can refuse it. Empty becomes null.
    public static function normalize(?string $value): ?string
    {
        $phone = preg_replace('/[\s-]+/', '', (string) $value);

        if ($phone === '') {
            return null;
        }

        if (preg_match('/^(?:\+?966|0)?(5\d{8})$/', $phone, $match)) {
            return '0' . $match[1];
        }

        return $phone;
    }
}
