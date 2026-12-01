<?php

declare(strict_types=1);

namespace Tests\ClassBased\BasicMethods;

use Notonza\PhpEnumEx\ClassBased\Enum;
use PHPUnit\Framework\TestCase;

class FilterTest extends TestCase {

    public function testFilterWithClosurePreservesNames(): void {
        $element = EnumWithPublicConstructor::ELEMENT2();

        $filtered = EnumWithPublicConstructor::filter(
            fn (EnumWithPublicConstructor $candidate): bool => $candidate->equals($element),
        );

        $this->assertSame(['ELEMENT2' => $element], $filtered);
    }

    public function testFilterWithValuesAndEquivalentElementsPreservesOrder(): void {
        $filtered = EnumWithPublicConstructor::filter([
            new EnumWithPublicConstructor('element2'),
            'element1',
            EnumWithProtectedConstructor::ELEMENT1(),
        ]);

        $this->assertSame(EnumWithPublicConstructor::elements(), $filtered);
        $this->assertSame([], EnumWithPublicConstructor::filter([EnumWithProtectedConstructor::ELEMENT1()]));
    }

    public function testFilterComparesRawValuesStrictlyAndAcceptsNull(): void {
        $example = new class(0) extends Enum {
            public const ZERO = 0;
            public const NONE = null;

            public function __construct(?int $value) {
                parent::__construct($value);
            }
        };

        $this->assertSame([], $example::filter([false, '0', 0.0]));
        $this->assertSame(['NONE' => $example::fromValue(null)], $example::filter([null]));
    }
}
