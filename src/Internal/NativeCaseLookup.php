<?php

declare(strict_types=1);

namespace Notonza\PhpEnumEx\Internal;

use TypeError;
use UnitEnum;

/**
 * Examples below assume App\Currency is an int-backed enum with JPY = 392, USD = 840 and EUR = 978,
 * and App\Direction is a pure enum with North and South, in that declaration order.
 *
 * @internal
 */
final class NativeCaseLookup {

    private function __construct() {}

    /**
     * Maps native cases by their exact names in the supplied order.
     *
     * Example:
     * NativeCaseLookup::mapByName(Currency::cases());
     * // ['JPY' => Currency::JPY, 'USD' => Currency::USD, 'EUR' => Currency::EUR]
     *
     * @template TCase of UnitEnum
     * @param list<TCase> $cases
     * @return array<string, TCase>
     */
    public static function mapByName(array $cases): array {
        $elements = [];
        foreach ($cases as $case) {
            $elements[$case->name] = $case;
        }

        return $elements;
    }

    /**
     * Returns the first case matching the exact name, or null on a miss.
     *
     * Example:
     * NativeCaseLookup::byName(Currency::cases(), 'JPY'); // Currency::JPY
     * NativeCaseLookup::byName(Currency::cases(), 'GBP'); // null
     *
     * @template TCase of UnitEnum
     * @param list<TCase> $cases
     * @return TCase|null
     * @throws TypeError If the supplied name is not a string.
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
     * Returns the first case matching the exact logical value, or null on a miss.
     *
     * Example:
     * NativeCaseLookup::byValue(Currency::cases(), 392); // Currency::JPY
     * NativeCaseLookup::byValue(Currency::cases(), '392'); // null
     *
     * @template TCase of UnitEnum
     * @param list<TCase> $cases
     * @return TCase|null
     * @throws TypeError If the supplied value is neither int nor string.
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

    /**
     * Checks for an exact string name without coercion; other input types return false.
     *
     * Example:
     * NativeCaseLookup::hasName(Currency::cases(), 'JPY'); // true
     * NativeCaseLookup::hasName(Currency::cases(), 392); // false
     *
     * @param list<UnitEnum> $cases
     */
    public static function hasName(array $cases, mixed $name): bool {
        return is_string($name) && self::byName($cases, $name) !== null;
    }

    /**
     * Checks for an exact logical value without coercion; other input types return false.
     *
     * Example:
     * NativeCaseLookup::hasValue(Currency::cases(), 392); // true
     * NativeCaseLookup::hasValue(Currency::cases(), '392'); // false
     *
     * @param list<UnitEnum> $cases
     */
    public static function hasValue(array $cases, mixed $value): bool {
        return (is_int($value) || is_string($value))
            && self::byValue($cases, $value) !== null;
    }
}
