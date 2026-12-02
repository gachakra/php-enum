<?php

declare(strict_types=1);

namespace Notonza\PhpEnumEx;

use Closure;
use Countable;
use Generator;
use InvalidArgumentException;
use IteratorAggregate;
use LogicException;
use Notonza\PhpEnumEx\Internal\CaseFormatter;
use Notonza\PhpEnumEx\Internal\NativeCasePredicate;
use Notonza\PhpEnumEx\Internal\NativeCaseValue;
use Notonza\PhpEnumEx\Internal\NativeCaseLookup;
use UnitEnum;
use ValueError;

/**
 * Read-only view of all declared cases, with context-specific wrapper construction.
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
     * @param class-string<TCase> $enumClass
     * @param Closure(TCase): TElement $factory
     * @throws InvalidArgumentException If the class is not a native enum.
     */
    protected function __construct(
        private string $enumClass,
        private Closure $factory,
    ) {
        if (!enum_exists($enumClass)) {
            throw new InvalidArgumentException('Not a native enum: ' . $enumClass);
        }
    }

    /**
     * Creates a standard collection, not an instance of a calling subclass.
     * Without a factory, each requested case is wrapped in a fresh EnumCase; a custom factory may carry context.
     * The factory runs only when a wrapper is needed, and its result must wrap the exact input case.
     *
     * @template T of UnitEnum
     * @template TWrapped of EnumCase<T>
     * @param class-string<T> $enumClass
     * @param (Closure(T): TWrapped)|null $factory
     * @return ($factory is null ? self<T, EnumCase<T>> : self<T, TWrapped>)
     * @throws InvalidArgumentException If the class is not a native enum.
     */
    final public static function of(string $enumClass, ?Closure $factory = null): self {
        if ($factory === null) {
            /** @var Closure(T): EnumCase<T> $defaultFactory */
            $defaultFactory = EnumCase::of(...);

            return new self($enumClass, $defaultFactory);
        }

        return new self($enumClass, $factory);
    }

    /**
     * Returns the native enum class represented by this collection.
     *
     * @return class-string<TCase>
     * @throws LogicException If a subclass did not call the parent constructor.
     */
    final protected function enumClass(): string {
        if (!isset($this->enumClass)) {
            throw new LogicException(static::class . ' must call parent::__construct() with a native enum class');
        }

        return $this->enumClass;
    }

    /**
     * Returns the original native cases in declaration order without creating wrappers.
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
     * Creates wrappers for all declared cases, keyed by case name in declaration order.
     *
     * @return array<string, TElement>
     */
    final public function elements(): array {
        return iterator_to_array($this->iterate());
    }

    /**
     * Returns the declared case names in declaration order.
     * Does not invoke the wrapper factory.
     *
     * @return list<string>
     */
    final public function names(): array {
        return array_map(static fn (UnitEnum $case): string => $case->name, $this->cases());
    }

    /**
     * Returns the number of declared cases, including zero for an empty enum.
     * Does not invoke the wrapper factory.
     */
    final public function count(): int {
        return count($this->cases());
    }

    /**
     * Checks whether the exact case name exists. Non-string inputs return false without coercion.
     * Does not invoke the wrapper factory.
     */
    final public function has(mixed $name): bool {
        return NativeCaseLookup::hasName($this->cases(), $name);
    }

    /**
     * Returns a factory-created wrapper for the case with the exact, case-sensitive name.
     * Factory exceptions propagate unchanged.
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
     * @return TElement|null
     * @throws \TypeError If the name is not a string.
     */
    final public function tryFromName(mixed $name): ?EnumCase {
        $case = NativeCaseLookup::byName($this->cases(), $name);

        return $case === null ? null : $this->wrap($case);
    }

    /**
     * Returns logical values in declaration order: case names for pure enums, backing values for backed enums.
     * Does not invoke the wrapper factory.
     *
     * @return list<int|string>
     */
    final public function values(): array {
        return array_map(NativeCaseValue::of(...), $this->cases());
    }

    /**
     * Checks whether an exact logical value exists. Non-int/string inputs return false; no coercion is performed.
     * Does not invoke the wrapper factory.
     */
    final public function hasValue(mixed $value): bool {
        return NativeCaseLookup::hasValue($this->cases(), $value);
    }

    /**
     * Returns a factory-created wrapper for the case with the exact logical value, without scalar coercion.
     * Factory exceptions propagate unchanged.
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
     * @return TElement|null
     * @throws \TypeError If the value is neither int nor string.
     */
    final public function tryFromValue(mixed $value): ?EnumCase {
        $case = NativeCaseLookup::byValue($this->cases(), $value);

        return $case === null ? null : $this->wrap($case);
    }

    /**
     * Creates a map of logical values to wrappers in declaration order.
     * PHP converts integer-like string array keys to integers; the logical values remain unchanged.
     * Duplicate keys are rejected before invoking any wrapper factory.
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
     * Returns wrappers for matching cases, keyed by case name in declaration order.
     * A closure receives one wrapper per evaluated case; array selectors match native identity, wrapper identity or exact logical value.
     * Array selection creates wrappers only for selected cases. An empty array matches nothing.
     *
     * @param (Closure(TElement): bool)|array<array-key, mixed> $filtering
     * @return array<string, TElement>
     */
    final public function filter(Closure|array $filtering): array {
        return iterator_to_array($this->iterateFilter($filtering));
    }

    /**
     * Returns wrappers for cases not matched by the conditions accepted by filter().
     * Preserves name keys and declaration order; an empty array excludes nothing.
     *
     * @param (Closure(TElement): bool)|array<array-key, mixed> $excluding
     * @return array<string, TElement>
     */
    final public function except(Closure|array $excluding): array {
        return iterator_to_array($this->iterateExcept($excluding));
    }

    /**
     * Lazily creates and yields a wrapper for every declared case, keyed by case name in declaration order.
     * The collection does not cache generated wrappers.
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
     * @return Generator<string, TElement>
     */
    final public function getIterator(): Generator {
        return $this->iterate();
    }

    /**
     * Lazily yields matching wrappers using the same conditions, order and keys as filter().
     * Only evaluated closure candidates or selected array candidates are wrapped as iteration advances.
     *
     * @param (Closure(TElement): bool)|array<array-key, mixed> $filtering
     * @return Generator<string, TElement>
     */
    final public function iterateFilter(Closure|array $filtering): Generator {
        yield from $this->iterateCondition($filtering, false);
    }

    /**
     * Lazily yields non-matching wrappers using the same conditions, order and keys as except().
     * Only evaluated closure candidates or retained array candidates are wrapped as iteration advances.
     *
     * @param (Closure(TElement): bool)|array<array-key, mixed> $excluding
     * @return Generator<string, TElement>
     */
    final public function iterateExcept(Closure|array $excluding): Generator {
        yield from $this->iterateCondition($excluding, true);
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
     * Randomly selects a declared native case and creates a wrapper for it.
     *
     * @return TElement
     * @throws ValueError If the enum has no cases.
     */
    final public function random(): EnumCase {
        $cases = $this->cases();

        return $this->wrap($cases[array_rand($cases)]);
    }

    /**
     * Returns debug strings for all cases in declaration order.
     * Pure cases use their canonical names; backed cases append their exported backing values using the supplied delimiter.
     * Does not invoke the wrapper factory.
     *
     * @return list<string>
     * @param string $delimiter Separator between a backed case name and its value.
     */
    final public function listDebugOutput(string $delimiter = ' => '): array {
        return array_map(
            static fn (UnitEnum $case): string => CaseFormatter::debugOutput($case, $delimiter),
            $this->cases(),
        );
    }
}
