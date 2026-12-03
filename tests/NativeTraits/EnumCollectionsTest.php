<?php

// Deliberately weak typing: fromValue() must still avoid implicit coercion.

namespace Tests\NativeTraits;

use Closure;
use Notonza\PhpEnumEx\EnumTraits\EnumCollections;
use Notonza\PhpEnumEx\EnumTraits\EnumMethods;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TypeError;
use ValueError;

enum PureStatus {
    use EnumCollections;
    use EnumMethods;

    case Pending;
    case Paid;
    case Shipped;
}

enum NumericStatus: int {
    use EnumCollections;
    use EnumMethods;

    case Zero = 0;
    case One  = 1;
    case Two  = 2;
}

enum StringStatus: string {
    use EnumCollections;
    use EnumMethods;

    case Zero  = '0';
    case Empty = '';
}

enum EmptyEnum {
    use EnumCollections;
}

enum EmptyBackedEnum: int {
    use EnumCollections;
}

// Application-defined methods must not replace the library's matching logic.
enum EnumWithOwnCollectionPredicate {
    use EnumCollections;

    case Pending;
    case Paid;

    private static function collectionPredicate(): Closure {
        return static fn (): bool => false;
    }
}

trait ApplicationCollectionPredicate {
    private static function collectionPredicate(): Closure {
        return static fn (): bool => false;
    }
}

enum EnumWithTraitCollectionPredicate: string {
    use EnumCollections;
    use ApplicationCollectionPredicate;

    case Pending = 'pending';
    case Paid    = 'paid';
}

enum EnumWithOwnLookup: int {
    use EnumCollections;

    case Pending = 0;
    case Paid    = 1;

    public static function tryFromValue(mixed $value): ?self {
        return self::Paid;
    }

    public static function tryFromName(mixed $name): ?self {
        return self::Paid;
    }

    public static function fromName(mixed $name): self {
        return self::Paid;
    }
}

enum EnumWithOwnTryLookup: int {
    use EnumCollections;

    case Pending = 0;
    case Paid    = 1;

    public static function tryFromName(mixed $name): ?self {
        return self::Paid;
    }
}

enum EnumWithOwnComparison {
    use EnumMethods;

    case North;
    case South;

    public function is(\UnitEnum $other): bool {
        return $other instanceof self;
    }
}

enum EnumWithOwnElements {
    use EnumCollections;

    case Pending;
    case Paid;

    public static function nameToCase(): array {
        return ['Paid' => self::Paid];
    }
}

enum EnumWithOwnIteration {
    use EnumCollections;

    case Pending;
    case Paid;

    public static function iterate(): \Generator {
        yield 'Paid' => self::Paid;
    }
}

final class EnumCollectionsTest extends TestCase {

    public function testApplicationComparisonDoesNotChangeLibraryIsNot(): void {
        $this->assertTrue(EnumWithOwnComparison::North->is(EnumWithOwnComparison::South));
        $this->assertTrue(EnumWithOwnComparison::North->isNot(EnumWithOwnComparison::South));
        $this->assertFalse(EnumWithOwnComparison::North->isNot(EnumWithOwnComparison::North));
        $this->assertTrue(EnumWithOwnComparison::North->isNot(PureStatus::Pending));
    }

    public function testCollectionMethodsDoNotDelegateToApplicationOverrides(): void {
        $this->assertSame(['Paid' => EnumWithOwnElements::Paid], EnumWithOwnElements::nameToCase());
        $this->assertSame(['Pending' => 'Pending', 'Paid' => 'Paid'], EnumWithOwnElements::nameToValue());
        $this->assertSame(['Pending' => 'Pending', 'Paid' => 'Paid'], EnumWithOwnElements::valueToName());
        $this->assertSame(['Paid' => EnumWithOwnIteration::Paid], iterator_to_array(EnumWithOwnIteration::iterate()));
        $this->assertSame([
            'Pending' => EnumWithOwnElements::Pending,
            'Paid' => EnumWithOwnElements::Paid,
        ], iterator_to_array(EnumWithOwnElements::iterate()));

        foreach ([EnumWithOwnElements::class, EnumWithOwnIteration::class] as $enum) {
            $all = ['Pending' => $enum::Pending, 'Paid' => $enum::Paid];
            $this->assertSame(['Pending', 'Paid'], $enum::names());
            foreach ([[], [$enum::Pending], static fn (): bool => true, static fn (): bool => false] as $condition) {
                $expected = array_filter($all, $condition instanceof Closure
                    ? $condition
                    : static fn ($case): bool => in_array($case, $condition, true));
                $remaining = array_diff_key($all, $expected);
                $this->assertSame($expected, $enum::filter($condition));
                $this->assertSame($remaining, $enum::reject($condition));
                $this->assertSame($expected, iterator_to_array($enum::iterateFilter($condition)));
                $this->assertSame($remaining, iterator_to_array($enum::iterateReject($condition)));
            }
        }
    }


