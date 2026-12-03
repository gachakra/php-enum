<?php

declare(strict_types=1);

namespace Notonza\PhpEnumEx\Extension\Collection;

use Closure;
use Countable;
use Generator;
use InvalidArgumentException;
use IteratorAggregate;
use LogicException;
use Notonza\PhpEnumEx\Extension\Case\EnumCase;
use Notonza\PhpEnumEx\Internal\CaseFormatter;
use Notonza\PhpEnumEx\Internal\NativeCasePredicate;
use Notonza\PhpEnumEx\Internal\NativeCaseValue;
use Notonza\PhpEnumEx\Internal\NativeCaseLookup;
use UnitEnum;
use ValueError;

/**
 * Read-only view of all declared cases, with context-specific wrapper construction.
 * of() selects the enum; wrapCasesAs() returns a new collection with a different factory.
 * Factories run only when a wrapper is requested. A non-EnumCase result throws TypeError;
 * wrapping any native case other than the input throws LogicException. Factory exceptions propagate.
 *
 * Examples below assume App\Currency is an int-backed enum with JPY = 392, USD = 840 and EUR = 978,
 * and App\Direction is a pure enum with North and South, in that declaration order.
 * EmptyEnum is a native enum with no declared cases.
 * $currencies denotes EnumCollection::of(Currency::class); examples show default wrappers
 * unless stated otherwise. Wrapper expressions in result comments describe their contents, not object identity.
 * CurrencyPresentation is a custom EnumCase<Currency> with a constructor accepting a case and locale.
 *
 * @template TCase of UnitEnum
 * @template TElement of EnumCase<TCase>
 * @implements IteratorAggregate<string, TElement>
 */
