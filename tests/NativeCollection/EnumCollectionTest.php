<?php

// Weak typing deliberately exercises strict value lookup.

namespace Tests\NativeCollection;

use InvalidArgumentException;
use LogicException;
use Notonza\PhpEnumEx\Extension\Case\EnumCase;
use Notonza\PhpEnumEx\Extension\Collection\EnumCollection;
use Notonza\PhpEnumEx\EnumTraits\EnumCollections;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TypeError;
use UnitEnum;
use ValueError;

enum PureStatus {
    use EnumCollections;

    case Pending;
    case Paid;
    case Shipped;
}

enum NumericStatus: int {
    use EnumCollections;

    case Zero = 0;
    case One  = 1;
}

enum StringStatus: string {
    use EnumCollections;

    case Zero        = '0';
    case Empty       = '';
    case LeadingZero = '00';
}

enum OtherStatus {
    case Paid;
}

// Deliberately invalid native declaration to test defensive map construction.
enum DuplicateValue: string {
    use EnumCollections;

    case First  = '0';
    case Second = '0';
}

enum EmptyEnum {
    use EnumCollections;
}

enum EmptyBackedEnum: int {
    use EnumCollections;
}

/** @extends EnumCase<PureStatus> */
final readonly class LocalizedStatus extends EnumCase {

    public function __construct(PureStatus $case, public string $locale) {
        parent::__construct($case);
    }

    public function __toString(): string {
        return $this->locale . ':' . $this->name();
    }
}

/** @extends EnumCollection<PureStatus, LocalizedStatus> */
final readonly class LocalizedCollection extends EnumCollection {

    public function __construct(string $locale) {
        parent::__construct(
            PureStatus::class,
            static fn (PureStatus $case) => new LocalizedStatus($case, $locale),
        );
    }
}

final class EnumCollectionTest extends TestCase {

    #[DataProvider('enumTypes')]
    public function testCollectionAndTraitParity(string $enum): void {
        $collection = EnumCollection::of($enum);

        $this->assertSame($enum::names(), $collection->names());
        $this->assertSame($enum::values(), $collection->values());
        $this->assertSame($enum::count(), count($collection));
        $this->assertSame($enum::cases() === [], $collection->isEmpty());
        $this->assertSame($enum::cases() !== [], $collection->isNotEmpty());
        $this->assertSame($enum::nameToCase(), $collection->nameToCase());
        $this->assertSame($enum::nameToCase(), $this->unwrap($collection->nameToElement()));
        $this->assertSame($enum::valueToCase(), $collection->valueToCase());
        $this->assertSame(array_combine($enum::names(), $enum::values()), $collection->nameToValue());
        $this->assertSame($enum::nameToValue(), $collection->nameToValue());
        $this->assertSame($enum::valueToName(), $collection->valueToName());
        $this->assertSame(array_map(static fn (UnitEnum $case): string => $case::class . '::' . $case->name, $enum::cases()), $collection->qualifiedNames());
        $this->assertSame($enum::qualifiedNames(), $collection->qualifiedNames());
        $this->assertSame($enum::nameToCase(), $this->unwrap(iterator_to_array($collection)));
        $this->assertSame($enum::valueToCase(), $this->unwrap($collection->valueToElement()));
        $this->assertSame($enum::listQualifiedInfo(), $collection->listQualifiedInfo());

        foreach ($enum::cases() as $case) {
            $value = EnumCase::of($case)->value();
            $this->assertSame($case, $collection->fromName($case->name)->unwrap());
            $this->assertSame($case, $collection->tryFromName($case->name)->unwrap());
            $this->assertSame($case, $collection->fromValue($value)->unwrap());
            $this->assertSame($case, $collection->tryFromValue($value)->unwrap());
            $this->assertTrue($collection->has($case->name));
            $this->assertTrue($collection->hasValue($value));
            foreach ([[$case], [$value], [EnumCase::of($case)]] as $condition) {
                $this->assertSame($enum::filter($condition), $this->unwrap($collection->filter($condition)));
                $this->assertSame($enum::reject($condition), $this->unwrap($collection->reject($condition)));
                $this->assertSame($enum::filter($condition), $this->unwrap(iterator_to_array($collection->iterateFilter($condition))));
                $this->assertSame($enum::reject($condition), $this->unwrap(iterator_to_array($collection->iterateReject($condition))));
            }
        }

        $this->assertNull($collection->tryFromName('unknown'));
        $this->assertNull($collection->tryFromValue('unknown'));
        $this->assertFalse($collection->has('unknown'));
        $this->assertFalse($collection->hasValue('unknown'));
        $this->assertSame([], $collection->filter([]));
        $this->assertSame([], $collection->only([]));
        $this->assertSame($enum::nameToCase(), $this->unwrap($collection->reject([])));
        $this->assertSame($enum::nameToCase(), $this->unwrap($collection->except([])));
    }

