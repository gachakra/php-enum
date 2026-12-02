<?php

declare(strict_types=1);

namespace Notonza\PhpEnumEx\NativeExtension;

use BackedEnum;

/**
 * @template TCase of BackedEnum
 * @extends EnumCase<TCase>
 */
abstract readonly class BackedEnumCase extends EnumCase {

    /** @param TCase $case */
    public function __construct(BackedEnum $case) {
        parent::__construct($case);
    }

    final public function value(): int|string {
        return $this->unwrap()->value;
    }
}
