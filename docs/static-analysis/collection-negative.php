<?php

declare(strict_types=1);

namespace EnumExStaticAnalysisNegative;

use Notonza\PhpEnumEx\Extension\Case\EnumCase;
use Notonza\PhpEnumEx\Extension\Collection\EnumCollection;

enum Status {
    case Paid;
}

enum Other {
    case Unknown;
}

// Expected: static analysis rejects a factory wrapping a different enum.
EnumCollection::of(Status::class)->wrapCasesAs(static fn () => EnumCase::of(Other::Unknown));

// Expected: static analysis rejects a subclass omitting the required factory.
/** @extends EnumCollection<Status, EnumCase<Status>> */
final readonly class MissingFactory extends EnumCollection {
    public function __construct() {
        parent::__construct(Status::class);
    }
}
