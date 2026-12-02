<?php

declare(strict_types=1);

namespace Notonza\PhpEnumEx\Internal;

use Notonza\PhpEnumEx\EnumCase;
use Closure;
use UnitEnum;

/**
 * Examples below assume App\Currency is an int-backed enum with JPY = 392, USD = 840 and EUR = 978,
 * and App\Direction is a pure enum with North and South, in that declaration order.
 *
 * @internal
 */
final class NativeCasePredicate {

    private function __construct() {}

    /**
     * Returns a closure predicate for native cases, retaining a supplied closure unchanged.
     * Array selectors match native case identity, wrapped case identity or strictly equal logical values.
     *
     * Example:
     * $matches = NativeCasePredicate::fromCondition([392]); // Closure
     * $matches(Currency::JPY); // true
     * $matches(Currency::USD); // false
     *
     * @template TCase of UnitEnum
     * @param (Closure(TCase): bool)|array<array-key, mixed> $condition
     * @return Closure(TCase): bool
     */
    public static function fromCondition(Closure|array $condition): Closure {
        if ($condition instanceof Closure) {
            return $condition;
        }

        return static fn (UnitEnum $case): bool => self::matches($case, $condition);
    }

    /**
     * Tests whether any array entry matches the native case identity or exact logical value.
     *
     * Example:
     * NativeCasePredicate::matches(Currency::JPY, [392]); // true
     * NativeCasePredicate::matches(Currency::JPY, ['392']); // false
     *
     * @param array<array-key, mixed> $condition
     */
    public static function matches(UnitEnum $case, array $condition): bool {
        foreach ($condition as $candidate) {
            if ($candidate instanceof EnumCase) {
                $candidate = $candidate->unwrap();
            }

            if ($case === $candidate || NativeCaseValue::of($case) === $candidate) {
                return true;
            }
        }

        return false;
    }
}
