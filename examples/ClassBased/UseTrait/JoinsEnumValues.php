<?php

declare(strict_types=1);

namespace Examples\ClassBased\UseTrait;

use Notonza\PhpEnum\ClassBased\Enum;

require_once __DIR__ . '/../../../vendor/autoload.php';

/**
 * Application-specific formatting for class-based enum value lists.
 */
trait JoinsEnumValues {

    /** @return list<bool|float|int|string|null> */
    abstract public static function values(): array;

    public static function joinValues(string $separator = ',', bool $skipEmpty = false): string {
        $values = static::values();

        if ($skipEmpty) {
            $values = array_filter(
                $values,
                static fn (bool|float|int|string|null $value): bool => $value !== '',
            );
        }

        return implode($separator, array_map(
            static fn (bool|float|int|string|null $value): string => (string) $value,
            $values,
        ));
    }
}

// Status codes used by an external shipment API.
final class ShipmentStatus extends Enum {
    use JoinsEnumValues;

    // @phpstan-ignore classConstant.unused (Enum::constants() reads cases through reflection.)
    private const string UNSPECIFIED = '';
    // @phpstan-ignore classConstant.unused (Enum::constants() reads cases through reflection.)
    private const string PENDING = '0';
    // @phpstan-ignore classConstant.unused (Enum::constants() reads cases through reflection.)
    private const string SHIPPED = '1';
    // @phpstan-ignore classConstant.unused (Enum::constants() reads cases through reflection.)
    private const string DELIVERED = '2';
}

// Produce delimited value lists for API filters and export configuration.
assert(ShipmentStatus::joinValues() === ',0,1,2');
assert(ShipmentStatus::joinValues(';') === ';0;1;2');
assert(ShipmentStatus::joinValues(skipEmpty: true) === '0,1,2');
assert(ShipmentStatus::joinValues(';', skipEmpty: true) === '0;1;2');
assert(ShipmentStatus::values() === ['', '0', '1', '2']);

// Empty-string filtering must not discard other falsy values.
final class NumericCode extends Enum {
    use JoinsEnumValues;

    // @phpstan-ignore classConstant.unused (Enum::constants() reads cases through reflection.)
    private const int ZERO = 0;
    // @phpstan-ignore classConstant.unused (Enum::constants() reads cases through reflection.)
    private const int ONE = 1;
}

assert(NumericCode::joinValues(skipEmpty: true) === '0,1');
