<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Throwable;

/**
 * The SPA sends the user's local calendar date ("YYYY-MM-DD") so that "today" rolls over at
 * the user's midnight rather than the server's. Anything missing or malformed means server today.
 */
final class ClientDate
{
    public static function parse(mixed $value): CarbonImmutable
    {
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            try {
                return CarbonImmutable::createFromFormat('!Y-m-d', $value);
            } catch (Throwable) {
                // fall through to today
            }
        }

        return CarbonImmutable::today();
    }
}
