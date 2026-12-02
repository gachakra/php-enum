<?php

declare(strict_types=1);

namespace Notonza\PhpEnumEx\Internal;

use BackedEnum;
use LogicException;
use UnitEnum;

/** @internal */
final class NativeCaseValue {

    private function __construct() {}

    public static function of(UnitEnum $case): int|string {
        return $case instanceof BackedEnum ? $case->value : $case->name;
    }
    /**
     * PHP converts integer-like string keys to integers.
     * @template TCase of UnitEnum
     * @param list<TCase> $cases
     * @return array<int|string, TCase>
     */
    public static function map(array $cases): array {
        $elements = [];
        foreach ($cases as $case) {
            $value = self::of($case);
            if (array_key_exists($value, $elements)) {
                throw new LogicException('Duplicate enum value key: ' . var_export($value, true));
            }

            $elements[$value] = $case;
        }

        return $elements;
    }
}