    public static function enumTypes(): iterable {
        yield [PureStatus::class];
        yield [NumericStatus::class];
        yield [StringStatus::class];
        yield [EmptyEnum::class];
        yield [EmptyBackedEnum::class];
    }

    private function unwrap(array $elements): array {
        return array_map(static fn (EnumCase $case): UnitEnum => $case->unwrap(), $elements);
    }

    public function testWrapCasesAsIsImmutableAndLazy(): void {
        $calls = 0;
        $base = EnumCollection::of(PureStatus::class);
        $ja = $base->wrapCasesAs(static function (PureStatus $case) use (&$calls): LocalizedStatus {
            ++$calls;
            return new LocalizedStatus($case, 'ja');
        });
        $en = $ja->wrapCasesAs(static fn (PureStatus $case) => new LocalizedStatus($case, 'en'));
        $standard = $en->wrapCasesAs(EnumCase::of(...));

        $this->assertNotSame($base, $ja);
        $this->assertNotSame($ja, $en);
        $this->assertSame(0, $calls);
        $this->assertSame($base->names(), $ja->names());
        $this->assertFalse($ja->isEmpty());
        $this->assertTrue($ja->isNotEmpty());
        $this->assertSame(0, $calls);
        $this->assertSame(EnumCase::class, $base->fromName('Paid')::class);
        $this->assertSame('en:Paid', (string) $en->fromName('Paid'));
        $this->assertSame(EnumCase::class, $standard->fromName('Paid')::class);
        $this->assertSame(0, $calls);
        $this->assertSame('ja:Paid', (string) $ja->fromName('Paid'));
        $this->assertSame(1, $calls);
        $this->assertSame(PureStatus::Paid, $ja->fromName('Paid')->unwrap());
        $this->assertSame(2, $calls);
        $this->assertSame(EnumCollection::class, (new LocalizedCollection('en'))->wrapCasesAs(EnumCase::of(...))::class);
    }

    public function testContextAndIdentity(): void {
        $ja = EnumCollection::of(PureStatus::class)->wrapCasesAs(static fn (PureStatus $case) => new LocalizedStatus($case, 'ja'));
        $en = new LocalizedCollection('en');

        $paid = $ja->fromName('Paid');
        $this->assertSame('ja:Paid', (string) $paid);
        $this->assertSame('en:Paid', (string) $en->fromValue('Paid'));
        $this->assertSame('Paid', $paid->value());
        $this->assertTrue($paid->is($en->fromValue('Paid')));
        $this->assertNotSame($paid, $ja->fromName('Paid'));
        $this->assertSame(['Paid'], array_keys($ja->filter(static fn (LocalizedStatus $case): bool => (string) $case === 'ja:Paid')));
        $this->assertSame(['Pending', 'Shipped'], array_keys($ja->reject([$en->fromName('Paid')])));
        $this->assertSame(['Pending', 'Shipped'], array_keys($ja->except([$en->fromName('Paid')])));
        $this->assertSame([], $ja->filter([OtherStatus::Paid, 'ja:Paid']));
        $this->assertSame([], $ja->only([OtherStatus::Paid, 'ja:Paid']));
        $this->assertSame(EnumCollection::class, LocalizedCollection::of(PureStatus::class)::class);
    }

    public function testLazyGenerationAndMetadata(): void {
        $generated = [];
        $visited = [];
        $collection = EnumCollection::of(PureStatus::class)->wrapCasesAs(static function (PureStatus $case) use (&$generated): EnumCase {
            $generated[] = $case;
            return EnumCase::of($case);
        });

        $collection->names();
        $collection->values();
        $collection->has('Paid');
        $collection->hasValue('Paid');
        $collection->nameToCase();
        $collection->valueToCase();
        $collection->nameToValue();
        $collection->valueToName();
        $collection->qualifiedNames();
        $collection->listQualifiedInfo();
        $this->assertNull($collection->tryFromValue('unknown'));
        $this->assertSame([], $generated);

        $iterator = $collection->iterateFilter(static function (EnumCase $case) use (&$visited): bool {
            $visited[] = $case->unwrap();
            return $case->isNot(PureStatus::Pending);
        });

        $this->assertSame([], $generated);
        $iterator->rewind();
        $this->assertSame('Paid', $iterator->key());
        $this->assertSame([PureStatus::Pending, PureStatus::Paid], $generated);
        $this->assertSame($generated, $visited);
        $iterator->next();
        $this->assertSame('Shipped', $iterator->key());
        $this->assertSame(PureStatus::cases(), $generated);
        $this->assertSame($generated, $visited);

        $generated = [];
        $iterator = $collection->iterateFilter(['Shipped']);
        $this->assertSame([], $generated);
        $this->assertSame(PureStatus::Shipped, $iterator->current()->unwrap());
        $this->assertSame([PureStatus::Shipped], $generated);
        $generated = [];
        $this->assertSame([], $collection->reject(PureStatus::cases()));
        $this->assertSame([], $collection->except(PureStatus::cases()));
        $this->assertSame([], $generated);
    }

