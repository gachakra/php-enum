<?php

declare(strict_types=1);

namespace Tests\BasicMethods;

use Gachakra\PhpEnum\Enum;
use PHPUnit\Framework\TestCase;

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

    public function testIterateExceptFiltersLazilyAndKeepsNames(): void {
        $visited = [];
        $remaining = CollectionEnumFixture::iterateExcept(
            static function (CollectionEnumFixture $element) use (&$visited): bool {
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

    public function testEmptyEnumHasNoElementsToIterate(): void {
        $this->assertSame(0, EmptyEnumFixture::count());
        $this->assertSame([], EmptyEnumFixture::elements());
        $this->assertSame([], iterator_to_array(EmptyEnumFixture::iterate()));
    }
}

final class CollectionEnumFixture extends Enum {

    private const int THIRD = 3;
    private const int FIRST = 1;
    private const int SECOND = 2;
}

final class EmptyEnumFixture extends Enum {
}
