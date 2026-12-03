<?php

declare(strict_types=1);

namespace EnumExStaticAnalysisCompositeNegative;

use Notonza\PhpEnumEx\Extension\Composite\EnumComposite;

enum Status {
    case Paid;
}

$composite = EnumComposite::of(Status::Paid);

// Expected: all four calls violate the declared argument types.
EnumComposite::of('Paid');
EnumComposite::as()->of('Paid');
$composite->has('Paid');
$composite->equals(Status::Paid);