    public function testApplicationLookupMethodsDoNotReplaceLibraryLookup(): void {
        $this->assertSame(EnumWithOwnLookup::Pending, EnumWithOwnLookup::of('Pending'));
        $this->assertSame(EnumWithOwnLookup::Pending, EnumWithOwnLookup::fromValue(0));
        $this->assertSame(EnumWithOwnTryLookup::Pending, EnumWithOwnTryLookup::fromName('Pending'));
        $this->assertFalse(EnumWithOwnLookup::has('missing'));
        $this->assertFalse(EnumWithOwnLookup::hasValue(false));

        $this->expectException(ValueError::class);
        EnumWithOwnLookup::of('missing');
    }

    public function testCustomLookupCannotBypassStrictValueTypes(): void {
        $this->expectException(TypeError::class);
        EnumWithOwnLookup::fromValue(false);
    }

    public function testCustomTryNameCannotBypassMissingName(): void {
        $this->expectException(ValueError::class);
        EnumWithOwnTryLookup::fromName('missing');
    }

    #[DataProvider('invalidNameInputs')]
    public function testStrictNameInput(string $method, mixed $name): void {
        $this->assertFalse(PureStatus::has($name));
        $this->expectException(TypeError::class);
        PureStatus::$method($name);
    }

    public static function invalidNameInputs(): iterable {
        foreach (['of', 'fromName', 'tryFromName'] as $method) {
            foreach ([0, false, null, [], new class {
                public function __toString(): string {
                    return 'Paid';
                }
            }] as $name) {
                yield [$method, $name];
            }
        }
    }


    public function testPureCollections(): void {
        $expected = [
            'Pending' => PureStatus::Pending,
            'Paid' => PureStatus::Paid,
            'Shipped' => PureStatus::Shipped,
        ];

        $this->assertSame($expected, PureStatus::nameToCase());
        $this->assertSame(['Pending' => 'Pending', 'Paid' => 'Paid', 'Shipped' => 'Shipped'], PureStatus::nameToValue());
        $this->assertSame(PureStatus::nameToValue(), PureStatus::valueToName());
        $this->assertSame(['Zero' => '0', 'Empty' => ''], StringStatus::nameToValue());
        $this->assertSame([0 => 'Zero', '' => 'Empty'], StringStatus::valueToName());
        $this->assertSame(['Zero' => 0, 'One' => 1, 'Two' => 2], NumericStatus::nameToValue());
        $this->assertSame([0 => 'Zero', 1 => 'One', 2 => 'Two'], NumericStatus::valueToName());
        $this->assertSame(array_keys($expected), PureStatus::names());
        $this->assertSame(3, PureStatus::count());
        $this->assertSame(PureStatus::Paid, PureStatus::of('Paid'));
        $this->assertTrue(PureStatus::has('Paid'));
        $this->assertFalse(PureStatus::has('paid'));
        $this->assertContains(PureStatus::random(), PureStatus::cases());
        $this->assertSame($expected, iterator_to_array(PureStatus::iterate()));
        $this->assertSame(['Paid' => PureStatus::Paid], PureStatus::filter(
            static fn (PureStatus $case): bool => $case === PureStatus::Paid,
        ));
        $this->assertSame([
            'Pending' => PureStatus::Pending,
            'Shipped' => PureStatus::Shipped,
        ], PureStatus::filter([PureStatus::Shipped, PureStatus::Pending, PureStatus::Pending]));
        $this->assertSame(['Paid' => PureStatus::Paid], PureStatus::filter(['Paid', NumericStatus::One]));
        $this->assertSame(['Paid' => PureStatus::Paid], PureStatus::only(['Paid', NumericStatus::One]));
        $this->assertSame([], PureStatus::filter([]));
        $this->assertSame([], PureStatus::only([]));
        $this->assertSame(['Pending', 'Paid', 'Shipped'], PureStatus::values());
        $this->assertSame($expected, PureStatus::valueToCase());
        $this->assertSame(PureStatus::Paid, PureStatus::fromValue('Paid'));
        $this->assertSame(PureStatus::Paid, PureStatus::fromName('Paid'));
        $this->assertSame(PureStatus::Paid, PureStatus::tryFromName('Paid'));
        $this->assertSame(PureStatus::Paid, PureStatus::tryFromValue('Paid'));
        $this->assertNull(PureStatus::tryFromName('paid'));
        $this->assertNull(PureStatus::tryFromValue('paid'));
        $this->assertTrue(PureStatus::hasValue('Paid'));
        $this->assertSame('Paid', PureStatus::Paid->value());
        $this->assertSame(['Paid' => PureStatus::Paid], PureStatus::filter([\Notonza\PhpEnumEx\Extension\Case\EnumCase::of(PureStatus::Paid)]));
        $this->assertSame(['Paid' => PureStatus::Paid], PureStatus::only([\Notonza\PhpEnumEx\Extension\Case\EnumCase::of(PureStatus::Paid)]));
    }

