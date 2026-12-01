<?php

declare(strict_types=1);

namespace Notonza\PhpEnumEx\NativeExtension;

use Notonza\PhpEnumEx\Internal\CaseFormatter;
use LogicException;
use UnitEnum;

/**
 * Adds behavior to a native enum case through composition.
 *
 * @template TCase of UnitEnum
 */
abstract readonly class EnumExtension {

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
