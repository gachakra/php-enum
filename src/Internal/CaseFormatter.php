<?php

declare(strict_types=1);

namespace Notonza\PhpEnumEx\Internal;

use BackedEnum;
use UnitEnum;

/**
 * Examples below assume App\Currency is an int-backed enum with JPY = 392, USD = 840 and EUR = 978,
 * and App\Direction is a pure enum with North and South, in that declaration order.
 *
 * @internal
 */
final class CaseFormatter {

    private function __construct() {}

    /**
     * Formats the fully qualified native enum class and case name.
     *
     * Example:
     * CaseFormatter::qualifiedName(Currency::JPY); // 'App\Currency::JPY'
     */
    public static function qualifiedName(UnitEnum $case): string {
        return $case::class . '::' . $case->name;
    }

    /**
     * Formats a pure case as its qualified name, or a backed case as its qualified name plus exported value.
     *
     * Example:
     * CaseFormatter::qualifiedInfo(Currency::JPY); // 'App\Currency::JPY => 392'
     * CaseFormatter::qualifiedInfo(Direction::North); // 'App\Direction::North'
     */
    public static function qualifiedInfo(UnitEnum $case, string $delimiter = ' => '): string {
        $name = self::qualifiedName($case);

        return $case instanceof BackedEnum
            ? $name . $delimiter . var_export($case->value, true)
            : $name;
    }
}
