<?php

declare(strict_types=1);

namespace Examples\NativeExtension\Strategies;

require_once __DIR__ . '/AirmailPostage.php';

use Notonza\PhpEnumEx\Extension\Collection\EnumCollection;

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

// Resolve the strategy from application configuration or runtime context.
foreach (['asia' => [90, 160], 'europe' => [110, 190], 'africa' => [130, 230]] as $destination => $expected) {
    $region = AirmailRegion::resolve($destination); // returns enum

    $rates = EnumCollection::of(AirmailWeight::class)
        ->wrapCasesAs($region->rate(...));

    assert(calculatePostage($rates->fromValue(25)) === $expected[0]);
    assert(calculatePostage($rates->fromValue(50)) === $expected[1]);
    assert($rates->fromValue(25)->unwrap() === AirmailWeight::UpTo25Grams);
}

try {
    AirmailRegion::resolve('unknown');
    throw new \LogicException('Expected an invalid destination to be rejected');
} catch (\InvalidArgumentException $exception) {
    assert($exception->getMessage() === 'unknown');
}
