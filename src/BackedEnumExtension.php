<?php

declare(strict_types=1);

namespace Gachakra\PhpEnum;

use BackedEnum;

/**
 * @template TCase of BackedEnum
 * @extends EnumExtension<TCase>
 */
abstract readonly class BackedEnumExtension extends EnumExtension {

    /** @param TCase $case */
    protected function __construct(BackedEnum $case) {
        parent::__construct($case);
    }

    /** @return value-of<TCase> */
    final public function value(): int|string {
        return $this->unwrap()->value;
    }

    public function __toString(): string {
        return (string) $this->value();
    }
}
