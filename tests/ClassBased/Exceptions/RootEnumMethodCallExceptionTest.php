<?php
/**
 * Created by IntelliJ IDEA.
 * User: gachakra
 * Date: 2019-08-04
 * Time: 16:59
 */

namespace Tests\ClassBased\Exceptions;

use Closure;

use Notonza\PhpEnumEx\ClassBased\Enum;
use Notonza\PhpEnumEx\ClassBased\Exceptions\RootEnumMethodCallException;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionException;
use ReflectionMethod;
use ReflectionNamedType;

class RootEnumMethodCallExceptionTest extends TestCase {

    private const EXCEPTION_MESSAGE = "Cannot call static method directly via root abstract Enum";

    private const NON_EXISTING_ENUM_NAME  = 'NON_EXISTING_NAME';
    private const NON_EXISTING_ENUM_VALUE = 'NON_EXISTING_VALUE';

    /**
     * @throws ReflectionException
     * @see Enum::$constants
     */
    protected function setUp(): void {
        parent::setUp();

        $this->expectException(RootEnumMethodCallException::class);
        $this->expectExceptionMessage(self::EXCEPTION_MESSAGE);

        // force to set Root Enum name-value set to inner static cache of constants
        {
            $reflectedRootEnum = (new ReflectionClass(Enum::class));
            $reflectedConstantsCache = $reflectedRootEnum->getProperty('constants');
            $reflectedConstantsCache->setValue(null, [
                    Enum::class => [self::NON_EXISTING_ENUM_NAME => self::NON_EXISTING_ENUM_VALUE]
            ]);
        }
    }

    /**
     * @param string $publicStaticMethodName
     * @param array  $args
     */
    #[Test]
    #[DataProvider('provideRootEnumPublicStaticMethodsAndNonExistingName')]
    public function thrown_if_public_static_method_is_called_via_root_enum_directly(string $publicStaticMethodName, array $args): void {

        empty($args)
                ? Enum::$publicStaticMethodName()
                : Enum::$publicStaticMethodName(...$args);
    }

    /**
     * @param string $publicStaticMethodName
     * @param array  $args
     * @throws ReflectionException
     */
    #[Test]
    #[DataProvider('provideRootEnumPublicStaticMethods')]
    public function thrown_even_if_root_enum_public_static_method_is_called_via_reflection(string $publicStaticMethodName, array $args): void {

        ($reflectedRootEnum = new ReflectionClass(Enum::class))
                ->getMethod($publicStaticMethodName)
                ->invokeArgs(null, $args);
    }

    public static function provideRootEnumPublicStaticMethodsAndNonExistingName(): Generator {

        foreach (self::provideRootEnumPublicStaticMethods() as $methodAndArgs) {
            yield $methodAndArgs;
        }
        yield [self::NON_EXISTING_ENUM_NAME, []];
    }

    /**
     * generate array of [public-static-method name, [its arguments]] like below
     * - ['of', ['NON_EXISTING_NAME']]
     * - ['fromValue', ['NON_EXISTING_VALUE']]
     * - ['__callStatic', ['NON_EXISTING_NAME', ['whatever']]]
     *
     * @return Generator
     * @throws ReflectionException
     *
     * @see Enum::of
     * @see Enum::fromValue
     * @see Enum::__callStatic
     */
    public static function provideRootEnumPublicStaticMethods(): Generator {

        $methods = (new ReflectionClass(Enum::class))
                ->getMethods(ReflectionMethod::IS_STATIC);

        foreach ($methods as $method) {
            if ($method->isPublic()) {
                yield [$method->getName(), self::createTestArguments($method)];
                if (in_array($method->getName(), ['filter', 'reject', 'iterateFilter', 'iterateReject'], true)) {
                    yield [$method->getName(), [static fn (Enum $element): bool => false]];
                }
            }
        }
    }

    private static function createTestArguments(ReflectionMethod $method): array {
        if (in_array($method->getName(), ['filter', 'reject', 'only', 'except', 'iterateFilter', 'iterateReject', 'iterateOnly', 'iterateExcept'], true)) {
            return [[]];
        }

        $args = [];
        foreach ($method->getParameters() as $parameter) {

            $type = $parameter->getType();
            $typeHint = $type instanceof ReflectionNamedType ? $type->getName() : '';

            if ($typeHint === '' || $typeHint === 'mixed') {
                // Use an Enum value for mixed or untyped parameters.
                $args[] = self::NON_EXISTING_ENUM_VALUE;

            } else if ($typeHint === 'string') {
                // when the type hint of an arg is string, always required Enum const name as an arg.
                $args[] = self::NON_EXISTING_ENUM_NAME;

            } else if ($typeHint === 'array') {
                $args[] = ['whatever'];

            } else if ($typeHint === Closure::class) {
                $args[] = static fn (Enum $element): bool => false;
            }
        }
        return $args;
    }
}
