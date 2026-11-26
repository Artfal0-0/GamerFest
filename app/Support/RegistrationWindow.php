<?php

namespace App\Support;

use Carbon\CarbonImmutable;

class RegistrationWindow
{
    public const TIMEZONE = 'America/Guayaquil';

    public const CLOSES_AT = '2026-12-08 20:00:00';

    public static function isOpen(): bool
    {
        return now(self::TIMEZONE)->lt(CarbonImmutable::parse(self::CLOSES_AT, self::TIMEZONE));
    }
}
