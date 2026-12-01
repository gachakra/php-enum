<?php

declare(strict_types=1);

namespace Tests\BasicMethods;

use Gachakra\PhpEnum\Enum;
use Gachakra\PhpEnum\Exceptions\EnumDomainException;
use Gachakra\PhpEnum\Exceptions\UnsupportedEnumValueTypeException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class EnumValueMapSafetyTest extends TestCase {

    public function testPreservesExistingSafeKeyConversions(): void {
        $this->assertSame([
            1 => SafeBooleanMapFixture::of('ON'),
            0 => SafeBooleanMapFixture::of('OFF'),
            '' => SafeBooleanMapFixture::of('NONE'),
        ], SafeBooleanMapFixture::valueToElement());

        $this->assertSame([
            0 => SafeStringMapFixture::of('ZERO'),
            '01' => SafeStringMapFixture::of('PADDED'),
            'text' => SafeStringMapFixture::of('TEXT'),
        ], SafeStringMapFixture::valueToElement());

        $this->assertSame([
            1 => SafeFloatMapFixture::of('ONE'),
            -2 => SafeFloatMapFixture::of('NEGATIVE'),
            PHP_INT_MIN => SafeFloatMapFixture::of('MINIMUM'),
        ], SafeFloatMapFixture::valueToElement());
    }

    public function testNullAndEmptyStringCollisionThrowsInsteadOfOverwriting(): void {
        $this->assertCount(2, CollidingStringMapFixture::elements());
        $this->assertSame(null, CollidingStringMapFixture::fromValue(null)->value());
        $this->assertSame('', CollidingStringMapFixture::fromValue('')->value());

        $this->expectException(EnumDomainException::class);
        $this->expectExceptionMessage('Enum array key collision');
        CollidingStringMapFixture::valueToElement();
    }

    /** @param class-string<Enum> $enum */
    #[DataProvider('provideUnsafeFloatMaps')]
    public function testUnsafeFloatKeysThrowWithoutSilentlyLosingPrecision(string $enum, float $value): void {
        $this->assertSame($value, $enum::fromValue($value)->value());
        $this->assertSame($enum::of('VALUE'), $enum::fromValue($value));

        $this->expectException(EnumDomainException::class);
        $this->expectExceptionMessage('Enum value cannot be represented as an array key');
        $enum::valueToElement();
    }

    /** @return iterable<string, array{class-string<Enum>, float}> */
    public static function provideUnsafeFloatMaps(): iterable {
        yield 'fractional collision' => [FractionalMapFixture::class, 1.25];
        yield 'single fractional value' => [SingleFractionalMapFixture::class, -0.5];
        yield 'out of integer range' => [HugeFloatMapFixture::class, PHP_FLOAT_MAX];
        yield 'positive infinity' => [PositiveInfinityMapFixture::class, INF];
        yield 'negative infinity' => [NegativeInfinityMapFixture::class, -INF];
    }

    public function testNanIsRejectedAtConstantValidation(): void {
        $this->expectException(UnsupportedEnumValueTypeException::class);
        $this->expectExceptionMessage('NAN is not supported');

        NanMapFixture::constants();
    }

    public function testInvalidNanDefinitionCannotBeLookedUp(): void {
        $this->expectException(UnsupportedEnumValueTypeException::class);

        NanMapFixture::hasValue(NAN);
    }

    public function testInvalidNanDefinitionCannotProduceElements(): void {
        $this->expectException(UnsupportedEnumValueTypeException::class);

        NanMapFixture::elements();
    }
}

final class SafeBooleanMapFixture extends Enum {

    private const bool ON = true;
    private const bool OFF = false;
    private const NONE = null;
}

final class SafeStringMapFixture extends Enum {

    private const string ZERO = '0';
    private const string PADDED = '01';
    private const string TEXT = 'text';
}

final class SafeFloatMapFixture extends Enum {

    private const float ONE = 1.0;
    private const float NEGATIVE = -2.0;
    private const float MINIMUM = (float)PHP_INT_MIN;
}

final class CollidingStringMapFixture extends Enum {

    private const NONE = null;
    private const string EMPTY = '';
}

final class FractionalMapFixture extends Enum {

    private const float VALUE = 1.25;
    private const float OTHER = 1.75;
}

final class SingleFractionalMapFixture extends Enum {

    private const float VALUE = -0.5;
}

final class HugeFloatMapFixture extends Enum {

    private const float VALUE = PHP_FLOAT_MAX;
}

final class PositiveInfinityMapFixture extends Enum {

    private const float VALUE = INF;
}

final class NegativeInfinityMapFixture extends Enum {

    private const float VALUE = -INF;
}

final class NanMapFixture extends Enum {

    private const float VALUE = NAN;
}
