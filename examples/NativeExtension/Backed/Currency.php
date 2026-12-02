<?php

declare(strict_types=1);

namespace Examples\NativeExtension\Backed;

require_once __DIR__ . '/../../../vendor/autoload.php';

use Notonza\PhpEnumEx\EnumCase;

enum Currency: string {
    case JPY = 'JPY';
    case USD = 'USD';
    case EUR = 'EUR';
}

/** @extends EnumCase<Currency> */
final readonly class CurrencyFormatter extends EnumCase {

    public static function from(Currency $currency): self {
        return new self($currency);
    }

    public function symbol(): string {
        return match ($this->unwrap()) {
            Currency::JPY => '¥',
            Currency::USD => '$',
            Currency::EUR => '€',
        };
    }
}

$currency = CurrencyFormatter::from(Currency::JPY);
assert($currency->value() === 'JPY');
assert((string) $currency === 'JPY');
assert($currency->symbol() === '¥');
assert($currency->debugOutput() === Currency::class . "::JPY => 'JPY'");
