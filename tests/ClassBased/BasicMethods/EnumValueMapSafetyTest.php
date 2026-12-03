<?php

declare(strict_types=1);

namespace Tests\ClassBased\BasicMethods;

use Notonza\PhpEnumEx\ClassBased\Enum;
use Notonza\PhpEnumEx\ClassBased\Exceptions\EnumDomainException;
use Notonza\PhpEnumEx\ClassBased\Exceptions\UnsupportedEnumValueTypeException;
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
            PHP_INT_MAX - 1023 => SafeFloatMapFixture::of('MAXIMUM_SAFE'),
        ], SafeFloatMapFixture::valueToElement());
    }

    public function testNewMapsDelegateToHistoricalMaps(): void {
        $this->assertSame(SafeBooleanMapFixture::constants(), SafeBooleanMapFixture::nameToValue());
        $this->assertSame(['ON' => true, 'OFF' => false, 'NONE' => null], SafeBooleanMapFixture::nameToValue());
        $this->assertSame(SafeBooleanMapFixture::elements(), SafeBooleanMapFixture::nameToElement());
        $this->assertSame(SafeBooleanMapFixture::elements(), SafeBooleanMapFixture::nameToCase());
        $this->assertSame(SafeBooleanMapFixture::valueToElement(), SafeBooleanMapFixture::valueToCase());
        $this->assertSame([1 => 'ON', 0 => 'OFF', '' => 'NONE'], SafeBooleanMapFixture::valueToName());
        $this->assertSame([0 => 'ZERO', '01' => 'PADDED', 'text' => 'TEXT'], SafeStringMapFixture::valueToName());
        $this->assertSame(['1.25' => 'VALUE', '1.75' => 'OTHER'], FractionalMapFixture::valueToName());
        $this->assertSame(FractionalMapFixture::valueToElement(), FractionalMapFixture::valueToCase());
        $this->assertSame(['NONE' => null, 'EMPTY' => ''], CollidingStringMapFixture::nameToValue());
    }

    #[DataProvider('newValueMapAliases')]
    public function testValueMapAliasesPreserveCollisionChecks(string $method): void {
        $this->expectException(EnumDomainException::class);
        CollidingStringMapFixture::$method();
    }

    public static function newValueMapAliases(): iterable {
        yield ['valueToCase'];
        yield ['valueToName'];
    }

    public function testNullAndEmptyStringCollisionThrowsInsteadOfOverwriting(): void {
        $this->assertCount(2, CollidingStringMapFixture::elements());
        $this->assertSame(null, CollidingStringMapFixture::fromValue(null)->value());
        $this->assertSame('', CollidingStringMapFixture::fromValue('')->value());

        $this->expectException(EnumDomainException::class);
        $this->expectExceptionMessage('Enum array key collision');
        CollidingStringMapFixture::valueToElement();
    }

    public function testFractionalValuesHaveDistinctStringKeys(): void {
        $this->assertSame([
            '1.25' => FractionalMapFixture::of('VALUE'),
            '1.75' => FractionalMapFixture::of('OTHER'),
        ], FractionalMapFixture::valueToElement());
        $this->assertSame(1.25, FractionalMapFixture::valueToElement()['1.25']->value());
        $this->assertSame(1.75, FractionalMapFixture::valueToElement()['1.75']->value());
    }

    /** @param class-string<Enum> $enum */
    #[DataProvider('provideNonIntegralFloatMaps')]
    public function testFloatKeysPreserveTheValueAndCachedElement(string $enum, float $value): void {
        $map = $enum::valueToElement();
        $this->assertCount(1, $map);
        $key = array_key_first($map);
        $this->assertIsString($key);

        if (is_finite($value)) {
            $this->assertSame($value, (float)$key);
        } else {
            $this->assertSame($value > 0 ? 'INF' : '-INF', $key);
        }

        $this->assertSame($value, $map[$key]->value());
        $this->assertSame($enum::of('VALUE'), $map[$key]);
        $this->assertSame($enum::fromValue($value), $map[$key]);
    }

    /** @return iterable<string, array{class-string<Enum>, float}> */
    public static function provideNonIntegralFloatMaps(): iterable {
        yield 'negative fractional value' => [SingleFractionalMapFixture::class, -0.5];
        yield 'out of integer range' => [HugeFloatMapFixture::class, PHP_FLOAT_MAX];
        yield 'just above integer range' => [AboveIntegerRangeMapFixture::class, -(float)PHP_INT_MIN];
        yield 'below integer range' => [BelowIntegerRangeMapFixture::class, PHP_INT_MIN * 1.0000000000000002];
        yield 'smallest normal float' => [TinyFloatMapFixture::class, PHP_FLOAT_MIN];
        yield 'subnormal float' => [SubnormalFloatMapFixture::class, 5e-324];
        yield 'positive infinity' => [PositiveInfinityMapFixture::class, INF];
        yield 'negative infinity' => [NegativeInfinityMapFixture::class, -INF];
    }

    public function testFloatKeysDoNotDependOnPrecisionSettings(): void {
        $precision = ini_get('precision');
        $serializePrecision = ini_get('serialize_precision');

        try {
            ini_set('precision', '3');
            ini_set('serialize_precision', '3');

            $expected = [
                '0.1' => CloseFloatMapFixture::of('FIRST'),
                '0.10000000000000002' => CloseFloatMapFixture::of('SECOND'),
                '' => CloseFloatMapFixture::of('NONE'),
            ];
            $this->assertSame($expected, CloseFloatMapFixture::valueToElement());

            ini_set('precision', '17');
            ini_set('serialize_precision', '17');

            $this->assertSame($expected, CloseFloatMapFixture::valueToElement());
        } finally {
            ini_set('precision', (string)$precision);
            ini_set('serialize_precision', (string)$serializePrecision);
        }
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

    public function testNanLookupOnValidEnumThrowsDomainException(): void {
        $this->assertFalse(SafeFloatMapFixture::hasValue(NAN));
        $this->expectException(EnumDomainException::class);
        $this->expectExceptionMessage('Unknown Enum value in ' . SafeFloatMapFixture::class . ': [NAN]');

        SafeFloatMapFixture::fromValue(NAN);
    }

    public function testInvalidNanDefinitionCannotProduceElements(): void {
        $this->expectException(UnsupportedEnumValueTypeException::class);

        NanMapFixture::elements();
    }
}

final class SafeBooleanMapFixture extends Enum {

    private const bool ON  = true;
    private const bool OFF = false;
    private const NONE = null;
}

final class SafeStringMapFixture extends Enum {

    private const string ZERO   = '0';
    private const string PADDED = '01';
    private const string TEXT   = 'text';
}

final class SafeFloatMapFixture extends Enum {

    private const float ONE          = 1.0;
    private const float NEGATIVE     = -2.0;
    private const float MINIMUM      = PHP_INT_MIN * 1.0;
    private const float MAXIMUM_SAFE = (PHP_INT_MAX - 1023) * 1.0;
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

final class AboveIntegerRangeMapFixture extends Enum {

    private const float VALUE = -(PHP_INT_MIN * 1.0);
}

final class BelowIntegerRangeMapFixture extends Enum {

    private const float VALUE = PHP_INT_MIN * 1.0000000000000002;
}

final class TinyFloatMapFixture extends Enum {

    private const float VALUE = PHP_FLOAT_MIN;
}

final class SubnormalFloatMapFixture extends Enum {

    private const float VALUE = 5e-324;
}

final class CloseFloatMapFixture extends Enum {

    private const float FIRST  = 0.1;
    private const float SECOND = 0.10000000000000002;
    private const NONE = null;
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
