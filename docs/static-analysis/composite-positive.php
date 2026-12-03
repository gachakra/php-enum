<?php

declare(strict_types=1);

namespace EnumExStaticAnalysisComposite;

use Notonza\PhpEnumEx\CompositeDuplicates;
use Notonza\PhpEnumEx\CompositeOrder;
use Notonza\PhpEnumEx\EnumComposite;
use function PHPStan\Testing\assertType;

enum Status {
    case Paid;
}

enum Role {
    case Admin;
}

final readonly class Policy extends EnumComposite {

    public function __construct(
        public Status $status,
        public Role   $role,
    ) {
        parent::__construct(
            CompositeOrder::Insensitive,
            CompositeDuplicates::Reject,
            $status,
            $role,
        );
    }
}

$standard = EnumComposite::of(Status::Paid, Role::Admin);
$builder = EnumComposite::as(CompositeOrder::Insensitive);
$custom = new Policy(Status::Paid, Role::Admin);

assertType('Notonza\PhpEnumEx\EnumComposite', $standard);
assertType('Notonza\PhpEnumEx\EnumCompositeBuilder', $builder);
assertType('Notonza\PhpEnumEx\EnumComposite', $builder->of(Status::Paid, Role::Admin));
assertType('Notonza\PhpEnumEx\EnumComposite', Policy::of(Status::Paid, Role::Admin));
assertType('Notonza\PhpEnumEx\EnumComposite', Policy::as()->of(Status::Paid, Role::Admin));

assertType('list<UnitEnum>', $standard->unwrap());
assertType('UnitEnum', $standard->at(0));
assertType('ArrayIterator<int, UnitEnum>', $standard->getIterator());
assertType('Notonza\PhpEnumEx\CompositeOrder', $standard->order());

foreach ($standard as $index => $case) {
    assertType('int', $index);
    assertType('UnitEnum', $case);
}

assertType('EnumExStaticAnalysisComposite\Status', $custom->status);
assertType('EnumExStaticAnalysisComposite\Role', $custom->role);
assertType('bool', $custom->equals($standard));
