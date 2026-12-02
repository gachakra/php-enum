<?php

declare(strict_types=1);

namespace Tests\ClassBased\BasicMethods;

use Notonza\PhpEnumEx\ClassBased\Enum;
use PHPUnit\Framework\TestCase;
use ValueError;

class EnumCollectionTest extends TestCase {

    public function testCollectionViewsPreserveNamesAndDeclarationOrder(): void {
        $third = CollectionEnumFixture::THIRD();
        $first = CollectionEnumFixture::FIRST();
        $second = CollectionEnumFixture::SECOND();

        $this->assertSame(['THIRD' => 3, 'FIRST' => 1, 'SECOND' => 2], CollectionEnumFixture::constants());
        $this->assertSame(['THIRD', 'FIRST', 'SECOND'], CollectionEnumFixture::names());
        $this->assertSame([3, 1, 2], CollectionEnumFixture::values());
        $this->assertSame(['THIRD' => '3', 'FIRST' => '1', 'SECOND' => '2'], CollectionEnumFixture::toStrings());
        $this->assertSame(['THIRD' => $third, 'FIRST' => $first, 'SECOND' => $second], CollectionEnumFixture::elements());
        $this->assertSame([3 => $third, 1 => $first, 2 => $second], CollectionEnumFixture::valueToElement());
        $this->assertSame(3, CollectionEnumFixture::count());
    }

    public function testInstanceAccessorsExposeTheNameAndTypedValue(): void {
        $element = CollectionEnumFixture::THIRD();

        $this->assertSame('THIRD', $element->name());
        $this->assertSame(3, $element->value());
        $this->assertSame('3', (string)$element);
        $this->assertSame(CollectionEnumFixture::class . '::THIRD', $element->canonicalName());
    }

    public function testRandomReturnsAnExistingElement(): void {
        $this->assertContains(CollectionEnumFixture::random(), CollectionEnumFixture::elements());
    }

    public function testIterateYieldsTheElementMap(): void {
        $this->assertSame(CollectionEnumFixture::elements(), iterator_to_array(CollectionEnumFixture::iterate()));
    }

    public function testIterateRejectFiltersLazilyAndKeepsNames(): void {
        $visited = [];
        $remaining = CollectionEnumFixture::iterateReject(
            selector: static function (CollectionEnumFixture $element) use (&$visited): bool {
                $visited[] = $element->name();
                return $element->name() === 'FIRST';
            },
        );

        $this->assertSame([], $visited);
        $remaining->rewind();
        $this->assertSame(['THIRD'], $visited);
        $this->assertSame([
            'THIRD' => CollectionEnumFixture::THIRD(),
            'SECOND' => CollectionEnumFixture::SECOND(),
        ], iterator_to_array($remaining));
        $this->assertSame(['THIRD', 'FIRST', 'SECOND'], $visited);
    }

    public function testIterateFilterEvaluatesOnlyAsFarAsTheNextMatch(): void {
        $visited = [];
        $filtered = CollectionEnumFixture::iterateFilter(
            static function (CollectionEnumFixture $element) use (&$visited): bool {
                $visited[] = $element->name();
                return $element->name() !== 'THIRD';
            },
        );

        $this->assertSame([], $visited);
        $filtered->rewind();
        $this->assertSame(['THIRD', 'FIRST'], $visited);
        $this->assertSame('FIRST', $filtered->key());
        $filtered->next();
        $this->assertSame(['THIRD', 'FIRST', 'SECOND'], $visited);
        $this->assertSame('SECOND', $filtered->key());
        $filtered->next();
        $this->assertFalse($filtered->valid());
    }

    public function testIteratorsDeferConstructionAndShareCachedElements(): void {
        $all = LazyEnumFixture::iterate();
        $remaining = LazyEnumFixture::iterateReject([]);
        $filtered = LazyEnumFixture::iterateFilter(['only']);

        $this->assertSame(0, LazyEnumFixture::$constructed);
        $elements = iterator_to_array($all);
        $this->assertSame(1, LazyEnumFixture::$constructed);
        $this->assertSame(['ONLY' => LazyEnumFixture::of('ONLY')], $elements);
        $this->assertSame($elements, iterator_to_array($remaining));
        $this->assertSame($elements, iterator_to_array($filtered));
        $this->assertSame(1, LazyEnumFixture::$constructed);
    }

    public function testEmptyEnumCollectionOperationsReturnEmptyResults(): void {
        $this->assertSame(0, EmptyEnumFixture::count());
        $this->assertSame([], EmptyEnumFixture::constants());
        $this->assertSame([], EmptyEnumFixture::elements());
        $this->assertSame([], EmptyEnumFixture::names());
        $this->assertSame([], EmptyEnumFixture::values());
        $this->assertSame([], EmptyEnumFixture::toStrings());
        $this->assertSame([], EmptyEnumFixture::valueToElement());
        $this->assertSame([], EmptyEnumFixture::listDebugOutput());
        $this->assertSame([], iterator_to_array(EmptyEnumFixture::iterate()));
    }

    public function testEmptyEnumDoesNotInvokeFilteringCallbacks(): void {
        $calls = 0;
        $predicate = static function (EmptyEnumFixture $element) use (&$calls): bool {
            $calls++;
            return false;
        };

        $this->assertSame([], EmptyEnumFixture::filter([]));
        $this->assertSame([], EmptyEnumFixture::only([]));
        $this->assertSame([], EmptyEnumFixture::filter($predicate));
        $this->assertSame([], EmptyEnumFixture::reject([]));
        $this->assertSame([], EmptyEnumFixture::except([]));
        $this->assertSame([], EmptyEnumFixture::reject($predicate));
        $this->assertSame([], iterator_to_array(EmptyEnumFixture::iterateFilter($predicate)));
        $this->assertSame([], iterator_to_array(EmptyEnumFixture::iterateReject($predicate)));
        $this->assertSame([], iterator_to_array(EmptyEnumFixture::iterateFilter([])));
        $this->assertSame([], iterator_to_array(EmptyEnumFixture::iterateOnly([])));
        $this->assertSame([], iterator_to_array(EmptyEnumFixture::iterateReject([])));
        $this->assertSame([], iterator_to_array(EmptyEnumFixture::iterateExcept([])));
        $this->assertSame(0, $calls);
    }

    public function testRandomOnAnEmptyEnumThrowsValueError(): void {
        $this->expectException(ValueError::class);

        EmptyEnumFixture::random();
    }
}

final class CollectionEnumFixture extends Enum {

    private const int THIRD  = 3;
    private const int FIRST  = 1;
    private const int SECOND = 2;
}

final class EmptyEnumFixture extends Enum {
}

final class LazyEnumFixture extends Enum {

    private const string ONLY = 'only';

    public static int $constructed = 0;

    protected function __construct(string $value) {
        parent::__construct($value);
        self::$constructed++;
    }
}
