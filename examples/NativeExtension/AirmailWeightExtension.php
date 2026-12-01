<?php

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

use Gachakra\PhpEnum\EnumExtension;

enum NativeAirmailWeight: int {
    case UpTo25Grams = 25;
    case UpTo50Grams = 50;
}

/** @extends EnumExtension<NativeAirmailWeight> */
final readonly class AirmailWeightExtension extends EnumExtension {

    public static function from(NativeAirmailWeight $weight): self {
        return new self($weight);
    }

    public function rateForAsia(): int {
        return match ($this->unwrap()) {
            NativeAirmailWeight::UpTo25Grams => 90,
            NativeAirmailWeight::UpTo50Grams => 160,
        };
    }
}

$weight = AirmailWeightExtension::from(NativeAirmailWeight::UpTo25Grams);

assert($weight->rateForAsia() === 90);
assert($weight->name() === 'UpTo25Grams');
assert($weight->unwrap() === NativeAirmailWeight::UpTo25Grams);

assert(AirmailWeightExtension::from(NativeAirmailWeight::UpTo50Grams)->rateForAsia() === 160);
