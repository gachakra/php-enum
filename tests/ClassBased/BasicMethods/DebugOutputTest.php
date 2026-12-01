<?php

declare(strict_types=1);

namespace Tests\ClassBased\BasicMethods;

use Notonza\PhpEnumEx\ClassBased\Enum;
use PHPUnit\Framework\TestCase;

class DebugOutputTest extends TestCase {

    public function testDebugOutputDistinguishesFalseNullAndTheEmptyString(): void {
        $this->assertSame(DebugBooleanEnumFixture::class . '::OFF => false', DebugBooleanEnumFixture::OFF()->debugOutput());
        $this->assertSame(DebugTextEnumFixture::class . '::NONE => NULL', DebugTextEnumFixture::NONE()->debugOutput());
        $this->assertSame(DebugTextEnumFixture::class . "::EMPTY => ''", DebugTextEnumFixture::EMPTY()->debugOutput());
    }

    public function testListDebugOutputPreservesOrderAndUsesTheRequestedDelimiter(): void {
        $this->assertSame([
            DebugTextEnumFixture::class . "::TEXT = '0'",
            DebugTextEnumFixture::class . "::EMPTY = ''",
            DebugTextEnumFixture::class . '::NONE = NULL',
        ], DebugTextEnumFixture::listDebugOutput(' = '));
    }
}

final class DebugBooleanEnumFixture extends Enum {

    private const bool OFF = false;
}

final class DebugTextEnumFixture extends Enum {

    private const string TEXT  = '0';
    private const string EMPTY = '';
    private const NONE = null;
}
