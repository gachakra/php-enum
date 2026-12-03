<?php

declare(strict_types=1);

namespace Examples\NativeExtension\Backed;

require_once __DIR__ . '/../../../vendor/autoload.php';

use Notonza\PhpEnumEx\Extension\Case\EnumCase;
use Notonza\PhpEnumEx\Extension\Collection\EnumCollection;

enum ByteUnit: int {
    case BYTE     = 1;
    case KIBIBYTE = 1 << 10;
    case MEBIBYTE = 1 << 20;
    case GIBIBYTE = 1 << 30;
}

/** @extends EnumCase<ByteUnit> */
final readonly class ByteUnitDecimal extends EnumCase {

    public static function from(ByteUnit $unit): self {
        return new self($unit);
    }

    public function bytes(): int {
        return $this->unwrap()->value;
    }

    public function format(): string {
        return number_format($this->bytes());
    }

    public function digits(): int {
        return strlen((string) $this->bytes());
    }

    public function toKilobytes(): float {
        return $this->bytes() / 1000;
    }
}

/** @extends EnumCase<ByteUnit> */
final readonly class ByteUnitHex extends EnumCase {

    public static function from(ByteUnit $unit): self {
        return new self($unit);
    }

    public function format(): string {
        return '0x' . strtoupper(dechex($this->unwrap()->value));
    }
}

$units = EnumCollection::of(ByteUnit::class);
$decimal = $units->wrapCasesAs(ByteUnitDecimal::from(...));
$hex     = $units->wrapCasesAs(ByteUnitHex::from(...));

assert($decimal->fromName('MEBIBYTE')->format() === '1,048,576');
$unit = $decimal->fromName('MEBIBYTE');
assert($unit->bytes() === 1048576);
assert($unit->digits() === 7);
assert($unit->toKilobytes() === 1048.576);
assert($decimal->fromName('BYTE')->digits() === 1);
assert($decimal->fromName('KIBIBYTE')->toKilobytes() === 1.024);
assert($hex->fromName('MEBIBYTE')->format() === '0x100000');
assert($units->fromName('MEBIBYTE')->value() === 1048576);
assert($decimal->fromName('MEBIBYTE')->is($hex->fromName('MEBIBYTE')));
assert($decimal->fromName('BYTE')->format() === '1');
assert($hex->fromName('KIBIBYTE')->format() === '0x400');
assert($decimal->fromName('GIBIBYTE')->format() === '1,073,741,824');
assert($hex->fromName('GIBIBYTE')->format() === '0x40000000');
assert($decimal->fromValue(1048576)->unwrap() === ByteUnit::MEBIBYTE);
