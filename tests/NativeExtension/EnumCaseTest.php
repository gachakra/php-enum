<?php

declare(strict_types=1);

namespace Tests\NativeExtension;

use Notonza\PhpEnumEx\EnumCase;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

enum PureStatus {
    case Pending;
    case Paid;
}

enum BackedStatus: string {
    case Pending = 'pending';
    case Paid    = 'paid';
}

enum OtherStatus: string {
    case Paid = 'paid';
}

/** @extends EnumCase<PureStatus> */
final readonly class StatusPresentation extends EnumCase {

    public function __construct(PureStatus $case, public string $locale) {
        parent::__construct($case);
    }
}

/** @extends EnumCase<PureStatus> */
final readonly class StatusPolicy extends EnumCase {

    public static function from(PureStatus $case): self {
        return new self($case);
    }
}

/** @extends EnumCase<BackedStatus> */
final readonly class StatusFormatter extends EnumCase {

    public static function from(BackedStatus $case): self {
        return new self($case);
    }
}

final class EnumCaseTest extends TestCase {

    public function testPureCaseAndContext(): void {
        $ja = new StatusPresentation(PureStatus::Paid, 'ja');
        $en = new StatusPresentation(PureStatus::Paid, 'en');

        $this->assertSame(PureStatus::Paid, $ja->unwrap());
        $this->assertSame('Paid', $ja->name());
        $this->assertSame('ja', $ja->locale);
        $this->assertNotSame($ja, $en);
        $this->assertTrue($ja->is($en));
        $this->assertTrue($ja->is(StatusPolicy::from(PureStatus::Paid)));
        $this->assertTrue($ja->is(PureStatus::Paid));
        $this->assertTrue($ja->isNot(PureStatus::Pending));
        $this->assertFalse($ja->is(BackedStatus::Paid));
        $this->assertSame(PureStatus::class . '::Paid', $ja->canonicalName());
        $this->assertSame(PureStatus::class . '::Paid', $ja->debugOutput(' / '));
    }

    public function testBackedCaseAndDebugOutput(): void {
        $status = StatusFormatter::from(BackedStatus::Paid);

        $this->assertSame(BackedStatus::Paid, $status->unwrap());
        $this->assertSame('paid', $status->value());
        $this->assertSame('paid', (string) $status);
        $this->assertSame(BackedStatus::class . "::Paid => 'paid'", $status->debugOutput());
        $this->assertSame(BackedStatus::class . "::Paid / 'paid'", $status->debugOutput(' / '));
        $this->assertTrue($status->isNot(OtherStatus::Paid));
    }

    public function testStandardFactoriesAndLogicalValues(): void {
        $pure = EnumCase::of(PureStatus::Paid);
        $backed = EnumCase::of(BackedStatus::Paid);

        $this->assertSame('Paid', $pure->value());
        $this->assertSame('Paid', (string) $pure);
        $this->assertSame('paid', $backed->value());
        $this->assertSame('paid', (string) $backed);
        $this->assertNotSame($pure, EnumCase::of(PureStatus::Paid));
        $this->assertTrue($pure->is(EnumCase::of(PureStatus::Paid)));
        $this->assertSame(EnumCase::class, StatusPresentation::of(PureStatus::Paid)::class);
    }

    #[DataProvider('caseAccessOperations')]
    public function testMissingParentConstructorFailsClearly(string $method, array $arguments): void {
        $broken = new readonly class extends EnumCase {
            public function __construct() {
            }
        };

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('must call parent::__construct()');

        $broken->$method(...$arguments);
    }

    public static function caseAccessOperations(): iterable {
        yield ['unwrap', []];
        yield ['name', []];
        yield ['value', []];
        yield ['__toString', []];
        yield ['is', [PureStatus::Paid]];
        yield ['isNot', [PureStatus::Paid]];
        yield ['canonicalName', []];
        yield ['debugOutput', []];
    }

    public function testComparisonRejectsUninitializedOtherExtension(): void {
        $broken = new readonly class extends EnumCase {
            public function __construct() {
            }
        };

        $this->expectException(LogicException::class);

        StatusPolicy::from(PureStatus::Paid)->is($broken);
    }

    public function testMissingBackedParentConstructorFailsClearly(): void {
        $broken = new readonly class extends EnumCase {
            public function __construct() {
            }
        };

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('must call parent::__construct()');

        $broken->value();
    }

    public function testIntegerBackingValue(): void {
        $status = new readonly class(\Tests\NativeExtension\NumericStatus::Zero) extends EnumCase {
            public function __construct(NumericStatus $case) {
                parent::__construct($case);
            }
        };

        $this->assertSame(0, $status->value());
        $this->assertSame('0', (string) $status);
        $this->assertSame(NumericStatus::class . '::Zero => 0', $status->debugOutput());
    }
}

enum NumericStatus: int {
    case Zero = 0;
}