    public function testSelectionAndExclusionShareStrictMatching(): void {
        $cases = [
            [PureStatus::class, [PureStatus::Shipped, PureStatus::Pending, PureStatus::Pending, NumericStatus::One], ['Pending' => PureStatus::Pending, 'Shipped' => PureStatus::Shipped], ['Paid' => PureStatus::Paid]],
            [NumericStatus::class, [NumericStatus::Two, 0, '1'], ['Zero' => NumericStatus::Zero, 'Two' => NumericStatus::Two], ['One' => NumericStatus::One]],
            [StringStatus::class, [0, '0', NumericStatus::Zero], ['Zero' => StringStatus::Zero], ['Empty' => StringStatus::Empty]],
        ];

        foreach ($cases as [$enum, $condition, $selected, $remaining]) {
            $this->assertSame($selected, $enum::filter($condition));
            $this->assertSame($remaining, $enum::reject($condition));
            $this->assertSame($selected, iterator_to_array($enum::iterateFilter($condition)));
            $this->assertSame($remaining, iterator_to_array($enum::iterateReject($condition)));

            foreach ([[], [new \stdClass(), 'unknown', null]] as $nonMatches) {
                $this->assertSame([], $enum::filter($nonMatches));
                $this->assertSame([], $enum::only($nonMatches));
                $this->assertSame($enum::nameToCase(), $enum::reject($nonMatches));
                $this->assertSame($enum::nameToCase(), $enum::except($nonMatches));
                $this->assertSame([], iterator_to_array($enum::iterateFilter($nonMatches)));
                $this->assertSame([], iterator_to_array($enum::iterateOnly($nonMatches)));
                $this->assertSame($enum::nameToCase(), iterator_to_array($enum::iterateReject($nonMatches)));
                $this->assertSame($enum::nameToCase(), iterator_to_array($enum::iterateExcept($nonMatches)));
            }

            $this->assertSame($enum::nameToCase(), $enum::filter($enum::cases()));
            $this->assertSame($enum::nameToCase(), $enum::only($enum::cases()));
            $this->assertSame([], $enum::reject($enum::cases()));
            $this->assertSame([], $enum::except($enum::cases()));
            $this->assertSame($enum::nameToCase(), iterator_to_array($enum::iterateFilter($enum::cases())));
            $this->assertSame($enum::nameToCase(), iterator_to_array($enum::iterateOnly($enum::cases())));
            $this->assertSame([], iterator_to_array($enum::iterateReject($enum::cases())));
            $this->assertSame([], iterator_to_array($enum::iterateExcept($enum::cases())));
        }
    }

    public function testApplicationMethodsDoNotReplaceCollectionMatching(): void {
        foreach ([EnumWithOwnCollectionPredicate::class, EnumWithTraitCollectionPredicate::class] as $enum) {
            $selected = ['Paid' => $enum::Paid];
            $remaining = ['Pending' => $enum::Pending];

            foreach ([[$enum::Paid], static fn ($case): bool => $case === $enum::Paid] as $condition) {
                $this->assertSame($selected, $enum::filter(selector: $condition));
                $this->assertSame($remaining, $enum::reject($condition));
                $this->assertSame($selected, iterator_to_array($enum::iterateFilter($condition)));
                $this->assertSame($remaining, iterator_to_array($enum::iterateReject(selector: $condition)));
                if (is_array($condition)) {
                    $this->assertSame($selected, $enum::only(targets: $condition));
                    $this->assertSame($remaining, $enum::except(targets: $condition));
                    $this->assertSame($selected, iterator_to_array($enum::iterateOnly(targets: $condition)));
                    $this->assertSame($remaining, iterator_to_array($enum::iterateExcept(targets: $condition)));
                }
            }
        }
    }

