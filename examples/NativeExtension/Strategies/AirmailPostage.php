<?php

declare(strict_types=1);

namespace Examples\NativeExtension\Strategies;

require_once __DIR__ . '/../../../vendor/autoload.php';

use Notonza\PhpEnumEx\NativeExtension\BackedEnumCase;

enum AirmailWeight: int {
    case UpTo25Grams = 25;
    case UpTo50Grams = 50;
}

/** @extends BackedEnumCase<AirmailWeight> */
abstract readonly class AirmailRateStrategy extends BackedEnumCase {

    final protected function __construct(AirmailWeight $weight) {
        parent::__construct($weight);
    }

    final public static function from(AirmailWeight $weight): static {
        return new static($weight);
    }

    abstract public function postage(): int;
}

final readonly class AsiaAirmailRate extends AirmailRateStrategy {

    public function postage(): int {
        return match ($this->unwrap()) {
            AirmailWeight::UpTo25Grams => 90,
            AirmailWeight::UpTo50Grams => 160,
        };
    }
}

final readonly class EuropeAirmailRate extends AirmailRateStrategy {

    public function postage(): int {
        return match ($this->unwrap()) {
            AirmailWeight::UpTo25Grams => 110,
            AirmailWeight::UpTo50Grams => 190,
        };
    }
}

final readonly class AfricaAirmailRate extends AirmailRateStrategy {

    public function postage(): int {
        return match ($this->unwrap()) {
            AirmailWeight::UpTo25Grams => 130,
            AirmailWeight::UpTo50Grams => 230,
        };
    }
}

function calculatePostage(AirmailRateStrategy $rate): int {
    return $rate->postage();
}

// Illustrative fixed rates, not a current postal rate table.
$weight = AirmailWeight::UpTo25Grams;

assert(calculatePostage(AsiaAirmailRate::from($weight)) === 90);
assert(calculatePostage(EuropeAirmailRate::from($weight)) === 110);
assert(calculatePostage(AfricaAirmailRate::from($weight)) === 130);
assert(AsiaAirmailRate::from(AirmailWeight::UpTo50Grams)->postage() === 160);
