<?php

declare(strict_types=1);

namespace Notonza\PhpEnumEx\NativeTraits;

use BackedEnum;
use LogicException;
use TypeError;
use ValueError;

/** @phpstan-require-implements BackedEnum */
trait BackedEnumCollections {

    use EnumCollections;

    /**
     * @return list<static>
     * @throws LogicException If this trait is used by a non-backed enum.
     */
    private static function backedCases(): array {
        // @phpstan-ignore function.alreadyNarrowedType (Runtime guard for callers without static analysis.)
        if (!is_a(static::class, BackedEnum::class, true)) {
            throw new LogicException('BackedEnumCollections requires a backed enum: ' . static::class);
        }

        return static::cases();
    }

    /** @return list<int|string> */
    public static function values(): array {
        $values = [];
        foreach (self::backedCases() as $case) {
            $values[] = $case->value;
        }

        return $values;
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
        $cases = self::backedCases();
        if (!is_int($value) && !is_string($value)) {
            throw new TypeError('Enum backing value must be int or string, but ' . get_debug_type($value) . ' given');
        }

        foreach ($cases as $case) {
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
        foreach (self::backedCases() as $case) {
            $elements[$case->value] = $case;
        }

        return $elements;
    }
}
