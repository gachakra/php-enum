<?php

declare(strict_types=1);

namespace Gachakra\PhpEnum\Traits;

use BackedEnum;
use TypeError;
use ValueError;

/** @phpstan-require-implements BackedEnum */
trait BackedEnumCollections {

    use EnumCollections;

    /** @return list<int|string> */
    public static function values(): array {
        return array_map(
            static fn (BackedEnum $case): int|string => $case->value,
            static::cases(),
        );
    }

    public static function hasValue(mixed $value): bool {
        return in_array($value, static::values(), true);
    }

    /**
     * Unlike native from(), this lookup never coerces the input in weak typing mode.
     *
     * @throws TypeError If the input is neither int nor string.
     * @throws ValueError If no case has the exact backing value.
     */
    public static function fromValue(mixed $value): static {
        if (!is_int($value) && !is_string($value)) {
            throw new TypeError('Enum backing value must be int or string, but ' . get_debug_type($value) . ' given');
        }

        foreach (static::cases() as $case) {
            if ($case->value === $value) {
                return $case;
            }
        }

        throw new ValueError('Unknown backing value for ' . static::class . ': ' . var_export($value, true));
    }

    /**
     * PHP converts integer-like string keys to integers.
     *
     * @return array<int|string, static>
     */
    public static function valueToElement(): array {
        $elements = [];
        foreach (static::cases() as $case) {
            $elements[$case->value] = $case;
        }

        return $elements;
    }
}
