<?php

declare(strict_types=1);

namespace Notonza\PhpEnumEx\Internal;

use BackedEnum;
use UnitEnum;

/** @internal */
final class NativeCaseValue {

    private function __construct() {
    }

    public static function of(UnitEnum $case): int|string {
        return $case instanceof BackedEnum ? $case->value : $case->name;
    }
}
