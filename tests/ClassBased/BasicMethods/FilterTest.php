<?php

declare(strict_types=1);

namespace Tests\ClassBased\BasicMethods;

use Notonza\PhpEnumEx\ClassBased\Enum;
use PHPUnit\Framework\TestCase;

class FilterTest extends TestCase {

    public function testArrayTargetNamedArguments(): void {
        $element = EnumWithPublicConstructor::ELEMENT2();
        $selected = ['ELEMENT2' => $element];
        $remaining = ['ELEMENT1' => EnumWithPublicConstructor::ELEMENT1()];
        $this->assertSame($selected, EnumWithPublicConstructor::only(targets: [$element]));
        $this->assertSame($remaining, EnumWithPublicConstructor::except(targets: [$element]));
        $this->assertSame($selected, iterator_to_array(EnumWithPublicConstructor::iterateOnly(targets: [$element])));
        $this->assertSame($remaining, iterator_to_array(EnumWithPublicConstructor::iterateExcept(targets: [$element])));
    }

    public function testFilterWithClosurePreservesNames(): void {
        $element = EnumWithPublicConstructor::ELEMENT2();

        $filtered = EnumWithPublicConstructor::filter(
            selector: fn (EnumWithPublicConstructor $candidate): bool => $candidate->equals($element),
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
        $this->assertSame([], EnumWithPublicConstructor::only([EnumWithProtectedConstructor::ELEMENT1()]));
    }

    public function testSelectionAndExclusionShareStrictMatching(): void {
        $enum = EnumWithPublicConstructor::class;
        $first = ['ELEMENT1' => $enum::ELEMENT1()];
        $second = ['ELEMENT2' => $enum::ELEMENT2()];
        $all = $first + $second;

        $conditions = [
            [new EnumWithPublicConstructor('element2'), 'unknown', EnumWithProtectedConstructor::ELEMENT1()],
            ['element2'],
            static fn (EnumWithPublicConstructor $element): bool => $element->is($enum::ELEMENT2()),
        ];

        foreach ($conditions as $condition) {
            $this->assertSame($second, $enum::filter($condition));
            $this->assertSame($first, $enum::reject($condition));
            $this->assertSame($second, iterator_to_array($enum::iterateFilter($condition)));
            $this->assertSame($first, iterator_to_array($enum::iterateReject($condition)));
        }

        foreach ([[], ['unknown'], [EnumWithProtectedConstructor::ELEMENT1()]] as $condition) {
            $this->assertSame([], $enum::filter($condition));
            $this->assertSame($all, $enum::reject($condition));
            $this->assertSame([], iterator_to_array($enum::iterateFilter($condition)));
            $this->assertSame($all, iterator_to_array($enum::iterateReject($condition)));
        }

        $condition = [$enum::ELEMENT2(), 'element1', $enum::ELEMENT1()];
        $this->assertSame($all, $enum::filter($condition));
        $this->assertSame([], $enum::reject($condition));
        $this->assertSame($all, iterator_to_array($enum::iterateFilter($condition)));
        $this->assertSame([], iterator_to_array($enum::iterateReject($condition)));
    }

    public function testSelectionAndExclusionDistinguishBooleanAndFloatValues(): void {
        $boolean = new class(false) extends Enum {
            private const NO = false;
            private const YES = true;

            public function __construct(bool $value) {
                parent::__construct($value);
            }
        };
        $float = new class(0.0) extends Enum {
            private const ZERO = 0.0;
            private const HALF = 0.5;

            public function __construct(float $value) {
                parent::__construct($value);
            }
        };

        foreach ([[$boolean, [0, '0', 0.0], false], [$float, [0, '0', false], 0.0]] as [$example, $nonMatches, $value]) {
            $all = $example::elements();
            $this->assertSame([], $example::filter($nonMatches));
            $this->assertSame([], $example::only($nonMatches));
            $this->assertSame($all, $example::reject($nonMatches));
            $this->assertSame($all, $example::except($nonMatches));
            $this->assertSame([], iterator_to_array($example::iterateFilter($nonMatches)));
            $this->assertSame([], iterator_to_array($example::iterateOnly($nonMatches)));
            $this->assertSame($all, iterator_to_array($example::iterateReject($nonMatches)));
            $this->assertSame($all, iterator_to_array($example::iterateExcept($nonMatches)));

            $element = $example::fromValue($value);
            $selected = [$element->name() => $element];
            $remaining = array_diff_key($all, $selected);
            $this->assertSame($selected, $example::filter([$value]));
            $this->assertSame($selected, $example::only([$value]));
            $this->assertSame($remaining, $example::reject([$value]));
            $this->assertSame($remaining, $example::except([$value]));
            $this->assertSame($selected, iterator_to_array($example::iterateFilter([$value])));
            $this->assertSame($selected, iterator_to_array($example::iterateOnly([$value])));
            $this->assertSame($remaining, iterator_to_array($example::iterateReject([$value])));
            $this->assertSame($remaining, iterator_to_array($example::iterateExcept([$value])));
        }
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
        $this->assertSame([], $example::only([false, '0', 0.0]));
        $selected = ['NONE' => $example::fromValue(null)];
        $remaining = ['ZERO' => $example::fromValue(0)];
        $this->assertSame($selected, $example::filter([null]));
        $this->assertSame($selected, $example::only([null]));
        $this->assertSame($remaining, $example::reject([null, false, '0', 0.0]));
        $this->assertSame($remaining, $example::except([null, false, '0', 0.0]));
        $this->assertSame($selected, iterator_to_array($example::iterateFilter([null])));
        $this->assertSame($selected, iterator_to_array($example::iterateOnly([null])));
        $this->assertSame($remaining, iterator_to_array($example::iterateReject([null, false, '0', 0.0])));
        $this->assertSame($remaining, iterator_to_array($example::iterateExcept([null, false, '0', 0.0])));
    }
}