    public function testSelectionApiPreservesKeysAndLazyFactoryEvaluation(): void {
        $generated = [];
        $collection = EnumCollection::of(PureStatus::class)->wrapCasesAs(
            static function (PureStatus $case) use (&$generated): EnumCase {
                $generated[] = $case;
                return EnumCase::of($case);
            },
        );
        $selected = $collection->iterateOnly(targets: [PureStatus::Paid, 'Paid', 'missing']);
        $this->assertSame([], $generated);
        $this->assertSame(['Paid' => PureStatus::Paid], $this->unwrap(iterator_to_array($selected)));
        $this->assertSame([PureStatus::Paid], $generated);
        $generated = [];
        $visited = [];
        $remaining = $collection->iterateReject(selector: static function (EnumCase $case) use (&$visited): bool {
            $visited[] = $case->unwrap();
            return $case->is(PureStatus::Paid);
        });
        $this->assertSame([], $visited);
        $this->assertSame([], $generated);
        $this->assertSame(PureStatus::Pending, $remaining->current()->unwrap());
        $this->assertSame([PureStatus::Pending], $generated);
        $this->assertSame($generated, $visited);
        $remaining->next();
        $this->assertSame(PureStatus::Shipped, $remaining->current()->unwrap());
        $this->assertSame(PureStatus::cases(), $generated);
        $this->assertSame($generated, $visited);
        $this->assertSame(['Paid' => PureStatus::Paid], $this->unwrap($collection->only(targets: ['Paid'])));
        $this->assertSame(['Pending', 'Shipped'], array_keys($collection->except(targets: ['Paid'])));
        $this->assertSame(['Pending', 'Shipped'], array_keys($collection->reject(selector: ['Paid'])));
    }

    public function testExplicitArrayOperationsRejectClosures(): void {
        $collection = EnumCollection::of(PureStatus::class);
        foreach ([$collection, PureStatus::class, \Tests\ClassBased\BasicMethods\EnumWithPublicConstructor::class] as $target) {
            foreach (['only', 'except', 'iterateOnly', 'iterateExcept'] as $method) {
                try {
                    is_object($target) ? $target->$method(static fn (): bool => true) : $target::$method(static fn (): bool => true);
                    $this->fail('Expected TypeError for ' . $method);
                } catch (TypeError) {
                    $this->addToAssertionCount(1);
                }
            }
        }
    }

    public function testInvalidFactoryResult(): void {
        $collection = EnumCollection::of(PureStatus::class)->wrapCasesAs(static fn () => EnumCase::of(OtherStatus::Paid));
        $this->expectException(LogicException::class);
        $collection->fromName('Paid');
    }

    public function testWrongCaseOfSameEnum(): void {
        $collection = EnumCollection::of(PureStatus::class)->wrapCasesAs(static fn () => EnumCase::of(PureStatus::Pending));
        $this->expectException(LogicException::class);
        $collection->fromName('Paid');
    }

    public function testFactoryCannotReturnRawCase(): void {
        $collection = EnumCollection::of(PureStatus::class)->wrapCasesAs(static fn (PureStatus $case) => $case);
        $this->expectException(TypeError::class);
        $collection->fromName('Paid');
    }

    public function testFactoryExceptionIsNotSwallowedByTryLookup(): void {
        $collection = EnumCollection::of(PureStatus::class)->wrapCasesAs(static fn () => throw new ValueError('factory failure'));
        $this->expectException(ValueError::class);
        $this->expectExceptionMessage('factory failure');
        $collection->tryFromValue('Paid');
    }

    public function testTryFromNamePropagatesFactoryException(): void {
        $collection = EnumCollection::of(PureStatus::class)->wrapCasesAs(static fn () => throw new ValueError('factory failure'));
        $this->expectException(ValueError::class);
        $this->expectExceptionMessage('factory failure');
        $collection->tryFromName('Paid');
    }

    #[DataProvider('invalidNameLookups')]
    public function testStrictNameLookup(string $method, mixed $name): void {
        $collection = EnumCollection::of(PureStatus::class);
        $this->assertFalse(PureStatus::has($name));
        $this->assertFalse($collection->has($name));

        $this->expectException(TypeError::class);
        $collection->$method($name);
    }

