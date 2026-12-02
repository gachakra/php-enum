<?php

declare(strict_types=1);

namespace Notonza\PhpEnumEx\EnumTraits;

use Notonza\PhpEnumEx\Internal\CaseFormatter;
use Notonza\PhpEnumEx\Internal\NativeCaseValue;
use UnitEnum;

/** @phpstan-require-implements UnitEnum */
trait EnumMethods {

    /**
     * Returns the logical value: the case name for a pure enum or the int/string backing value for a backed enum.
     */
    public function value(): int|string {
        return NativeCaseValue::of($this);
    }

    /**
     * Checks whether the other native enum case is the exact same case instance.
     */
    public function is(UnitEnum $other): bool {
        return $this === $other;
    }

    /**
     * Checks whether the other native enum case is a different case instance.
     */
    public function isNot(UnitEnum $other): bool {
        return !$this->is($other);
    }

    /**
     * Returns the enum's fully qualified class name followed by :: and the case name.
     */
    public function canonicalName(): string {
        return CaseFormatter::canonicalName($this);
    }

    /**
     * Pure cases use their canonical names; backed cases append their exported backing values using the supplied delimiter.
     * Returns a debug string for this case.
     *
     * @param string $delimiter Separator between a backed case name and its value.
     */
    public function debugOutput(string $delimiter = ' => '): string {
        return CaseFormatter::debugOutput($this, $delimiter);
    }
}
