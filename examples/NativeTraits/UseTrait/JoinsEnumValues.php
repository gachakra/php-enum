<?php

declare(strict_types=1);

namespace Examples\NativeTraits\UseTrait;

use Notonza\PhpEnumEx\NativeTraits\BackedEnumCollections;

require_once __DIR__ . '/../../../vendor/autoload.php';

/**
 * Application-specific formatting for enum value lists.
 */
trait JoinsEnumValues {

    /** @return list<int|string> */
    abstract public static function values(): array;

    public static function joinValues(string $separator = ',', bool $skipEmpty = false): string {
        $values = static::values();

        if ($skipEmpty) {
            $values = array_filter($values, static fn (int|string $value): bool => $value !== '');
        }

        return implode($separator, $values);
    }
}

// Status codes used by an external shipment API.
enum ShipmentStatus: string {
    use BackedEnumCollections;
    use JoinsEnumValues;

    case Unspecified = '';
    case Pending     = '0';
    case Shipped     = '1';
    case Delivered   = '2';
}

// Produce delimited value lists for API filters and export configuration.
assert(ShipmentStatus::joinValues() === ',0,1,2');
assert(ShipmentStatus::joinValues(';') === ';0;1;2');
assert(ShipmentStatus::joinValues(skipEmpty: true) === '0,1,2');
assert(ShipmentStatus::joinValues(';', skipEmpty: true) === '0;1;2');

// An empty value is omitted, but the valid code '0' is preserved.
assert(ShipmentStatus::values() === ['', '0', '1', '2']);
