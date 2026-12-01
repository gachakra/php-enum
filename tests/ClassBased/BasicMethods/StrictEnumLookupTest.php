<?php

declare(strict_types=1);

namespace Tests\ClassBased\BasicMethods;

use PHPUnit\Framework\TestCase;
use Stringable;
use TypeError;

class StrictEnumLookupTest extends TestCase {

    public function testFromValueRejectsStringableInStrictMode(): void {
        $value = new class implements Stringable {
            public function __toString(): string {
                return EnumWithProtectedConstructor::ELEMENT1;
            }
        };

        $this->expectException(TypeError::class);
        EnumWithProtectedConstructor::fromValue($value);
    }

    public function testFromValueRejectsResources(): void {
        $value = fopen('php://memory', 'r');
        $this->assertIsResource($value);

        try {
            $this->assertFalse(EnumWithProtectedConstructor::hasValue($value));
            $this->expectException(TypeError::class);
            EnumWithProtectedConstructor::fromValue($value);
        } finally {
            fclose($value);
        }
    }
}
