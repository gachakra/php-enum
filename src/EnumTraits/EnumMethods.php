<?php

declare(strict_types=1);

namespace Notonza\PhpEnumEx\EnumTraits;

use Notonza\PhpEnumEx\Internal\CaseFormatter;
use Notonza\PhpEnumEx\Internal\NativeCaseValue;
use UnitEnum;

/**
 * Examples below assume App\Currency is an int-backed enum with JPY = 392, USD = 840 and EUR = 978,
 * and App\Direction is a pure enum with North and South, in that declaration order.
 * Both enums use EnumMethods and EnumCollections.
 *
 * @phpstan-require-implements UnitEnum
 */
trait EnumMethods {

    /**
     * Returns the logical value: the case name for a pure enum or the int/string backing value for a backed enum.
     *
     * Example:
     * Currency::JPY->value(); // 392
     * Direction::North->value(); // 'North'
     */
    public function value(): int|string {
        return NativeCaseValue::of($this);
    }

    /**
     * Returns the enum's fully qualified class name followed by :: and the case name.
     *
     * Example:
     * Currency::JPY->qualifiedName(); // 'App\Currency::JPY'
     */
    public function qualifiedName(): string {
        return CaseFormatter::qualifiedName($this);
    }

    /**
     * Pure cases use their qualified names; backed cases append their exported backing values using the supplied delimiter.
     * Returns a qualified information string for this case.
     *
     * Example:
     * Currency::JPY->qualifiedInfo(); // 'App\Currency::JPY => 392'
     * Direction::North->qualifiedInfo(); // 'App\Direction::North'
     *
     * @param string $delimiter Separator between a backed case name and its value.
     */
    public function qualifiedInfo(string $delimiter = ' => '): string {
        return CaseFormatter::qualifiedInfo($this, $delimiter);
    }

    /**
     * Checks whether the other native enum case is the exact same case instance.
     *
     * Example:
     * Currency::JPY->is(Currency::JPY); // true
     * Currency::JPY->is(Currency::USD); // false
     */
    public function is(UnitEnum $other): bool {
        return $this === $other;
    }

    /**
     * Checks whether the other native enum case is a different case instance.
     *
     * Example:
     * Currency::JPY->isNot(Currency::USD); // true
     * Currency::JPY->isNot(Currency::JPY); // false
     */
    public function isNot(UnitEnum $other): bool {
        return $this !== $other;
    }
}
