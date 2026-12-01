<?php

// Exercise calls from code that uses PHP's default coercive typing mode.
declare(strict_types=0);

namespace Tests\BasicMethods;

use BadMethodCallException;
use Gachakra\PhpEnum\Enum;
use Gachakra\PhpEnum\Exceptions\EnumDomainException;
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

    public function testConstantWithAMethodNameIsAccessibleThroughOf(): void {
        $element = LookupEnumFixture::of('FILTER');

        $this->assertSame('FILTER', $element->name());
        $this->assertSame('example', $element->value());
        $this->assertSame(['FILTER' => $element], LookupEnumFixture::FILTER(
            static fn (LookupEnumFixture $candidate): bool => $candidate === $element,
        ));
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
    private const string ZERO = '0';

    public static function constructFrom(mixed $value): self {
        return new self($value);
    }
}
