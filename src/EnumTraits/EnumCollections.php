<?php

declare(strict_types=1);

namespace Notonza\PhpEnumEx\EnumTraits;

use Closure;
use Notonza\PhpEnumEx\Internal\CaseFormatter;
use Notonza\PhpEnumEx\Internal\NativeCasePredicate;
use Notonza\PhpEnumEx\Internal\NativeCaseLookup;
use Notonza\PhpEnumEx\Internal\NativeCaseValue;
use Generator;
use UnitEnum;
use ValueError;

/**
 * Examples below assume App\Currency is an int-backed enum with JPY = 392, USD = 840 and EUR = 978,
 * and App\Direction is a pure enum with North and South, in that declaration order.
 * Both enums use EnumMethods and EnumCollections.
 * Library-provided operations use the declared native cases directly, without delegating
 * to other application-overridable collection methods.
 *
 * @phpstan-require-implements UnitEnum
 */
trait EnumCollections {

    /**
     * Returns every declared case, keyed by its exact case name, in declaration order.
     *
     * Example:
     * Currency::nameToCase();
     * // ['JPY' => Currency::JPY, 'USD' => Currency::USD, 'EUR' => Currency::EUR]
     *
     * @return array<string, static>
     */
    public static function nameToCase(): array {
        return NativeCaseLookup::mapByName(static::cases());
    }

    /**
     * Returns the declared case names in declaration order.
     *
     * Example:
     * Currency::names(); // ['JPY', 'USD', 'EUR']
     *
     * @return list<string>
     */
    public static function names(): array {
        return array_map(static fn (UnitEnum $case): string => $case->name, static::cases());
    }

    /**
     * Returns the number of declared cases, including zero for an empty enum.
     *
     * Example:
     * Currency::count(); // 3
     */
    public static function count(): int {
        return count(static::cases());
    }

    /**
     * Checks whether the exact case name exists. Non-string inputs return false without coercion.
     *
     * Example:
     * Currency::has('JPY'); // true
     * Currency::has('jpy'); // false
     */
    public static function has(mixed $name): bool {
        return NativeCaseLookup::hasName(static::cases(), $name);
    }

    /**
     * Returns the native case with the exact name, equivalent to the library's fromName() lookup.
     * Does not delegate to application-defined overrides of fromName() or tryFromName().
     *
     * Example:
     * Currency::of('JPY'); // Currency::JPY
     * Currency::of('GBP'); // throws ValueError
     *
     * @throws \TypeError If the name is not a string.
     * @throws ValueError If no case has that name.
     */
    public static function of(mixed $name): static {
        return NativeCaseLookup::byName(static::cases(), $name)
            ?? throw new ValueError('Unknown enum case: ' . static::class . '::' . $name);
    }

    /**
     * Looks up a case by its exact, case-sensitive name without coercing the input.
     *
     * Example:
     * Currency::fromName('JPY'); // Currency::JPY
     * Currency::fromName(392); // throws TypeError
     *
     * @throws \TypeError If the name is not a string.
     * @throws ValueError If no case has that name.
     */
    public static function fromName(mixed $name): static {
        return NativeCaseLookup::byName(static::cases(), $name)
            ?? throw new ValueError('Unknown enum case: ' . static::class . '::' . $name);
    }

    /**
     * Looks up a case by its exact name, returning null if no case matches.
     *
     * Example:
     * Currency::tryFromName('USD'); // Currency::USD
     * Currency::tryFromName('GBP'); // null
     *
     * @throws \TypeError If the name is not a string.
     */
    public static function tryFromName(mixed $name): ?static {
        return NativeCaseLookup::byName(static::cases(), $name);
    }

    /**
     * Returns logical values in declaration order: case names for pure enums, backing values for backed enums.
     *
     * Example:
     * Currency::values(); // [392, 840, 978]
     * Direction::values(); // ['North', 'South']
     *
     * @return list<int|string>
     */
    public static function values(): array {
        return array_map(NativeCaseValue::of(...), static::cases());
    }

    /**
     * Checks whether an exact logical value exists. Non-int/string inputs return false; no coercion is performed.
     *
     * Example:
     * Currency::hasValue(392); // true
     * Currency::hasValue('392'); // false
     * Direction::hasValue('North'); // true
     */
    public static function hasValue(mixed $value): bool {
        return NativeCaseLookup::hasValue(static::cases(), $value);
    }

