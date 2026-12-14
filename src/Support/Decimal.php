<?php

declare(strict_types=1);

namespace Pest\Support;

use Stringable;

/**
 * @internal
 */
final class Decimal
{
    public static function normalize(mixed $value): ?string
    {
        if (! is_int($value) && ! is_string($value) && ! $value instanceof Stringable) {
            return null;
        }

        if (preg_match('/^([+-]?)(\d*)(?:\.(\d*))?$/', (string) $value, $parts) !== 1 || $parts[2].($parts[3] ?? '') === '') {
            return null;
        }

        $integer = ltrim($parts[2], '0');
        $fraction = rtrim($parts[3] ?? '', '0');
        $magnitude = ($integer === '' ? '0' : $integer).($fraction === '' ? '' : '.'.$fraction);

        return $parts[1] === '-' && $magnitude !== '0' ? '-'.$magnitude : $magnitude;
    }
}
