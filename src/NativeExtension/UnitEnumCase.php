<?php

declare(strict_types=1);

namespace Notonza\PhpEnumEx\NativeExtension;

use BackedEnum;
use TypeError;
use UnitEnum;

/**
 * @template TCase of UnitEnum
 * @extends EnumCase<TCase>
 */
readonly class UnitEnumCase extends EnumCase {

    /** @param TCase $case */
    public function __construct(UnitEnum $case) {
        if ($case instanceof BackedEnum) {
            throw new TypeError('UnitEnumCase requires a pure enum case');
        }

        parent::__construct($case);
    }

    final public function value(): string {
        return $this->name();
    }
}
