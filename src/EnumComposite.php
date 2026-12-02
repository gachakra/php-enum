<?php

declare(strict_types=1);

namespace Notonza\PhpEnumEx;

use ArrayIterator;
use Countable;
use InvalidArgumentException;
use IteratorAggregate;
use LogicException;
use OutOfBoundsException;
use UnitEnum;

/**
 * Readonly composite of native enum cases, possibly from different enum types.
 * Input order is retained regardless of the comparison policy.
 *
 * @implements IteratorAggregate<int, UnitEnum>
 */
readonly class EnumComposite implements Countable, IteratorAggregate {

    /** @var list<UnitEnum> */
    private array $cases;

    /**
     * Stores native cases in input order. Subclasses choose the policies explicitly.
     * Named variadic keys are discarded; only the supplied cases and their order matter.
     *
     * @throws InvalidArgumentException If Reject is selected and a case is repeated.
     */
    protected function __construct(
        private CompositeOrder $order,
        CompositeDuplicates $duplicates,
        UnitEnum ...$cases,
    ) {
        $retained = [];

        foreach ($cases as $case) {
            if ($duplicates !== CompositeDuplicates::Preserve && in_array($case, $retained, true)) {
                if ($duplicates === CompositeDuplicates::Reject) {
                    throw new InvalidArgumentException(
                        'Duplicate native enum case: ' . $case::class . '::' . $case->name,
                    );
                }

                continue;
            }

            $retained[] = $case;
        }

        $this->cases = $retained;
    }

    /** Creates a standard composite with order sensitivity and duplicate preservation. */
    final public static function of(UnitEnum ...$cases): self {
        return new self(
            CompositeOrder::Sensitive,
            CompositeDuplicates::Preserve,
            ...array_values($cases),
        );
    }

    /** Selects the comparison and construction policies before supplying the cases. */
    final public static function as(
        CompositeOrder $order = CompositeOrder::Sensitive,
        CompositeDuplicates $duplicates = CompositeDuplicates::Preserve,
    ): EnumCompositeBuilder {
        return new EnumCompositeBuilder(
            static fn (array $cases): self => new self($order, $duplicates, ...$cases),
        );
    }

    /**
     * Returns the retained native cases as a zero-based list in input order.
     *
     * @return list<UnitEnum>
     * @throws LogicException If a subclass did not call the parent constructor.
     */
    final public function unwrap(): array { // @phpstan-ignore throws.unusedType (Subclasses may omit the parent constructor.)
        // @phpstan-ignore isset.initializedProperty (Subclasses may omit the parent constructor.)
        if (!isset($this->cases)) {
            throw new LogicException(static::class . ' must call parent::__construct() with native enum cases');
        }

        return $this->cases;
    }

    /** Returns the comparison policy; it does not change the iteration order. */
    final public function order(): CompositeOrder {
        $this->unwrap();

        return $this->order;
    }

    /** Returns the number of retained occurrences, including duplicates. */
    final public function count(): int {
        return count($this->unwrap());
    }

    /** @return ArrayIterator<int, UnitEnum> */
    final public function getIterator(): ArrayIterator {
        return new ArrayIterator($this->unwrap());
    }

    /** @throws OutOfBoundsException If the zero-based index does not exist. */
    final public function at(int $index): UnitEnum {
        $cases = $this->unwrap();

        return $cases[$index] ?? throw new OutOfBoundsException('No native enum case at index ' . $index);
    }

    /** Checks whether the exact native case occurs at least once. */
    final public function has(UnitEnum $case): bool {
        return in_array($case, $this->unwrap(), true);
    }

    /** Checks that every requested occurrence exists; repeated targets require repeated cases. */
    final public function hasAll(UnitEnum ...$cases): bool {
        $available = self::frequencies($this->unwrap());

        foreach (self::frequencies($cases) as $id => $count) {
            if (($available[$id] ?? 0) < $count) {
                return false;
            }
        }

        return true;
    }

    /** Checks that at least one requested native case exists. No targets returns false. */
    final public function hasAny(UnitEnum ...$cases): bool {
        $retained = $this->unwrap();

        foreach ($cases as $case) {
            if (in_array($case, $retained, true)) {
                return true;
            }
        }

        return false;
    }

    /** Compares the retained sequence, including order and multiplicity, independently of policy. */
    final public function equalsExactly(self $other): bool {
        return $this->unwrap() === $other->unwrap();
    }

    /** Compares the retained case multiplicities, ignoring order and comparison policy. */
    final public function equalsIgnoringOrder(self $other): bool {
        // Integer identity keys and integer counts; map insertion order is irrelevant.
        return self::frequencies($this->unwrap()) == self::frequencies($other->unwrap());
    }

    /**
     * Compares composites with the same order policy according to that policy.
     * Different order policies are unequal; construction history, subclass and extra state are ignored.
     */
    final public function equals(self $other): bool {
        $order = $this->order();

        if ($order !== $other->order()) {
            return false;
        }

        return match ($order) {
            CompositeOrder::Sensitive   => $this->equalsExactly($other),
            CompositeOrder::Insensitive => $this->equalsIgnoringOrder($other),
        };
    }

    /**
     * Enum cases are singleton objects. Their object IDs are unique while the input cases are alive.
     *
     * @param array<array-key, UnitEnum> $cases
     * @return array<int, positive-int>
     */
    private static function frequencies(array $cases): array {
        $counts = [];

        foreach ($cases as $case) {
            $id = spl_object_id($case);
            $counts[$id] = ($counts[$id] ?? 0) + 1;
        }

        return $counts;
    }
}
