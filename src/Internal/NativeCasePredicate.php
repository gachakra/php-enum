<?php

declare(strict_types=1);

namespace Notonza\PhpEnumEx\Internal;

use Notonza\PhpEnumEx\EnumCase;
use Closure;
use UnitEnum;

/** @internal */
final class NativeCasePredicate {

    private function __construct() {}

    /**
     * Returns a closure predicate for native cases, retaining a supplied closure unchanged.
     * Array selectors match native case identity, wrapped case identity or strictly equal logical values.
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
