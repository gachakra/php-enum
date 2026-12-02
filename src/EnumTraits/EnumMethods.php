<?php

declare(strict_types=1);

namespace Notonza\PhpEnumEx\EnumTraits;

use Notonza\PhpEnumEx\Internal\CaseFormatter;
use Notonza\PhpEnumEx\Internal\NativeCaseValue;
use UnitEnum;

/** @phpstan-require-implements UnitEnum */
trait EnumMethods {

    public function value(): int|string {
        return NativeCaseValue::of($this);
    }

    public function is(UnitEnum $other): bool {
        return $this === $other;
    }

    public function isNot(UnitEnum $other): bool {
        return !$this->is($other);
    }

    public function canonicalName(): string {
        return CaseFormatter::canonicalName($this);
    }

    public function debugOutput(string $delimiter = ' => '): string {
        return CaseFormatter::debugOutput($this, $delimiter);
    }
}
