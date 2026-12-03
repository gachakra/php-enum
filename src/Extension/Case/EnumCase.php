<?php

declare(strict_types=1);

namespace Notonza\PhpEnumEx\Extension\Case;

use Notonza\PhpEnumEx\Internal\CaseFormatter;
use Notonza\PhpEnumEx\Internal\NativeCaseValue;
use LogicException;
use Stringable;
use UnitEnum;

/**
 * Adds behavior to a native enum case through composition.
 *
 * Examples below assume App\Currency is an int-backed enum with JPY = 392, USD = 840 and EUR = 978,
 * and App\Direction is a pure enum with North and South, in that declaration order.
 *
 * @template-covariant TCase of UnitEnum
 */
readonly class EnumCase implements Stringable {

    /**
     * Stores the original native case; subclasses must call this constructor before accessing case data.
     *
     * Example:
     * // Inside a custom case wrapper's constructor:
     * parent::__construct(Currency::JPY);
     *
     * @param TCase $case
     */
    protected function __construct(private UnitEnum $case) {}

    /**
     * Creates a new standard EnumCase wrapper around the supplied native case, not an instance of a calling subclass.
     * The native case is retained unchanged; repeated calls do not cache wrappers.
     *
     * Example:
     * EnumCase::of(Currency::JPY); // EnumCase wrapping Currency::JPY
     *
     * @template T of UnitEnum
     * @param T $case
     * @return self<T>
     */
    final public static function of(UnitEnum $case): self {
        return new self($case);
    }

    /**
     * Returns the exact original native enum case.
     *
     * Example:
     * EnumCase::of(Currency::JPY)->unwrap(); // Currency::JPY
     *
     * @return TCase
     * @throws LogicException If a subclass did not call the parent constructor.
     */
    final public function unwrap(): UnitEnum { // @phpstan-ignore throws.unusedType (Subclasses may omit the parent constructor.)
        // @phpstan-ignore isset.initializedProperty (Subclasses may omit the parent constructor.)
        if (!isset($this->case)) {
            throw new LogicException(static::class . ' must call parent::__construct() with a native enum case');
        }

        return $this->case;
    }

    /**
     * Returns the native case name, with its original spelling and case.
     *
     * Example:
     * EnumCase::of(Currency::JPY)->name(); // 'JPY'
     */
    final public function name(): string {
        return $this->unwrap()->name;
    }

    /**
     * Returns the stable logical value: the case name for pure enums or its int/string backing value for backed enums.
     *
     * Example:
     * EnumCase::of(Currency::JPY)->value(); // 392
     * EnumCase::of(Direction::North)->value(); // 'North'
     */
    final public function value(): int|string {
        return NativeCaseValue::of($this->unwrap());
    }

    /**
     * Returns the original native enum's fully qualified class name followed by :: and the case name.
     *
     * Example:
     * EnumCase::of(Currency::JPY)->qualifiedName(); // 'App\Currency::JPY'
     */
    final public function qualifiedName(): string {
        return CaseFormatter::qualifiedName($this->unwrap());
    }

    /**
     * Returns the qualified name and, for backed enums, the exported backing value.
     *
     * Example:
     * EnumCase::of(Currency::JPY)->qualifiedInfo(); // 'App\Currency::JPY => 392'
     * EnumCase::of(Direction::North)->qualifiedInfo(); // 'App\Direction::North'
     *
     * @param string $delimiter Separator between the qualified name and backing value.
     */
    final public function qualifiedInfo(string $delimiter = ' => '): string {
        return CaseFormatter::qualifiedInfo($this->unwrap(), $delimiter);
    }

    /**
     * Checks whether the supplied native case or wrapper represents the exact same native case.
     * Wrapper class and additional state are ignored.
     *
     * Example:
     * EnumCase::of(Currency::JPY)->is(Currency::JPY); // true
     * EnumCase::of(Currency::JPY)->is(EnumCase::of(Currency::USD)); // false
     *
     * @param UnitEnum|self<*> $other
     */
    final public function is(UnitEnum|self $other): bool {
        return $this->unwrap() === ($other instanceof self ? $other->unwrap() : $other);
    }

    /**
     * Returns true when the supplied native case or wrapper represents a different native case.
     *
     * Example:
     * EnumCase::of(Currency::JPY)->isNot(Currency::USD); // true
     * EnumCase::of(Currency::JPY)->isNot(Currency::JPY); // false
     *
     * @param UnitEnum|self<*> $other
     */
    final public function isNot(UnitEnum|self $other): bool {
        return !$this->is($other);
    }

    /**
     * Converts the logical value to a string by default.
     * Subclasses may override this for presentation without changing value() or case identity.
     *
     * Example:
     * (string) EnumCase::of(Currency::JPY); // '392'
     * (string) EnumCase::of(Direction::North); // 'North'
     */
    public function __toString(): string {
        return (string) $this->value();
    }
}
