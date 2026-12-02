<?php

declare(strict_types=1);

namespace Notonza\PhpEnumEx\NativeExtension;

use Notonza\PhpEnumEx\Internal\CaseFormatter;
use BackedEnum;
use LogicException;
use Stringable;
use UnitEnum;

/**
 * Adds behavior to a native enum case through composition.
 *
 * @template TCase of UnitEnum
 */
abstract readonly class EnumCase implements Stringable {

    /**
     * Constructs a standard wrapper, not an arbitrary subclass.
     * @template T of UnitEnum
     * @param T $case
     * @return (T is BackedEnum ? BackedEnumCase<T> : UnitEnumCase<T>)
     */
    final public static function of(UnitEnum $case): self {
        return $case instanceof BackedEnum
            ? new BackedEnumCase($case)
            : new UnitEnumCase($case);
    }

    abstract public function value(): int|string;

    public function __toString(): string {
        return (string) $this->value();
    }

    /** @param TCase $case */
    protected function __construct(private UnitEnum $case) {
    }

    /** @return TCase */
    final public function unwrap(): UnitEnum {
        // @phpstan-ignore isset.initializedProperty (Subclasses may omit the parent constructor.)
        if (!isset($this->case)) {
            throw new LogicException(static::class . ' must call parent::__construct() with a native enum case');
        }

        return $this->case;
    }

    final public function name(): string {
        return $this->unwrap()->name;
    }

    /**
     * Compares the wrapped case, ignoring wrapper class and additional state.
     *
     * @param UnitEnum|self<*> $other
     */
    final public function is(UnitEnum|self $other): bool {
        return $this->unwrap() === ($other instanceof self ? $other->unwrap() : $other);
    }

    /** @param UnitEnum|self<*> $other */
    final public function isNot(UnitEnum|self $other): bool {
        return !$this->is($other);
    }

    final public function canonicalName(): string {
        return CaseFormatter::canonicalName($this->unwrap());
    }

    final public function debugOutput(string $delimiter = ' => '): string {
        return CaseFormatter::debugOutput($this->unwrap(), $delimiter);
    }
}