    /**
     * Looks up a case by its logical value using strict comparison, without scalar coercion.
     *
     * Example:
     * Currency::fromValue(392); // Currency::JPY
     * Currency::fromValue('392'); // throws ValueError
     * Direction::fromValue('North'); // Direction::North
     *
     * @throws \TypeError If the value is neither int nor string.
     * @throws ValueError If no case has that exact value.
     */
    public static function fromValue(mixed $value): static {
        return NativeCaseLookup::byValue(static::cases(), $value)
            ?? throw new ValueError('Unknown enum value for ' . static::class . ': ' . var_export($value, true));
    }

    /**
     * Looks up a case by its exact logical value, returning null if no case matches.
     *
     * Example:
     * Currency::tryFromValue(840); // Currency::USD
     * Currency::tryFromValue('840'); // null
     * Currency::tryFromValue(false); // throws TypeError
     *
     * @throws \TypeError If the value is neither int nor string.
     */
    public static function tryFromValue(mixed $value): ?static {
        return NativeCaseLookup::byValue(static::cases(), $value);
    }

    /**
     * Returns logical values keyed by case name, in declaration order.
     * Pure cases use their names; backed cases use their original backing values.
     *
     * Example:
     * Currency::nameToValue(); // ['JPY' => 392, 'USD' => 840, 'EUR' => 978]
     *
     * @return array<string, int|string>
     */
    public static function nameToValue(): array {
        return array_map(NativeCaseValue::of(...), NativeCaseLookup::mapByName(static::cases()));
    }

    /**
     * Returns case names keyed by logical value, in declaration order.
     * Uses PHP array-key conversion and rejects duplicate keys.
     *
     * Example:
     * Currency::valueToName(); // [392 => 'JPY', 840 => 'USD', 978 => 'EUR']
     *
     * @return array<int|string, string>
     * @throws \LogicException If two cases produce the same array key.
     */
    public static function valueToName(): array {
        return array_map(
            static fn (UnitEnum $case): string => $case->name,
            NativeCaseValue::map(static::cases()),
        );
    }

    /**
     * Returns cases keyed by logical value in declaration order.
     * PHP converts integer-like string array keys to integers; lookup values themselves remain unchanged.
     *
     * Example:
     * Currency::valueToCase();
     * // [392 => Currency::JPY, 840 => Currency::USD, 978 => Currency::EUR]
     * Direction::valueToCase();
     * // ['North' => Direction::North, 'South' => Direction::South]
     *
     * @return array<int|string, static>
     * @throws \LogicException If two cases produce the same array key.
     */
    public static function valueToCase(): array {
        return NativeCaseValue::map(static::cases());
    }

    /**
     * Returns matching cases with their original name keys and declaration order.
     * A closure receives each case; an array matches native case identity (including wrappers) or an exact logical value.
     * An empty array matches nothing.
     *
     * Example:
     * Currency::filter([Currency::JPY]); // ['JPY' => Currency::JPY]
     * Currency::filter([392]); // ['JPY' => Currency::JPY]
     * Currency::filter(fn (Currency $c): bool => $c->value > 900);
     * // ['EUR' => Currency::EUR]
     *
     * @param (Closure(static): bool)|array<array-key, mixed> $selector
     * @return array<string, static>
     */
    public static function filter(array|Closure $selector): array {
        return array_filter(NativeCaseLookup::mapByName(static::cases()), NativeCasePredicate::fromCondition($selector));
    }

    /**
     * Returns cases that do not match the conditions accepted by filter(), preserving name keys and order.
     * An empty array excludes nothing.
     *
     * Example:
     * Currency::reject([Currency::JPY]);
     * // ['USD' => Currency::USD, 'EUR' => Currency::EUR]
     * Currency::reject([392]); // same result
     *
     * @param (Closure(static): bool)|array<array-key, mixed> $selector
     * @return array<string, static>
     */
    public static function reject(array|Closure $selector): array {
        $elements = NativeCaseLookup::mapByName(static::cases());
        $predicate = NativeCasePredicate::fromCondition($selector);

        return array_filter(
            $elements,
            static fn (UnitEnum $case): bool => !$predicate($case),
        );
    }

    /**
     * Returns matching cases with their original name keys and declaration order.
     * Array selectors use the same strict matching rules as filter().
     * An empty array matches nothing.
     *
     * Example:
     * Currency::only([Currency::JPY]); // ['JPY' => Currency::JPY]
     * Currency::only([392]); // ['JPY' => Currency::JPY]
     *
     * @param array<array-key, mixed> $targets
     * @return array<string, static>
     */
    public static function only(array $targets): array {
        return array_filter(
            NativeCaseLookup::mapByName(static::cases()),
            static fn (UnitEnum $case): bool => NativeCasePredicate::matches($case, $targets),
        );
    }

