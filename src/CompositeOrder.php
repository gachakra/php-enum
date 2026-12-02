<?php

declare(strict_types=1);

namespace Notonza\PhpEnumEx;

/** Determines whether order matters in policy-based composite equality. */
enum CompositeOrder {
    case Sensitive;
    case Insensitive;
}
