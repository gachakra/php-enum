<?php

declare(strict_types=1);

namespace Examples\NativeExtension\Strategies;

require_once __DIR__ . '/../../../vendor/autoload.php';

use Notonza\PhpEnumEx\EnumCase;
use Notonza\PhpEnumEx\EnumCollection;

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

final class AirmailRate {

    /** @return class-string<AirmailRateStrategy> */
    public static function resolve(string $destination): string {
        return match ($destination) {
            'asia'   => AsiaAirmailRate::class,
            'europe' => EuropeAirmailRate::class,
            'africa' => AfricaAirmailRate::class,
            default  => throw new \InvalidArgumentException($destination),
        };
    }
}

final class AirmailRateFactory {

    /** @return \Closure(AirmailWeight): AirmailRateStrategy */
    public static function resolve(string $destination): \Closure {
        $rateType = AirmailRate::resolve($destination);

        return $rateType::from(...);
    }
}

enum AirmailRegion {

    case Asia;
    case Europe;
    case Africa;

    public static function resolve(string $destination): self {
        return match ($destination) {
            'asia'   => self::Asia,
            'europe' => self::Europe,
            'africa' => self::Africa,
            default  => throw new \InvalidArgumentException($destination),
        };
    }

    public function rate(AirmailWeight $weight): AirmailRateStrategy {
        return match ($this) {
            self::Asia   => AsiaAirmailRate::from($weight),
            self::Europe => EuropeAirmailRate::from($weight),
            self::Africa => AfricaAirmailRate::from($weight),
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

// Resolve the strategy from application configuration or runtime context.
foreach (['asia' => 90, 'europe' => 110, 'africa' => 130] as $destination => $expected) {
    $rateFactory = AirmailRateFactory::resolve($destination); // returns Closure

    $rates = EnumCollection::of(AirmailWeight::class)
        ->wrapCasesAs($rateFactory);

    assert(calculatePostage($rates->fromValue(25)) === $expected);

    $rateType = AirmailRate::resolve($destination); // returns class-string

    $rates = EnumCollection::of(AirmailWeight::class)
        ->wrapCasesAs($rateType::from(...));

    assert(calculatePostage($rates->fromValue(25)) === $expected);

    $region = AirmailRegion::resolve($destination); // returns enum

    $rates = EnumCollection::of(AirmailWeight::class)
        ->wrapCasesAs($region->rate(...));

    assert(calculatePostage($rates->fromValue(25)) === $expected);
    assert($rates->fromValue(25)->unwrap() === AirmailWeight::UpTo25Grams);
}

try {
    AirmailRateFactory::resolve('unknown');
    throw new \LogicException('Expected an invalid destination to be rejected');
} catch (\InvalidArgumentException $exception) {
    assert($exception->getMessage() === 'unknown');
}

try {
    AirmailRegion::resolve('unknown');
    throw new \LogicException('Expected an invalid destination to be rejected');
} catch (\InvalidArgumentException $exception) {
    assert($exception->getMessage() === 'unknown');
}
