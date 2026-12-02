<?php

declare(strict_types=1);

namespace Notonza\PhpEnumEx\Internal;

use BackedEnum;
use UnitEnum;

/** @internal */
final class CaseFormatter {

    private function __construct() {}

    /**
     * Formats the fully qualified native enum class and case name.
     */
    public static function canonicalName(UnitEnum $case): string {
        return $case::class . '::' . $case->name;
    }

    /**
     * Formats a pure case as its canonical name, or a backed case as its canonical name plus exported value.
     */
    public static function debugOutput(UnitEnum $case, string $delimiter = ' => '): string {
        $name = self::canonicalName($case);

        return $case instanceof BackedEnum
            ? $name . $delimiter . var_export($case->value, true)
            : $name;
    }
}
