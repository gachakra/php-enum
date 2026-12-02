<?php

declare(strict_types=1);

namespace Notonza\PhpEnumEx\Internal;

use TypeError;
use UnitEnum;

/** @internal */
final class NativeCaseLookup {

    private function __construct() {}

    /**
     * @template TCase of UnitEnum
     * @param list<TCase> $cases
     * @return TCase|null
     */
    public static function byName(array $cases, mixed $name): ?UnitEnum {
        if (!is_string($name)) {
            throw new TypeError('Enum case name must be string, but ' . get_debug_type($name) . ' given');
        }

        foreach ($cases as $case) {
            if ($case->name === $name) {
                return $case;
            }
        }

        return null;
    }

    /**
     * @template TCase of UnitEnum
     * @param list<TCase> $cases
     * @return TCase|null
     */
    public static function byValue(array $cases, mixed $value): ?UnitEnum {
        if (!is_int($value) && !is_string($value)) {
            throw new TypeError('Enum value must be int or string, but ' . get_debug_type($value) . ' given');
        }

        foreach ($cases as $case) {
            if (NativeCaseValue::of($case) === $value) {
                return $case;
            }
        }

        return null;
    }

    /** @param list<UnitEnum> $cases */
    public static function hasName(array $cases, mixed $name): bool {
        return is_string($name) && self::byName($cases, $name) !== null;
    }

    /** @param list<UnitEnum> $cases */
    public static function hasValue(array $cases, mixed $value): bool {
        return (is_int($value) || is_string($value))
            && self::byValue($cases, $value) !== null;
    }
}
