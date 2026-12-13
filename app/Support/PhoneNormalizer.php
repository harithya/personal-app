<?php

namespace App\Support;

use Illuminate\Support\Str;

class PhoneNormalizer
{
    public static function fromInput(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);

        if (! is_string($digits) || $digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        return $digits !== '' ? $digits : null;
    }

    public static function fromJid(string $jid): ?string
    {
        $server = Str::after($jid, '@');

        if (! in_array($server, ['s.whatsapp.net', 'c.us'], true)) {
            return null;
        }

        $local = Str::before($jid, '@');
        $number = Str::before($local, ':');

        return self::fromInput($number);
    }
}