    public function testNumericCollectionsDoNotCoerceNonMatchingCandidates(): void {
        $all = NumericStatus::nameToCase();

        foreach ([[false], [0.0], ['0'], [StringStatus::Zero]] as $condition) {
            $this->assertSame([], NumericStatus::filter($condition));
            $this->assertSame($all, NumericStatus::reject($condition));
            $this->assertSame([], iterator_to_array(NumericStatus::iterateFilter($condition)));
            $this->assertSame($all, iterator_to_array(NumericStatus::iterateReject($condition)));
        }
    }

    public function testClosureSelectionAndExclusion(): void {
        $predicate = static fn (PureStatus $case): bool => $case === PureStatus::Paid;
        $selected = ['Paid' => PureStatus::Paid];
        $remaining = ['Pending' => PureStatus::Pending, 'Shipped' => PureStatus::Shipped];

        $this->assertSame($selected, PureStatus::filter($predicate));
        $this->assertSame($remaining, PureStatus::reject($predicate));
        $this->assertSame($selected, iterator_to_array(PureStatus::iterateFilter($predicate)));
        $this->assertSame($remaining, iterator_to_array(PureStatus::iterateReject($predicate)));
    }

    public function testIterateFilterEvaluatesOnlyAsFarAsTheNextMatch(): void {
        $visited = [];
        $filtered = PureStatus::iterateFilter(static function (PureStatus $case) use (&$visited): bool {
            $visited[] = $case;

            return $case !== PureStatus::Pending;
        });

        $this->assertSame([], $visited);
        $filtered->rewind();
        $this->assertSame([PureStatus::Pending, PureStatus::Paid], $visited);
        $this->assertSame('Paid', $filtered->key());
        $filtered->next();
        $this->assertSame(PureStatus::cases(), $visited);
        $this->assertSame('Shipped', $filtered->key());
        $filtered->next();
        $this->assertFalse($filtered->valid());
    }

    public function testIterationIsLazyAndPreservesKeys(): void {
        $calls = 0;
        $iterated = PureStatus::iterateReject(static function (PureStatus $case) use (&$calls): bool {
            ++$calls;

            return $case === PureStatus::Paid;
        });

        $this->assertSame(0, $calls);
        $this->assertSame(PureStatus::Pending, $iterated->current());
        $this->assertSame(1, $calls);
        $this->assertSame([
            'Pending' => PureStatus::Pending,
            'Shipped' => PureStatus::Shipped,
        ], iterator_to_array($iterated));
        $this->assertSame(3, $calls);
        $this->assertSame([], iterator_to_array(PureStatus::iterateReject(static fn (): bool => true)));
    }

    public function testBackedCollectionsUseStrictValues(): void {
        $this->assertSame([0, 1, 2], NumericStatus::values());
        $this->assertSame(0, NumericStatus::Zero->value());
        $this->assertNull(NumericStatus::tryFromValue('0'));
        $this->assertSame(NumericStatus::Zero, NumericStatus::tryFromValue(0));
        $this->assertNull(StringStatus::tryFromValue(0));
        $this->assertSame(StringStatus::Zero, StringStatus::tryFromValue('0'));
        $this->assertSame([0 => NumericStatus::Zero, 1 => NumericStatus::One, 2 => NumericStatus::Two], NumericStatus::valueToCase());
        $this->assertSame(NumericStatus::Zero, NumericStatus::fromValue(0));
        $this->assertTrue(NumericStatus::hasValue(0));
        $this->assertFalse(NumericStatus::hasValue('0'));
        $this->assertFalse(NumericStatus::hasValue(false));
        $this->assertSame([], NumericStatus::filter(['0', StringStatus::Zero]));
        $this->assertSame([], NumericStatus::only(['0', StringStatus::Zero]));
        $this->assertSame(['Zero' => NumericStatus::Zero, 'Two' => NumericStatus::Two], NumericStatus::filter([NumericStatus::Two, 0]));
        $this->assertSame(['Zero' => NumericStatus::Zero, 'Two' => NumericStatus::Two], NumericStatus::only([NumericStatus::Two, 0]));
        $this->assertSame(['0', ''], StringStatus::values());
        $this->assertSame(StringStatus::Zero, StringStatus::fromValue('0'));
        $this->assertSame(StringStatus::Empty, StringStatus::fromValue(''));
        $this->assertSame([0 => StringStatus::Zero, '' => StringStatus::Empty], StringStatus::valueToCase());
        $this->assertFalse(StringStatus::hasValue(0));
    }

