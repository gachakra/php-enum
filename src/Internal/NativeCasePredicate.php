<?php

declare(strict_types=1);

namespace Notonza\PhpEnumEx\Internal;

use BackedEnum;
use Closure;
use UnitEnum;

/** @internal */
final class NativeCasePredicate {

    private function __construct() {
    }

    /**
     * Matches native case identity or strictly equal backing values; other entries do not match.
     *
     * @template TCase of UnitEnum
     * @param (Closure(TCase): bool)|array<array-key, mixed> $condition
     * @return Closure(TCase): bool
     */
    public static function fromCondition(Closure|array $condition): Closure {
        if ($condition instanceof Closure) {
            return $condition;
        }

        return static function (UnitEnum $case) use ($condition): bool {
            foreach ($condition as $candidate) {
                if ($case === $candidate
                    || ($case instanceof BackedEnum && $case->value === $candidate)) {
                    return true;
                }
            }

            return false;
        };
    }
}
