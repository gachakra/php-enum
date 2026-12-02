<?php

declare(strict_types=1);

namespace Examples\NativeExtension\Backed;

require_once __DIR__ . '/../../../vendor/autoload.php';

use Notonza\PhpEnumEx\NativeExtension\BackedEnumExtension;

enum ByteUnit: int {

    case BYTE     = 1;
    case KIBIBYTE = 1 << 10;
    case MEBIBYTE = 1 << 20;
    case GIBIBYTE = 1 << 30;
}

/** @extends BackedEnumExtension<ByteUnit> */
final readonly class ByteUnitFormatter extends BackedEnumExtension {

    public static function from(ByteUnit $unit): self {
        return new self($unit);
    }

    public function bytes(): int {
        return (int)$this->value();
    }

    public function formattedBytes(): string {
        return number_format($this->bytes());
    }
}

$unit = ByteUnitFormatter::from(ByteUnit::MEBIBYTE);
assert($unit->bytes() === 1048576);
assert($unit->formattedBytes() === '1,048,576');
assert($unit->unwrap() === ByteUnit::MEBIBYTE);

assert(ByteUnitFormatter::from(ByteUnit::BYTE)->formattedBytes() === '1');
assert(ByteUnitFormatter::from(ByteUnit::KIBIBYTE)->bytes() === 1024);
assert(ByteUnitFormatter::from(ByteUnit::GIBIBYTE)->formattedBytes() === '1,073,741,824');
