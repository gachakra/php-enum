<?php

declare(strict_types=1);

namespace Notonza\PhpEnumEx\Extension\Composite;

/** Determines how repeated native cases are handled during construction. */
enum CompositeDuplicates {
    case Preserve;
    case Remove;
    case Reject;
}