    /**
     * Returns cases that do not match the array selectors accepted by only(), preserving name keys and order.
     * An empty array excludes nothing.
     *
     * Example:
     * Currency::except([Currency::JPY]);
     * // ['USD' => Currency::USD, 'EUR' => Currency::EUR]
     * Currency::except([392]); // same result
     *
     * @param array<array-key, mixed> $targets
     * @return array<string, static>
     */
    public static function except(array $targets): array {
        return array_filter(
            NativeCaseLookup::mapByName(static::cases()),
            static fn (UnitEnum $case): bool => !NativeCasePredicate::matches($case, $targets),
        );
    }

    /**
     * Returns a generator yielding all cases in declaration order, keyed by case name.
     *
     * Example:
     * iterator_to_array(Currency::iterate());
     * // ['JPY' => Currency::JPY, 'USD' => Currency::USD, 'EUR' => Currency::EUR]
     *
     * @return Generator<string, static>
     */
    public static function iterate(): Generator {
        foreach (static::cases() as $case) {
            yield $case->name => $case;
        }
    }

    /**
     * Lazily yields matching cases with the same selection rules, name keys and order as filter().
     * Closure predicates are evaluated only as iteration advances.
     *
     * Example:
     * iterator_to_array(Currency::iterateFilter([840]));
     * // ['USD' => Currency::USD]
     *
     * @param (Closure(static): bool)|array<array-key, mixed> $selector
     * @return Generator<string, static>
     */
    public static function iterateFilter(array|Closure $selector): Generator {
        $predicate = NativeCasePredicate::fromCondition($selector);

        foreach (static::cases() as $case) {
            if ($predicate($case)) {
                yield $case->name => $case;
            }
        }
    }

    /**
     * Lazily yields non-matching cases with the same selection rules, name keys and order as reject().
     * Closure predicates are evaluated only as iteration advances.
     *
     * Example:
     * iterator_to_array(Currency::iterateReject([392]));
     * // ['USD' => Currency::USD, 'EUR' => Currency::EUR]
     *
     * @param (Closure(static): bool)|array<array-key, mixed> $selector
     * @return Generator<string, static>
     */
    public static function iterateReject(array|Closure $selector): Generator {
        $predicate = NativeCasePredicate::fromCondition($selector);

        foreach (static::cases() as $case) {
            if (!$predicate($case)) {
                yield $case->name => $case;
            }
        }
    }

    /**
     * Lazily yields matching cases with the same selection rules, name keys and order as only().
     *
     * Example:
     * iterator_to_array(Currency::iterateOnly([840]));
     * // ['USD' => Currency::USD]
     *
     * @param array<array-key, mixed> $targets
     * @return Generator<string, static>
     */
    public static function iterateOnly(array $targets): Generator {
        yield from NativeCasePredicate::iterateTargets(static::cases(), $targets);
    }

    /**
     * Lazily yields non-matching cases with the same selection rules, name keys and order as except().
     *
     * Example:
     * iterator_to_array(Currency::iterateExcept([392]));
     * // ['USD' => Currency::USD, 'EUR' => Currency::EUR]
     *
     * @param array<array-key, mixed> $targets
     * @return Generator<string, static>
     */
    public static function iterateExcept(array $targets): Generator {
        yield from NativeCasePredicate::iterateTargets(static::cases(), $targets, true);
    }

    /**
     * Returns a randomly selected case from the declared cases.
     *
     * Example:
     * Currency::random(); // e.g. Currency::USD
     *
     * @throws ValueError If the enum has no cases.
     */
    public static function random(): static {
        $cases = static::cases();

        return $cases[array_rand($cases)];
    }

    /**
     * Returns the fully qualified enum class and case names in declaration order.
     *
     * Example:
     * Currency::qualifiedNames();
     * // ['App\\Currency::JPY', 'App\\Currency::USD', 'App\\Currency::EUR']
     *
     * @return list<string>
     */
    public static function qualifiedNames(): array {
        return array_map(CaseFormatter::qualifiedName(...), static::cases());
    }

    /**
     * Returns qualified information strings for all cases in declaration order.
     * Pure cases use their qualified names; backed cases append their exported backing values using the supplied delimiter.
     *
     * Example:
     * Currency::listQualifiedInfo();
     * // ['App\Currency::JPY => 392', 'App\Currency::USD => 840',
     * //  'App\Currency::EUR => 978']
     *
     * @return list<string>
     * @param string $delimiter Separator between a backed case name and its value.
     */
    public static function listQualifiedInfo(string $delimiter = ' => '): array {
        return array_map(
            static fn (UnitEnum $case): string => CaseFormatter::qualifiedInfo($case, $delimiter),
            static::cases(),
        );
    }
}
