<?php
/**
 * Created by IntelliJ IDEA.
 * User: gachakra
 * Date: 2020/03/29
 * Time: 17:01
 */

declare(strict_types=1);

namespace Tests\ClassBased\BasicMethods;

use Notonza\PhpEnumEx\ClassBased\Enum;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;


#[CoversMethod(Enum::class, 'has')]
#[CoversMethod(Enum::class, 'hasValue')]
class HasTest extends TestCase {

    #[Test]
    public function return_true_if_has_name(): void {

        $this->assertTrue(EnumWithPublicConstructor::has('ELEMENT1'));
        $this->assertTrue(EnumWithPublicConstructor::has('ELEMENT2'));
    }

    #[Test]
    public function return_false_if_not_have_name(): void {

        $this->assertFalse(EnumWithPublicConstructor::has('element1'));
        $this->assertFalse(EnumWithPublicConstructor::has('ELEMENT3'));
        $this->assertFalse(EnumWithPublicConstructor::has(''));
    }

    #[Test]
    public function return_true_if_has_value(): void {

        $this->assertTrue(EnumWithPublicConstructor::hasValue('element1'));
        $this->assertTrue(EnumWithPublicConstructor::hasValue('element2'));
    }

    #[Test]
    public function return_false_if_not_have_value(): void {

        $this->assertFalse(EnumWithPublicConstructor::hasValue('ELEMENT1'));
        $this->assertFalse(EnumWithPublicConstructor::hasValue('element3'));
        $this->assertFalse(EnumWithPublicConstructor::hasValue(''));

        $this->assertFalse(EnumWithPublicConstructor::hasValue(0));
        $this->assertFalse(EnumWithPublicConstructor::hasValue(1));
        $this->assertFalse(EnumWithPublicConstructor::hasValue(true));
        $this->assertFalse(EnumWithPublicConstructor::hasValue(false));
    }
}