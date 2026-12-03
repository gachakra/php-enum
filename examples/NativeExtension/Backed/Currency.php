<?php

declare(strict_types=1);

namespace Examples\NativeExtension\Backed;

require_once __DIR__ . '/../../../vendor/autoload.php';

use Notonza\PhpEnumEx\Extension\Case\EnumCase;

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

    public function format(int|float $amount, bool $grouping = true): string {
        $decimals = match ($this->unwrap()) {
            Currency::JPY                => 0,
            Currency::USD, Currency::EUR => 2,
        };

        return $this->symbol() . number_format($amount, $decimals, '.', $grouping ? ',' : '');
    }
}

$currency = CurrencyFormatter::from(Currency::JPY);
assert($currency->value() === 'JPY');
assert((string) $currency === 'JPY');
assert($currency->symbol() === '¥');
assert($currency->format(1234) === '¥1,234');
assert($currency->format(1234, grouping: false) === '¥1234');
assert($currency->format(1234.5) === '¥1,235');
assert(CurrencyFormatter::from(Currency::USD)->format(1234.5) === '$1,234.50');
assert(CurrencyFormatter::from(Currency::USD)->format(1234.5, grouping: false) === '$1234.50');
assert(CurrencyFormatter::from(Currency::EUR)->format(1234.5, grouping: false) === '€1234.50');
assert(CurrencyFormatter::from(Currency::EUR)->format(1234.5) === '€1,234.50');
assert(CurrencyFormatter::from(Currency::USD)->format(0) === '$0.00');
assert($currency->qualifiedInfo() === Currency::class . "::JPY => 'JPY'");
