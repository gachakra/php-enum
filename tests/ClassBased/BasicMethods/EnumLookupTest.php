<?php

// Exercise calls from code that uses PHP's default coercive typing mode.
declare(strict_types=0);

namespace Tests\ClassBased\BasicMethods;

use BadMethodCallException;
use Notonza\PhpEnumEx\ClassBased\Enum;
use Notonza\PhpEnumEx\ClassBased\Exceptions\EnumDomainException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Stringable;
use TypeError;

class EnumLookupTest extends TestCase {

    public function testFromValueRejectsStringableInWeakMode(): void {
        $value = self::stringableValue();

        $this->assertFalse(LookupEnumFixture::hasValue($value));
        $this->expectException(TypeError::class);

        LookupEnumFixture::fromValue($value);
    }

    public function testBaseConstructorRejectsStringableInWeakMode(): void {
        $this->expectException(TypeError::class);

        LookupEnumFixture::constructFrom(self::stringableValue());
    }

    public function testValueLookupKeepsNumericStringsDistinctFromIntegers(): void {
        $this->assertTrue(LookupEnumFixture::hasValue('0'));
        $this->assertFalse(LookupEnumFixture::hasValue(0));
        $this->assertSame('0', LookupEnumFixture::fromValue('0')->value());

        $this->expectException(EnumDomainException::class);
        LookupEnumFixture::fromValue(0);
    }

    /** @param class-string<Enum> $enum */
    #[DataProvider('provideSpecialValues')]
    public function testLookupPreservesTheTypeAndReturnsTheCachedElement(string $enum, string $name, bool|float|null $value): void {
        $this->assertTrue($enum::hasValue($value));
        $element = $enum::fromValue($value);

        $this->assertSame($value, $element->value());
        $this->assertSame($enum::of($name), $element);
    }

    /** @return iterable<string, array{class-string<Enum>, string, bool|float|null}> */
    public static function provideSpecialValues(): iterable {
        yield 'true' => [BooleanLookupEnumFixture::class, 'ON', true];
        yield 'false' => [BooleanLookupEnumFixture::class, 'OFF', false];
        yield 'zero float' => [FloatLookupEnumFixture::class, 'ZERO', 0.0];
        yield 'fractional float' => [FloatLookupEnumFixture::class, 'FRACTION', 1.25];
        yield 'null' => [FloatLookupEnumFixture::class, 'NONE', null];
    }

    /** @param class-string<Enum> $enum */
    #[DataProvider('provideMissingScalarValues')]
    public function testWeakLookupRejectsScalarsThatOnlyMatchAfterCoercion(string $enum, int|string $value): void {
        $this->assertFalse($enum::hasValue($value));
        $this->expectException(EnumDomainException::class);

        $enum::fromValue($value);
    }

    /** @return iterable<string, array{class-string<Enum>, int|string}> */
    public static function provideMissingScalarValues(): iterable {
        yield 'integer zero is not false' => [BooleanLookupEnumFixture::class, 0];
        yield 'integer one is not true' => [BooleanLookupEnumFixture::class, 1];
        yield 'integer zero is not float zero' => [FloatLookupEnumFixture::class, 0];
        yield 'numeric string is not a float' => [FloatLookupEnumFixture::class, '1.25'];
        yield 'empty string is not null' => [FloatLookupEnumFixture::class, ''];
    }

    public function testConstantWithAMethodNameIsAccessibleThroughOf(): void {
        $element = LookupEnumFixture::of('FILTER');

        $this->assertSame('FILTER', $element->name());
        $this->assertSame('example', $element->value());
        $this->assertSame(['FILTER' => $element], LookupEnumFixture::FILTER(
            static fn (LookupEnumFixture $candidate): bool => $candidate === $element,
        ));
    }

    public function testNewMappingAliasShadowsConstantShortcutButPreservesExplicitLookup(): void {
        $element = AliasCollisionEnumFixture::of('NAMETOVALUE');

        $this->assertSame('NAMETOVALUE', $element->name());
        $this->assertSame(1, $element->value());
        $this->assertSame($element, AliasCollisionEnumFixture::fromValue(1));
        $this->assertSame([
            'NAMETOVALUE'   => 1,
            'QUALIFIEDNAME' => 2,
        ], AliasCollisionEnumFixture::NAMETOVALUE());
    }

    public function testNewInstanceAliasShadowsConstantShortcutButPreservesExplicitLookup(): void {
        $element = AliasCollisionEnumFixture::of('QUALIFIEDNAME');

        $this->assertSame('QUALIFIEDNAME', $element->name());
        $this->assertSame(2, $element->value());
        $this->assertSame($element, AliasCollisionEnumFixture::fromValue(2));
        $this->assertSame(AliasCollisionEnumFixture::class . '::QUALIFIEDNAME', $element->qualifiedName());

        $this->expectException(\Error::class);
        AliasCollisionEnumFixture::QUALIFIEDNAME();
    }

    public function testOfRejectsUnknownNames(): void {
        $this->expectException(EnumDomainException::class);

        LookupEnumFixture::of('UNKNOWN');
    }

    public function testMagicElementAccessRejectsArguments(): void {
        $this->expectException(BadMethodCallException::class);

        LookupEnumFixture::ZERO('unexpected');
    }

    private static function stringableValue(): Stringable {
        return new class implements Stringable {
            public function __toString(): string {
                return 'example';
            }
        };
    }
}

final class LookupEnumFixture extends Enum {

    private const string FILTER = 'example';
    private const string ZERO   = '0';

    public static function constructFrom(mixed $value): self {
        return new self($value);
    }
}

final class BooleanLookupEnumFixture extends Enum {

    private const bool ON  = true;
    private const bool OFF = false;
}

final class FloatLookupEnumFixture extends Enum {

    private const float ZERO     = 0.0;
    private const float FRACTION = 1.25;
    private const NONE = null;
}

final class AliasCollisionEnumFixture extends Enum {

    private const int NAMETOVALUE   = 1;
    private const int QUALIFIEDNAME = 2;
}