readonly class EnumCollection implements Countable, IteratorAggregate {

    /**
     * Initializes a read-only view of all cases of the given native enum with an explicit wrapper factory.
     * Subclasses must supply a factory that returns the declared element type and wraps the exact input case.
     *
     * Example:
     * // Inside a custom collection's constructor:
     * parent::__construct(Currency::class, EnumCase::of(...));
     *
     * @param class-string<TCase> $enumClass
     * @param Closure(TCase): TElement $factory
     * @throws InvalidArgumentException If the class is not a native enum.
     */
    protected function __construct(
        private string  $enumClass,
        private Closure $factory,
    ) {
        if (!enum_exists($enumClass)) {
            throw new InvalidArgumentException('Not a native enum: ' . $enumClass);
        }
    }

    /**
     * Creates a standard collection, not an instance of a calling subclass.
     * Each requested case is wrapped in a fresh EnumCase. Use wrapCasesAs() to select a custom wrapper.
     *
     * Example:
     * $currencies = EnumCollection::of(Currency::class); // EnumCollection
     * $currencies->fromName('JPY')->unwrap(); // Currency::JPY
     *
     * @template T of UnitEnum
     * @param class-string<T> $enumClass
     * @return self<T, EnumCase<T>>
     * @throws InvalidArgumentException If the class is not a native enum.
     */
    final public static function of(string $enumClass): self {
        /** @var Closure(T): EnumCase<T> $defaultFactory */
        $defaultFactory = EnumCase::of(...);

        return new self($enumClass, $defaultFactory);
    }

    /**
     * Returns a new standard collection over the same enum, using the supplied wrapper factory.
     * The original collection is unchanged. The new factory receives original native cases,
     * not existing wrappers, and is not invoked until a wrapper is requested.
     *
     * Example:
     * $custom = $currencies->wrapCasesAs(
     *     fn (Currency $case) => new CurrencyPresentation($case, 'ja'),
     * );
     * // $custom is EnumCollection<Currency, CurrencyPresentation>
     * $custom->fromName('JPY')->unwrap(); // Currency::JPY
     * $currencies->fromName('JPY'); // standard EnumCase wrapping Currency::JPY
     *
     * @template W of EnumCase<TCase>
     * @param Closure(TCase): W $factory
     * @return self<TCase, W>
     */
    final public function wrapCasesAs(Closure $factory): self {
        return new self($this->enumClass(), $factory);
    }

    /**
     * Returns the native enum class represented by this collection.
     *
     * Example:
     * $this->enumClass(); // 'App\Currency' (inside a Currency collection subclass)
     *
     * @return class-string<TCase>
     * @throws LogicException If a subclass did not call the parent constructor.
     */
    final protected function enumClass(): string { // @phpstan-ignore throws.unusedType (Subclasses may omit the parent constructor.)
        // @phpstan-ignore isset.initializedProperty (Subclasses may omit the parent constructor.)
        if (!isset($this->enumClass)) {
            throw new LogicException(static::class . ' must call parent::__construct() with a native enum class');
        }

        return $this->enumClass;
    }

    /**
     * Returns the original native cases in declaration order without creating wrappers.
     *
     * Example:
     * $this->cases(); // [Currency::JPY, Currency::USD, Currency::EUR]
     *
     * @return list<TCase>
     */
    final protected function cases(): array {
        $enumClass = $this->enumClass();

        return $enumClass::cases();
    }

    /** @param TCase $case
     * @return TElement
     */
    private function wrap(UnitEnum $case): EnumCase {
        $wrapped = ($this->factory)($case);
        $this->validateWrapper($wrapped, $case);

        return $wrapped;
    }

    private function validateWrapper(mixed $wrapped, UnitEnum $case): void {
        if (!$wrapped instanceof EnumCase) {
            throw new \TypeError('Case factory must return an EnumCase');
        }

        if ($wrapped->unwrap() !== $case) {
            throw new LogicException('Case factory must wrap the exact native case');
        }
    }

    /**
     * Returns a factory-created wrapper for the case with the exact, case-sensitive name.
     * Factory exceptions propagate unchanged.
     *
     * Example:
     * $currencies->fromName('JPY'); // EnumCase wrapping Currency::JPY
     * $currencies->fromName('GBP'); // throws ValueError
     *
     * @return TElement
     * @throws \TypeError If the name is not a string.
     * @throws ValueError If no case has that name.
     */
    final public function fromName(mixed $name): EnumCase {
        return $this->tryFromName($name)
            ?? throw new ValueError('Unknown enum case: ' . $this->enumClass() . '::' . $name);
    }

    /**
     * Returns a factory-created wrapper for the exact case name, or null if no case matches.
     * No wrapper is created on a miss; factory exceptions are not caught.
     *
     * Example:
     * $currencies->tryFromName('USD'); // EnumCase wrapping Currency::USD
     * $currencies->tryFromName('GBP'); // null
     *
     * @return TElement|null
     * @throws \TypeError If the name is not a string.
     */
    final public function tryFromName(mixed $name): ?EnumCase {
        $case = NativeCaseLookup::byName($this->cases(), $name);

        return $case === null ? null : $this->wrap($case);
    }

    /**
     * Returns a factory-created wrapper for the case with the exact logical value, without scalar coercion.
     * Factory exceptions propagate unchanged.
     *
     * Example:
     * $currencies->fromValue(392)->unwrap(); // Currency::JPY
     * $currencies->fromValue('392'); // throws ValueError
     *
     * @return TElement
     * @throws \TypeError If the value is neither int nor string.
     * @throws ValueError If no case has that exact value.
     */
    final public function fromValue(mixed $value): EnumCase {
        return $this->tryFromValue($value)
            ?? throw new ValueError('Unknown enum value for ' . $this->enumClass() . ': ' . var_export($value, true));
    }

    /**
     * Returns a factory-created wrapper for the exact logical value, or null if no case matches.
     * No wrapper is created on a miss; factory exceptions are not caught.
     *
     * Example:
     * $currencies->tryFromValue(840); // EnumCase wrapping Currency::USD
     * $currencies->tryFromValue('840'); // null
     * $currencies->tryFromValue(false); // throws TypeError
     *
     * @return TElement|null
     * @throws \TypeError If the value is neither int nor string.
     */
    final public function tryFromValue(mixed $value): ?EnumCase {
        $case = NativeCaseLookup::byValue($this->cases(), $value);

        return $case === null ? null : $this->wrap($case);
    }

    /**
     * Randomly selects a declared native case and creates a wrapper for it.
     *
     * Example:
     * $currencies->random(); // e.g. EnumCase wrapping Currency::USD
     *
     * @return TElement
     * @throws ValueError If the enum has no cases.
     */
    final public function random(): EnumCase {
        $cases = $this->cases();

        return $this->wrap($cases[array_rand($cases)]);
    }

    /**
     * Returns the declared case names in declaration order.
     * Does not invoke the wrapper factory.
     *
     * Example:
     * $currencies->names(); // ['JPY', 'USD', 'EUR']
     *
     * @return list<string>
     */
    final public function names(): array {
        return array_map(static fn (UnitEnum $case): string => $case->name, $this->cases());
    }

    /**
     * Returns logical values in declaration order: case names for pure enums, backing values for backed enums.
     * Does not invoke the wrapper factory.
     *
     * Example:
     * $currencies->values(); // [392, 840, 978]
     * EnumCollection::of(Direction::class)->values(); // ['North', 'South']
     *
     * @return list<int|string>
     */
    final public function values(): array {
        return array_map(NativeCaseValue::of(...), $this->cases());
    }

    /**
     * Returns the number of declared cases, including zero for an empty enum.
     * Does not invoke the wrapper factory.
     *
     * Example:
     * $currencies->count(); // 3
     * count($currencies); // 3
     */
    final public function count(): int {
        return count($this->cases());
    }

    /**
     * Returns the fully qualified enum class and case names in declaration order.
     * Does not invoke the wrapper factory.
     *
     * Example:
     * $currencies->qualifiedNames();
     * // ['App\\Currency::JPY', 'App\\Currency::USD', 'App\\Currency::EUR']
     *
     * @return list<string>
     */
    final public function qualifiedNames(): array {
        return array_map(CaseFormatter::qualifiedName(...), $this->cases());
    }

    /**
     * Returns qualified information strings for all cases in declaration order.
     * Pure cases use their qualified names; backed cases append their exported backing values using the supplied delimiter.
     * Does not invoke the wrapper factory.
     *
     * Example:
     * $currencies->listQualifiedInfo();
     * // ['App\Currency::JPY => 392', 'App\Currency::USD => 840',
     * //  'App\Currency::EUR => 978']
     *
     * @return list<string>
     * @param string $delimiter Separator between a backed case name and its value.
     */
    final public function listQualifiedInfo(string $delimiter = ' => '): array {
        return array_map(
            static fn (UnitEnum $case): string => CaseFormatter::qualifiedInfo($case, $delimiter),
            $this->cases(),
        );
    }

    /**
     * Returns native cases keyed by their exact names, in declaration order.
     * Does not invoke the wrapper factory.
     *
     * Example:
     * $currencies->nameToCase(); // ['JPY' => Currency::JPY, 'USD' => Currency::USD, 'EUR' => Currency::EUR]
     *
     * @return array<string, TCase>
     */
    final public function nameToCase(): array {
        return NativeCaseLookup::mapByName($this->cases());
    }

    /**
     * Creates wrappers for all declared cases, keyed by case name in declaration order.
     *
     * Example:
     * $currencies->nameToElement();
     * // ['JPY' => EnumCase::of(Currency::JPY), 'USD' => EnumCase::of(Currency::USD),
     * //  'EUR' => EnumCase::of(Currency::EUR)]
     *
     * @return array<string, TElement>
     */
    final public function nameToElement(): array {
        return iterator_to_array($this->iterate());
    }

    /**
     * Returns logical values keyed by case name, in declaration order.
     * Pure cases use their names; backed cases use their original backing values.
     * Does not invoke the wrapper factory.
     *
     * Example:
     * $currencies->nameToValue(); // ['JPY' => 392, 'USD' => 840, 'EUR' => 978]
     *
     * @return array<string, int|string>
     */
    final public function nameToValue(): array {
        return array_map(NativeCaseValue::of(...), NativeCaseLookup::mapByName($this->cases()));
    }

    /**
     * Returns native cases keyed by logical value, in declaration order.
     * PHP converts integer-like string keys to integers; duplicate keys are rejected.
     * Does not invoke the wrapper factory.
     *
     * Example:
     * $currencies->valueToCase(); // [392 => Currency::JPY, 840 => Currency::USD, 978 => Currency::EUR]
     *
     * @return array<int|string, TCase>
     * @throws LogicException If two cases produce the same array key.
     */
    final public function valueToCase(): array {
        return NativeCaseValue::map($this->cases());
    }

    /**
     * Creates a map of logical values to wrappers in declaration order.
     * PHP converts integer-like string array keys to integers; the logical values remain unchanged.
     * Duplicate keys are rejected before invoking any wrapper factory.
     *
     * Example:
     * $currencies->valueToElement();
     * // [392 => EnumCase::of(Currency::JPY), 840 => EnumCase::of(Currency::USD),
     * //  978 => EnumCase::of(Currency::EUR)]
     *
     * @return array<int|string, TElement>
     * @throws LogicException If two cases produce the same array key.
     */
    final public function valueToElement(): array {
        $elements = [];
        foreach (NativeCaseValue::map($this->cases()) as $value => $case) {
            $elements[$value] = $this->wrap($case);
        }

        return $elements;
    }

    /**
     * Returns case names keyed by logical value, in declaration order.
     * Uses PHP array-key conversion and rejects duplicate keys.
     * Does not invoke the wrapper factory.
     *
     * Example:
     * $currencies->valueToName(); // [392 => 'JPY', 840 => 'USD', 978 => 'EUR']
     *
     * @return array<int|string, string>
     * @throws \LogicException If two cases produce the same array key.
     */
    final public function valueToName(): array {
        return array_map(
            static fn (UnitEnum $case): string => $case->name,
            NativeCaseValue::map($this->cases()),
        );
    }

    /**
     * Returns wrappers for matching cases, keyed by case name in declaration order.
     * A closure receives one wrapper per evaluated case; array selectors match native case identity (including the case inside a wrapper) or exact logical value.
     * Array selection creates wrappers only for selected cases. An empty array matches nothing.
     *
     * Example:
     * $currencies->filter([392]); // ['JPY' => EnumCase::of(Currency::JPY)]
     * $currencies->filter([EnumCase::of(Currency::JPY)]); // same native case, a newly created wrapper
     * $currencies->filter(fn (EnumCase $c): bool => $c->value() > 900);
     * // ['EUR' => EnumCase::of(Currency::EUR)]
     *
     * @param (Closure(TElement): bool)|array<array-key, mixed> $selector
     * @return array<string, TElement>
     */
    final public function filter(array|Closure $selector): array {
        return iterator_to_array($this->iterateFilter($selector));
    }

    /**
     * Returns wrappers for cases not matched by the conditions accepted by filter().
     * Preserves name keys and declaration order; an empty array excludes nothing.
     *
     * Example:
     * $currencies->reject([Currency::JPY]);
     * // ['USD' => EnumCase::of(Currency::USD), 'EUR' => EnumCase::of(Currency::EUR)]
     *
     * @param (Closure(TElement): bool)|array<array-key, mixed> $selector
     * @return array<string, TElement>
     */
    final public function reject(array|Closure $selector): array {
        return iterator_to_array($this->iterateReject($selector));
    }

    /**
     * Returns wrappers for matching cases, keyed by case name in declaration order.
     * Array selectors use the same strict matching rules as filter().
     * Array selection creates wrappers only for selected cases. An empty array matches nothing.
     *
     * Example:
     * $currencies->only([392]); // ['JPY' => EnumCase::of(Currency::JPY)]
     * $currencies->only([EnumCase::of(Currency::JPY)]); // same native case, a newly created wrapper
     *
     * @param array<array-key, mixed> $targets
     * @return array<string, TElement>
     */
    final public function only(array $targets): array {
        return $this->filter($targets);
    }

    /**
     * Returns wrappers for cases not matched by the array selectors accepted by only().
     * Preserves name keys and declaration order; an empty array excludes nothing.
     *
     * Example:
     * $currencies->except([Currency::JPY]);
     * // ['USD' => EnumCase::of(Currency::USD), 'EUR' => EnumCase::of(Currency::EUR)]
     *
     * @param array<array-key, mixed> $targets
     * @return array<string, TElement>
     */
    final public function except(array $targets): array {
        return $this->reject($targets);
    }

    /**
     * Lazily creates and yields a wrapper for every declared case, keyed by case name in declaration order.
     * The collection does not cache generated wrappers.
     *
     * Example:
     * iterator_to_array($currencies->iterate());
     * // ['JPY' => EnumCase::of(Currency::JPY), 'USD' => EnumCase::of(Currency::USD),
     * //  'EUR' => EnumCase::of(Currency::EUR)]
     *
     * @return Generator<string, TElement>
     */
    final public function iterate(): Generator {
        foreach ($this->cases() as $case) {
            yield $case->name => $this->wrap($case);
        }
    }

    /**
     * Returns the lazy name-keyed iterator used by foreach, with the same behavior as iterate().
     *
     * Example:
     * iterator_to_array($currencies->getIterator());
     * // ['JPY' => EnumCase::of(Currency::JPY), 'USD' => EnumCase::of(Currency::USD),
     * //  'EUR' => EnumCase::of(Currency::EUR)]
     *
     * @return Generator<string, TElement>
     */
    final public function getIterator(): Generator {
        return $this->iterate();
    }

    /**
     * Lazily yields matching wrappers using the same conditions, order and keys as filter().
     * Only evaluated closure candidates or selected array candidates are wrapped as iteration advances.
     *
     * Example:
     * iterator_to_array($currencies->iterateFilter([840]));
     * // ['USD' => EnumCase::of(Currency::USD)]
     *
     * @param (Closure(TElement): bool)|array<array-key, mixed> $selector
     * @return Generator<string, TElement>
     */
    final public function iterateFilter(array|Closure $selector): Generator {
        yield from $this->iterateCondition($selector, false);
    }

    /**
     * Lazily yields non-matching wrappers using the same conditions, order and keys as reject().
     * Only evaluated closure candidates or retained array candidates are wrapped as iteration advances.
     *
     * Example:
     * iterator_to_array($currencies->iterateReject([392]));
     * // ['USD' => EnumCase::of(Currency::USD), 'EUR' => EnumCase::of(Currency::EUR)]
     *
     * @param (Closure(TElement): bool)|array<array-key, mixed> $selector
     * @return Generator<string, TElement>
     */
    final public function iterateReject(array|Closure $selector): Generator {
        yield from $this->iterateCondition($selector, true);
    }

    /**
     * Lazily yields matching wrappers using the same conditions, order and keys as only().
     * Only selected array candidates are wrapped as iteration advances.
     *
     * Example:
     * iterator_to_array($currencies->iterateOnly([840]));
     * // ['USD' => EnumCase::of(Currency::USD)]
     *
     * @param array<array-key, mixed> $targets
     * @return Generator<string, TElement>
     */
    final public function iterateOnly(array $targets): Generator {
        return $this->iterateFilter($targets);
    }

    /**
     * Lazily yields non-matching wrappers using the same conditions, order and keys as except().
     * Only retained array candidates are wrapped as iteration advances.
     *
     * Example:
     * iterator_to_array($currencies->iterateExcept([392]));
     * // ['USD' => EnumCase::of(Currency::USD), 'EUR' => EnumCase::of(Currency::EUR)]
     *
     * @param array<array-key, mixed> $targets
     * @return Generator<string, TElement>
     */
    final public function iterateExcept(array $targets): Generator {
        return $this->iterateReject($targets);
    }

    /**
     * @param (Closure(TElement): bool)|array<array-key, mixed> $condition
     * @return Generator<string, TElement>
     */
    private function iterateCondition(Closure|array $condition, bool $negate): Generator {
        foreach ($this->cases() as $case) {
            if ($condition instanceof Closure) {
                $wrapped = $this->wrap($case);
                if ((bool) $condition($wrapped) !== $negate) {
                    yield $case->name => $wrapped;
                }
            } elseif (NativeCasePredicate::matches($case, $condition) !== $negate) {
                yield $case->name => $this->wrap($case);
            }
        }
    }

    /**
     * Returns true when the native enum declares no cases.
     * Does not invoke the wrapper factory.
     *
     * Example:
     * $currencies->isEmpty(); // false
     * EnumCollection::of(EmptyEnum::class)->isEmpty(); // true
     */
    final public function isEmpty(): bool {
        return $this->cases() === [];
    }

    /**
     * Returns true when the native enum declares at least one case.
     * Does not invoke the wrapper factory.
     *
     * Example:
     * $currencies->isNotEmpty(); // true
     * EnumCollection::of(EmptyEnum::class)->isNotEmpty(); // false
     */
    final public function isNotEmpty(): bool {
        return !$this->isEmpty();
    }

    /**
     * Checks whether the exact case name exists. Non-string inputs return false without coercion.
     * Does not invoke the wrapper factory.
     *
     * Example:
     * $currencies->has('JPY'); // true
     * $currencies->has(392); // false
     */
    final public function has(mixed $name): bool {
        return NativeCaseLookup::hasName($this->cases(), $name);
    }

    /**
     * Checks whether an exact logical value exists. Non-int/string inputs return false; no coercion is performed.
     * Does not invoke the wrapper factory.
     *
     * Example:
     * $currencies->hasValue(392); // true
     * $currencies->hasValue('392'); // false
     */
    final public function hasValue(mixed $value): bool {
        return NativeCaseLookup::hasValue($this->cases(), $value);
    }
}
