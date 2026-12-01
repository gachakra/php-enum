<?php

declare(strict_types=1);

namespace Tests\ClassBased\BasicMethods;

use Notonza\PhpEnumEx\ClassBased\Enum;
use PHPUnit\Framework\TestCase;

class EnumInheritanceTest extends TestCase {

    public function testDerivedEnumsCanAddAndOverrideConstants(): void {
        $this->assertSame('custom', CustomEnumFixture::of('OVERRIDABLE')->value());
        $this->assertSame('base', DefaultEnumFixture::of('OVERRIDABLE')->value());
        $this->assertSame('added', CustomEnumFixture::of('ADDED')->value());
        $this->assertFalse(DefaultEnumFixture::has('ADDED'));
        $this->assertFalse(CustomEnumFixture::has('PRIVATE_TO_BASE'));
    }

    public function testInheritedElementsAreCachedSeparatelyForEachDerivedClass(): void {
        $custom = CustomEnumFixture::of('SHARED');
        $default = DefaultEnumFixture::of('SHARED');

        $this->assertInstanceOf(CustomEnumFixture::class, $custom);
        $this->assertInstanceOf(DefaultEnumFixture::class, $default);
        $this->assertSame('shared', $custom->value());
        $this->assertSame('shared', $default->value());
        $this->assertNotSame($custom, $default);
        $this->assertSame($custom, CustomEnumFixture::fromValue('shared'));
        $this->assertSame($default, DefaultEnumFixture::fromValue('shared'));
    }
}

abstract class BaseEnumFixture extends Enum {

    protected const string OVERRIDABLE   = 'base';
    protected const string SHARED        = 'shared';
    private const string PRIVATE_TO_BASE = 'private';
}

final class CustomEnumFixture extends BaseEnumFixture {

    protected const string OVERRIDABLE = 'custom';
    private const string ADDED         = 'added';
}

final class DefaultEnumFixture extends BaseEnumFixture {
}
