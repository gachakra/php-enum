<?php

declare(strict_types=1);

namespace Notonza\PhpEnumEx\NativeCollection;

use BackedEnum;
use Closure;
use InvalidArgumentException;
use Notonza\PhpEnumEx\NativeExtension\BackedEnumCase;

/**
 * @template TCase of BackedEnum
 * @template TElement of BackedEnumCase
 * @extends EnumCollection<TCase, TElement>
 */
readonly class BackedEnumCollection extends EnumCollection {

    /**
     * @param class-string<TCase> $enumClass
     * @param (Closure(TCase): TElement)|null $factory
     */
    public function __construct(string $enumClass, ?Closure $factory = null) {
        parent::__construct($enumClass, $factory);
        if (!is_a($enumClass, BackedEnum::class, true)) {
            throw new InvalidArgumentException('BackedEnumCollection requires a backed enum');
        }
    }
}
