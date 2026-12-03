<?php

declare(strict_types=1);

namespace Examples\NativeExtension\Strategies;

require_once __DIR__ . '/AirmailPostage.php';

use Notonza\PhpEnumEx\Extension\Collection\EnumCollection;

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

// Resolve the strategy from application configuration or runtime context.
foreach (['asia' => [90, 160], 'europe' => [110, 190], 'africa' => [130, 230]] as $destination => $expected) {
    $rateType = AirmailRate::resolve($destination); // returns class-string

    // Workaround for PHPStan's dynamic first-class callable type inference.
    /** @phpstan-var \Closure(AirmailWeight): AirmailRateStrategy $rateFactory */
    $rateFactory = $rateType::from(...);

    $rates = EnumCollection::of(AirmailWeight::class)
        ->wrapCasesAs($rateFactory);

    assert(calculatePostage($rates->fromValue(25)) === $expected[0]);
    assert(calculatePostage($rates->fromValue(50)) === $expected[1]);
    assert($rates->fromValue(25)->unwrap() === AirmailWeight::UpTo25Grams);
}

try {
    AirmailRate::resolve('unknown');
    throw new \LogicException('Expected an invalid destination to be rejected');
} catch (\InvalidArgumentException $exception) {
    assert($exception->getMessage() === 'unknown');
}
