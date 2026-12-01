<?php

declare(strict_types=1);

namespace Examples\ClassBased\Inheritance\OptionalFormValues;

use Notonza\PhpEnum\ClassBased\Enum;
use Notonza\PhpEnum\ClassBased\Exceptions\EnumDomainException;
use TypeError;

require_once __DIR__ . '/../../../vendor/autoload.php';

/**
 * Application-specific base for string-valued enums with an unselected option.
 */
abstract class StringEnumWithEmptyValue extends Enum {

    final protected const string EMPTY = '';

    // Validate before normalization, even when called from a weakly typed PHP file.
    public static function fromNullableString(mixed $value): static {
        if ($value !== null && !is_string($value)) {
            throw new TypeError('Expected string or null, got ' . get_debug_type($value));
        }

        return static::fromValue($value ?? '');
    }

    public function isEmpty(): bool {
        return $this->value() === '';
    }

    public function isNotEmpty(): bool {
        return !$this->isEmpty();
    }
}

// Optional selections from a checkout form.
final class ContactChannel extends StringEnumWithEmptyValue {
    // @phpstan-ignore classConstant.unused (Enum::constants() reads cases through reflection.)
    private const string EMAIL = 'email';
    // @phpstan-ignore classConstant.unused (Enum::constants() reads cases through reflection.)
    private const string PHONE = 'phone';
}

final class DeliveryWindow extends StringEnumWithEmptyValue {
    // @phpstan-ignore classConstant.unused (Enum::constants() reads cases through reflection.)
    private const string MORNING = '0';
    // @phpstan-ignore classConstant.unused (Enum::constants() reads cases through reflection.)
    private const string AFTERNOON = '1';
}

// Missing and explicitly empty inputs select the same inherited case.
assert(ContactChannel::fromNullableString(null)->is(ContactChannel::of('EMPTY')));
assert(ContactChannel::fromNullableString('')->isEmpty());
assert(ContactChannel::fromNullableString('email')->isNotEmpty());
assert(DeliveryWindow::fromNullableString(null)->is(DeliveryWindow::of('EMPTY')));
assert(DeliveryWindow::fromNullableString('0')->isNotEmpty());
assert(DeliveryWindow::fromNullableString('0')->value() === '0');
assert(ContactChannel::has('EMPTY') && DeliveryWindow::has('EMPTY'));

// Normalization is not a fallback for invalid non-empty inputs.
try {
    ContactChannel::fromNullableString('unknown');
    throw new \LogicException('Expected an unknown-value exception');
} catch (EnumDomainException) {
    // Unknown non-empty values still fail strict enum lookup.
}

// Numeric and boolean inputs must not be silently converted to strings.
foreach ([0, false, []] as $invalid) {
    try {
        DeliveryWindow::fromNullableString($invalid);
        throw new \LogicException('Expected a type error');
    } catch (TypeError) {
        // Reject the original input regardless of the caller's strict_types setting.
    }
}
