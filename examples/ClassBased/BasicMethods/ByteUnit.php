<?php

declare(strict_types=1);

namespace Examples\ClassBased\BasicMethods;

require_once __DIR__ . '/../../../vendor/autoload.php';

use Notonza\PhpEnumEx\ClassBased\Enum;

/**
 * @method static self BYTE()
 * @method static self KIBIBYTE()
 * @method static self MEBIBYTE()
 * @method static self GIBIBYTE()
 */
final class ByteUnit extends Enum {

    private const int BYTE     = 1;
    private const int KIBIBYTE = 1 << 10;
    private const int MEBIBYTE = 1 << 20;
    private const int GIBIBYTE = 1 << 30;

    public function bytes(): int {
        return (int)$this->value();
    }

    public function formattedBytes(): string {
        return number_format($this->bytes());
    }
}

assert(ByteUnit::MEBIBYTE()->bytes() === 1048576);
assert(ByteUnit::MEBIBYTE()->formattedBytes() === '1,048,576');

assert(ByteUnit::BYTE()->formattedBytes() === '1');
assert(ByteUnit::KIBIBYTE()->bytes() === 1024);
assert(ByteUnit::GIBIBYTE()->formattedBytes() === '1,073,741,824');