    public function testUnknownName(): void {
        $this->expectException(ValueError::class);

        PureStatus::of('paid');
    }

    public function testNumericStringIsNotAnIntegerBackingValue(): void {
        $this->expectException(ValueError::class);

        NumericStatus::fromValue('0');
    }

    public function testIntegerIsNotAStringBackingValue(): void {
        $this->expectException(ValueError::class);

        StringStatus::fromValue(0);
    }

    #[DataProvider('invalidBackingValues')]
    public function testUnsupportedValueTypes(mixed $value): void {
        $this->assertFalse(NumericStatus::hasValue($value));
        $this->expectException(TypeError::class);

        NumericStatus::fromValue($value);
    }

    public static function invalidBackingValues(): iterable {
        yield [false];
        yield [0.0];
        yield [null];
        yield [[]];
        yield [new \stdClass()];
        yield [new class {
            public function __toString(): string {
                return '0';
            }
        }];
    }

    public function testStringableIsNotCoercedToStringBackingValue(): void {
        $this->expectException(TypeError::class);

        StringStatus::fromValue(new class {
            public function __toString(): string {
                return '0';
            }
        });
    }

    public function testDebugAndComparison(): void {
        $this->assertTrue(PureStatus::Paid->is(PureStatus::Paid));
        $this->assertTrue(PureStatus::Paid->isNot(PureStatus::Pending));
        $this->assertFalse(NumericStatus::Zero->is(StringStatus::Zero));
        $this->assertSame(PureStatus::class . '::Paid', PureStatus::Paid->qualifiedName());
        $this->assertSame(PureStatus::class . '::Paid', PureStatus::Paid->qualifiedInfo());
        $this->assertSame([
            PureStatus::class . '::Pending',
            PureStatus::class . '::Paid',
            PureStatus::class . '::Shipped',
        ], PureStatus::listQualifiedInfo());
        $this->assertSame([
            PureStatus::class . '::Pending',
            PureStatus::class . '::Paid',
            PureStatus::class . '::Shipped',
        ], PureStatus::qualifiedNames());
        $this->assertSame([
            StringStatus::class . '::Zero',
            StringStatus::class . '::Empty',
        ], StringStatus::qualifiedNames());
        $this->assertSame([
            StringStatus::class . "::Zero / '0'",
            StringStatus::class . "::Empty / ''",
        ], StringStatus::listQualifiedInfo(' / '));
        $this->assertSame(NumericStatus::class . '::Zero => 0', NumericStatus::Zero->qualifiedInfo());
    }

    public function testUnknownIntegerBackingValue(): void {
        $this->assertFalse(NumericStatus::hasValue(123));
        $this->expectException(ValueError::class);

        NumericStatus::fromValue(123);
    }

    public function testEmptyBackedEnumCollections(): void {
        $this->assertSame([], EmptyBackedEnum::values());
        $this->assertSame([], EmptyBackedEnum::valueToCase());
        $this->assertFalse(EmptyBackedEnum::hasValue(0));
        $this->expectException(ValueError::class);

        EmptyBackedEnum::fromValue(0);
    }

    public function testEmptyEnumCollections(): void {
        $this->assertSame([], EmptyEnum::nameToCase());
        $this->assertSame([], EmptyEnum::nameToValue());
        $this->assertSame([], EmptyEnum::valueToCase());
        $this->assertSame([], EmptyEnum::valueToName());
        $this->assertSame([], EmptyEnum::qualifiedNames());
        $this->assertSame([], EmptyEnum::names());
        $this->assertSame(0, EmptyEnum::count());
        $this->assertFalse(EmptyEnum::has('Unknown'));
        $this->assertSame([], iterator_to_array(EmptyEnum::iterate()));
        foreach ([EmptyEnum::class, EmptyBackedEnum::class] as $enum) {
            $calls = 0;
            $predicate = static function () use (&$calls): bool {
                ++$calls;
                return true;
            };
            foreach ([[], $predicate] as $condition) {
                $this->assertSame([], $enum::filter($condition));
                $this->assertSame([], $enum::reject($condition));
                $this->assertSame([], iterator_to_array($enum::iterateFilter($condition)));
                $this->assertSame([], iterator_to_array($enum::iterateReject($condition)));
            }
            $this->assertSame(0, $calls);
        }
        $this->assertSame([], EmptyEnum::listQualifiedInfo());
        $this->expectException(ValueError::class);

        EmptyEnum::random();
    }
}
