<?php

declare(strict_types=1);

namespace Examples\NativeExtension\Strategies;

require_once __DIR__ . '/../../../vendor/autoload.php';

use Notonza\PhpEnumEx\Extension\Case\EnumCase;
use Notonza\PhpEnumEx\Extension\Collection\EnumCollection;

enum AirmailWeight: int {
    case UpTo25Grams = 25;
    case UpTo50Grams = 50;
}

/** @extends EnumCase<AirmailWeight> */
abstract readonly class AirmailRateStrategy extends EnumCase {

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

$weights = EnumCollection::of(AirmailWeight::class);
$asia = $weights->wrapCasesAs(AsiaAirmailRate::from(...));
$europe = $weights->wrapCasesAs(EuropeAirmailRate::from(...));
$affordable = static fn (AirmailRateStrategy $rate): bool => $rate->postage() <= 100;

assert($asia->fromValue(25)->postage() === 90);
assert($europe->fromValue(25)->postage() === 110);
assert(calculatePostage($asia->fromValue(25)) === 90);
assert(calculatePostage($europe->fromValue(25)) === 110);
assert(array_keys($asia->filter($affordable)) === ['UpTo25Grams']);
assert($europe->filter($affordable) === []);
