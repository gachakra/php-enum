<?php

declare(strict_types=1);

namespace Gachakra\PhpEnum;

use UnitEnum;

/**
 * @template TCase of UnitEnum
 */
abstract readonly class EnumExtension {

    /** @param TCase $case */
    final protected function __construct(private UnitEnum $case) {
    }

    /** @return TCase */
    final public function unwrap(): UnitEnum {
        return $this->case;
    }

    final public function name(): string {
        return $this->case->name;
    }
}
