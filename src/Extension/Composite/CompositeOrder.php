<?php

declare(strict_types=1);

namespace Notonza\PhpEnumEx\Extension\Composite;

/** Determines whether order matters in policy-based composite equality. */
enum CompositeOrder {
    case Sensitive;
    case Insensitive;
}