    public static function invalidNameLookups(): iterable {
        foreach (['fromName', 'tryFromName'] as $method) {
            foreach ([0, false, null, [], new class {
                public function __toString(): string {
                    return 'Paid';
                }
            }] as $name) {
                yield [$method, $name];
            }
        }
    }

    public function testDuplicateValueMapRejectsBeforeGeneratingWrappers(): void {
        $calls = 0;
        $collection = EnumCollection::of(DuplicateValue::class)->wrapCasesAs(static function (DuplicateValue $case) use (&$calls): EnumCase {
            ++$calls;
            return EnumCase::of($case);
        });

        try {
            $collection->valueToElement();
            $this->fail('Duplicate value map was accepted');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('Duplicate enum value key', $exception->getMessage());
            $this->assertSame(0, $calls);
        }

        $this->expectException(LogicException::class);
        DuplicateValue::valueToCase();
    }

    public function testMappingMetadataAndWrapperFactories(): void {
        $calls = 0;
        $collection = EnumCollection::of(StringStatus::class)->wrapCasesAs(
            static function (StringStatus $case) use (&$calls): EnumCase {
                ++$calls;
                return EnumCase::of($case);
            },
        );

        $this->assertSame(['Zero' => '0', 'Empty' => '', 'LeadingZero' => '00'], $collection->nameToValue());
        $this->assertSame([0 => 'Zero', '' => 'Empty', '00' => 'LeadingZero'], $collection->valueToName());
        $this->assertSame(StringStatus::Zero, $collection->nameToCase()['Zero']);
        $this->assertSame(StringStatus::Zero, $collection->valueToCase()[0]);
        $this->assertSame(0, $calls);

        $elements = $collection->nameToElement();
        $this->assertSame(3, $calls);
        $this->assertSame(StringStatus::Zero, $elements['Zero']->unwrap());
        $byValue = $collection->valueToElement();
        $this->assertSame(6, $calls);
        $this->assertSame(StringStatus::Zero, $byValue[0]->unwrap());
        $this->assertNotSame($elements['Zero'], $byValue[0]);
    }

    #[DataProvider('valueMapsWithDuplicateKeys')]
    public function testAllValueMapsRejectDuplicateKeys(string $method): void {
        $calls = 0;
        $collection = EnumCollection::of(DuplicateValue::class)->wrapCasesAs(
            static function (DuplicateValue $case) use (&$calls): EnumCase {
                ++$calls;
                return EnumCase::of($case);
            },
        );

        try {
            $collection->$method();
            $this->fail('Duplicate value map was accepted');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('Duplicate enum value key', $exception->getMessage());
        }
        $this->assertSame(0, $calls);
    }

    public static function valueMapsWithDuplicateKeys(): iterable {
        yield ['valueToCase'];
        yield ['valueToName'];
        yield ['valueToElement'];
    }

    public function testCustomCollectionRequiresExplicitFactory(): void {
        $this->expectException(\ArgumentCountError::class);

        new readonly class extends EnumCollection {
            public function __construct() {
                parent::__construct(PureStatus::class);
            }
        };
    }

    public function testInvalidClass(): void {
        $this->expectException(InvalidArgumentException::class);
        EnumCollection::of(\stdClass::class);
    }

    public function testStrictValueMatching(): void {
        $numeric = EnumCollection::of(NumericStatus::class);
        $string = EnumCollection::of(StringStatus::class);
        $this->assertNull($numeric->tryFromValue('0'));
        $this->assertNull($string->tryFromValue(0));
        foreach ([false, 0.0, '0', StringStatus::Zero] as $candidate) {
            $this->assertSame([], $numeric->filter([$candidate]));
            $this->assertSame([], $numeric->only([$candidate]));
        }
        $this->assertFalse($numeric->hasValue(false));
        $this->assertSame('00', $string->fromValue('00')->value());
        $this->expectException(TypeError::class);
        $numeric->tryFromValue(false);
    }

    public function testUnknownValueThrows(): void {
        $this->expectException(ValueError::class);
        EnumCollection::of(PureStatus::class)->fromValue('unknown');
    }

    public function testUnknownNameThrows(): void {
        $this->expectException(ValueError::class);
        EnumCollection::of(PureStatus::class)->fromName('unknown');
    }

    #[DataProvider('metadataOperations')]
    public function testMissingParentConstructor(string $method): void {
        $broken = new readonly class extends EnumCollection {
            public function __construct() {}
        };
        $this->expectException(LogicException::class);
        $broken->$method();
    }

    public static function metadataOperations(): iterable {
        yield ['count'];
        yield ['isEmpty'];
        yield ['isNotEmpty'];
    }
}
