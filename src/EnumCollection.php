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
 * @template TElement of EnumCase
 * @implements IteratorAggregate<string, TElement>
 */
readonly class EnumCollection implements Countable, IteratorAggregate {

    /**
     * @param class-string<TCase> $enumClass
     * @param (Closure(TCase): TElement)|null $factory
     */
    protected function __construct(
        private string $enumClass,
        private ?Closure $factory = null,
    ) {
        if (!enum_exists($enumClass)) {
            throw new InvalidArgumentException('Not a native enum: ' . $enumClass);
        }
    }

    /**
     * Constructs a standard collection, not an arbitrary subclass.
     * @template T of UnitEnum
     * @template TWrapped of EnumCase
     * @param class-string<T> $enumClass
     * @param (Closure(T): TWrapped)|null $factory
     * @return ($factory is null ? self<T, EnumCase<T>> : self<T, TWrapped>)
     */
    final public static function of(string $enumClass, ?Closure $factory = null): self {
        return new self($enumClass, $factory);
    }

    /** @return class-string<TCase> */
    final protected function enumClass(): string {
        if (!isset($this->enumClass)) {
            throw new LogicException(static::class . ' must call parent::__construct() with a native enum class');
        }

        return $this->enumClass;
    }

    /** @return list<TCase> */
    final protected function cases(): array {
        $enumClass = $this->enumClass();

        return $enumClass::cases();
    }

    /**
     * Extension point for custom collections; validation is performed separately.
     * @param TCase $case
     * @return EnumCase
     */
    protected function extend(UnitEnum $case): EnumCase {
        return $this->factory === null
            ? EnumCase::of($case)
            : ($this->factory)($case);
    }

    /** @param TCase $case
     * @return TElement
     */
    private function wrap(UnitEnum $case): EnumCase {
        $wrapped = $this->extend($case);

        if ($wrapped->unwrap() !== $case) {
            throw new LogicException('Case factory must wrap the exact native case');
        }

        return $wrapped;
    }

    /** @return array<string, TElement> */
    final public function elements(): array {
        return iterator_to_array($this->iterate());
    }

    /** @return list<string> */
    final public function names(): array {
        return array_map(static fn (UnitEnum $case): string => $case->name, $this->cases());
    }

    final public function count(): int {
        return count($this->cases());
    }

    final public function has(string $name): bool {
        return NativeCaseLookup::byName($this->cases(), $name) !== null;
    }

    /** @return TElement */
    final public function fromName(string $name): EnumCase {
        return $this->tryFromName($name)
            ?? throw new ValueError('Unknown enum case: ' . $this->enumClass() . '::' . $name);
    }

    /** @return TElement|null */
    final public function tryFromName(string $name): ?EnumCase {
        $case = NativeCaseLookup::byName($this->cases(), $name);

        return $case === null ? null : $this->wrap($case);
    }

    /** @return list<int|string> */
    final public function values(): array {
        return array_map(NativeCaseValue::of(...), $this->cases());
    }

    final public function hasValue(mixed $value): bool {
        return NativeCaseLookup::hasValue($this->cases(), $value);
    }

    /** @return TElement */
    final public function fromValue(mixed $value): EnumCase {
        return $this->tryFromValue($value)
            ?? throw new ValueError('Unknown enum value for ' . $this->enumClass() . ': ' . var_export($value, true));
    }

    /** @return TElement|null */
    final public function tryFromValue(mixed $value): ?EnumCase {
        $case = NativeCaseLookup::byValue($this->cases(), $value);

        return $case === null ? null : $this->wrap($case);
    }

    /**
     * PHP converts integer-like string keys to integers.
     * Native values within one enum have a single type and are unique.
     * @return array<int|string, TElement>
     */
    final public function valueToElement(): array {
        $elements = [];
        foreach ($this->cases() as $case) {
            $value = NativeCaseValue::of($case);
            if (array_key_exists($value, $elements)) {
                throw new LogicException('Duplicate enum value key: ' . var_export($value, true));
            }

            $elements[$value] = $this->wrap($case);
        }

        return $elements;
    }

    /**
     * @param (Closure(TElement): bool)|array<array-key, mixed> $filtering
     * @return array<string, TElement>
     */
    final public function filter(Closure|array $filtering): array {
        return iterator_to_array($this->iterateFilter($filtering));
    }

    /**
     * @param (Closure(TElement): bool)|array<array-key, mixed> $excluding
     * @return array<string, TElement>
     */
    final public function except(Closure|array $excluding): array {
        return iterator_to_array($this->iterateExcept($excluding));
    }

    /** @return Generator<string, TElement> */
    final public function iterate(): Generator {
        foreach ($this->cases() as $case) {
            yield $case->name => $this->wrap($case);
        }
    }

    /** @return Generator<string, TElement> */
    final public function getIterator(): Generator {
        return $this->iterate();
    }

    /**
     * @param (Closure(TElement): bool)|array<array-key, mixed> $filtering
     * @return Generator<string, TElement>
     */
    final public function iterateFilter(Closure|array $filtering): Generator {
        yield from $this->iterateCondition($filtering, false);
    }

    /**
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

    /** @return TElement */
    final public function random(): EnumCase {
        $cases = $this->cases();

        return $this->wrap($cases[array_rand($cases)]);
    }

    /** @return list<string> */
    final public function listDebugOutput(string $delimiter = ' => '): array {
        return array_map(
            static fn (UnitEnum $case): string => CaseFormatter::debugOutput($case, $delimiter),
            $this->cases(),
        );
    }
}
