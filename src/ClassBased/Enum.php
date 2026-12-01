<?php
/**
 * Created by IntelliJ IDEA.
 * User: gachakra
 * Date: 2018/10/19
 * Time: 23:15
 */

declare(strict_types=1);

namespace Notonza\PhpEnumEx\ClassBased;

use BadMethodCallException;
use Closure;
use Notonza\PhpEnumEx\ClassBased\Exceptions\DuplicateEnumValueException;
use Notonza\PhpEnumEx\ClassBased\Exceptions\EnumDomainException;
use Notonza\PhpEnumEx\ClassBased\Exceptions\MultipleEnumValueTypeException;
use Notonza\PhpEnumEx\ClassBased\Exceptions\RootEnumMethodCallException;
use Notonza\PhpEnumEx\ClassBased\Exceptions\UnsupportedEnumValueTypeException;
use Generator;
use JetBrains\PhpStorm\Pure;
use ReflectionClass;
use ReflectionException;
use RuntimeException;
use TypeError;

/**
 * DEFINITION
 * - element  : Enum instance
 * - constant : const itself
 * - name     : const name (equally, Enum instance name)
 * - value    : const value
 *
 * CONTRACT
 * - only `scalar` and `null` value allowed as Enum subclass const value (`array` not allowed so far)
 * - NAN is not allowed as an Enum constant value
 * - duplicated consts' values are not allowed in an Enum
 * - all the consts' values must be the same type
 * - magic element access through `__callStatic()` can be shadowed by an existing method whose name
 *   matches the constant case-insensitively. Use `of('FILTER')` for a constant named `FILTER`.
 *
 * RECOMMENDATION
 * - make the first parameter the same type as consts' value when subclass has the constructor
 * - declare `final` in subclass
 * - make subclass's consts `protected` or `private`
 * - make subclass's constructor `protected`
 *
 * COMPARISON
 * - use @see Enum::equals() to compare 2 Enums to avoid mistaking like using `===` in code
 *
 * Class Enum
 * @package Enum
 */
abstract class Enum {

    /**
     * @var array<class-string, array<string, static>>
     */
    private static array $elements  = [];
    /**
     * @var array<class-string, array<string, bool|float|int|string|null>>
     */
    private static array $constants = [];
    /**
     * @var array<class-string, list<string>>
     */
    private static array $names     = [];
    /**
     * @var array<class-string, list<bool|float|int|string|null>>
     */
    private static array $values    = [];
    /**
     * @var array<class-string, array<string, string>>
     */
    private static array $strings   = [];

    /**
     * @var string
     */
    private string                     $name;
    /**
     * @var bool|float|int|string|null
     */
    private bool|float|int|string|null $scalar;

    /**
     * @param string $name
     * @param array<array-key, mixed> $args
     * @return static
     */
    public final static function __callStatic(string $name, array $args): self {
        self::throwIfCalledViaRootEnum();

        empty($args)
        || throw new BadMethodCallException("No arguments required for Enum, but given");

        return static::of($name);
    }

    /**
     * Enum constructor.
     * @param bool|float|int|string|null $value
     * @throws TypeError If the value has an unsupported type.
     */
    protected function __construct(mixed $value) {
        self::throwAgainstUnsupportedValueType($value);

        $this->name = self::nameByValue($value);
        $this->scalar = $value;
    }

    /**
     * @return string
     */
    public final function name(): string {
        return $this->name;
    }

    /**
     * @return bool|float|int|string|null
     */
    public final function value(): bool|float|int|string|null {
        return $this->scalar;
    }

    /**
     * able to be overridden
     * @return string
     */
    public function __toString(): string {
        return (string)$this->scalar;
    }

    /**
     * "Enum\Class\Fqcn::NAME"
     * @return string
     */
    public final function canonicalName(): string {
        return static::class . '::' . $this->name;
    }

    /**
     * "Enum\Class\Fqcn::NAME => const_value"
     * @param string $delimiter
     * @return string
     */
    #[Pure]
    public final function debugOutput(string $delimiter = ' => '): string {
        return $this->canonicalName() . $delimiter . var_export($this->scalar, true);
    }

    public final function equals(self $other): bool {
        return $this == $other;
    }

    /**
     * @see self::equals()
     */
    public final function is(self $other): bool {
        return $this->equals($other);
    }

    public final function isNot(self $other): bool {
        return !$this->is($other);
    }

    /**
     * @param string $name
     * @return static
     */
    public final static function of(string $name): self {
        self::throwIfCalledViaRootEnum();

        return static::elements()[$name]
            ?? self::throwAgainstUnknownName($name);
    }

    /**
     * @param bool|float|int|string|null $value
     * @return static
     * @throws TypeError If the value has an unsupported type.
     */
    public final static function fromValue(mixed $value): self {
        self::throwIfCalledViaRootEnum();
        self::throwAgainstUnsupportedValueType($value);

        return static::of(self::nameByValue($value));
    }

    /**
     * [const1_name => enum_instance_of_const1, const2_name => enum_instance_of_const2...]
     * @return array<string, static>
     */
    public final static function elements(): array {
        self::throwIfCalledViaRootEnum();

        if (!empty(self::$elements[$enum = static::class])) {
            return self::$elements[$enum];
        }

        $values = [];
        foreach (static::constants() as $name => $value) {
            $values[$name] = new static($value);
        }
        return self::$elements[$enum] = $values;
    }

    /**
     * [const1_name => const1_value, const2_name => const2_value...]
     * @return array<string, bool|float|int|string|null>
     */
    public final static function constants(): array {
        self::throwIfCalledViaRootEnum();

        if (!empty(self::$constants[$enum = static::class])) {
            return self::$constants[$enum];
        }

        try {
            $constants = new ReflectionClass($enum)->getConstants();
        } catch (ReflectionException $e) {
            throw new RuntimeException($e->getMessage(), 0, $e);
        }

        self::checkConstantValuesValidity($constants);
        return self::$constants[$enum] = $constants;
    }

    /**
     * [const1_name, const2_name...]
     * @return list<string>
     */
    public final static function names(): array {
        self::throwIfCalledViaRootEnum();

        return self::$names[static::class]
            ??= array_keys(static::constants());
    }

    /**
     * [const1_value, const2_value...]
     * @return list<bool|float|int|string|null>
     */
    public final static function values(): array {
        self::throwIfCalledViaRootEnum();

        return self::$values[static::class]
            ??= array_values(static::constants());
    }

    /**
     * [const1_name => const1_toString_value, const2_name => const2_toString_value...]
     * @return array<string, string>
     */
    public final static function toStrings(): array {
        self::throwIfCalledViaRootEnum();

        return self::$strings[static::class]
            ??= array_map('strval', self::constants());
    }

    /**
     * Maps values to elements using PHP array key semantics.
     * Booleans map to 0/1, null to an empty string, and integer-like strings follow PHP key conversion.
     * Floats use integer keys when exactly representable; otherwise they use a locale-independent
     * string representation with the first significant-digit precision that round-trips (up to 17),
     * or INF / -INF for infinities.
     *
     * @return array<array-key, static>
     * @throws EnumDomainException If distinct values produce the same PHP array key.
     */
    public final static function valueToElement(): array {
        self::throwIfCalledViaRootEnum();

        $valueToElement = [];
        foreach (static::elements() as $element) {
            $value = $element->value();
            if (is_float($value)) {
                $key = self::floatToArrayKey($value);
            } elseif (is_bool($value)) {
                $key = (int)$value;
            } else {
                $key = $value ?? '';
            }

            if (array_key_exists($key, $valueToElement)) {
                throw new EnumDomainException(
                    "Enum array key collision between "
                    . $valueToElement[$key]->canonicalName()
                    . " and " . $element->canonicalName()
                );
            }

            $valueToElement[$key] = $element;
        }
        return $valueToElement;
    }

    /**
     * Produces readable, lossless keys without changing PHP's precision settings.
     * NAN has already been rejected by constant validation.
     */
    private static function floatToArrayKey(float $value): int|string {
        // The upper bound is exclusive: PHP_INT_MAX may round up when converted to float.
        if ($value >= (float)PHP_INT_MIN
            && $value < -(float)PHP_INT_MIN
            && floor($value) === $value) {
            return (int)$value;
        }

        if (is_infinite($value)) {
            return $value > 0 ? 'INF' : '-INF';
        }

        // IEEE 754 double precision requires at most 17 significant decimal digits.
        for ($precision = 1; $precision < 17; ++$precision) {
            $key = sprintf('%.*h', $precision, $value);
            if ((float)$key === $value) {
                return $key;
            }
        }

        return sprintf('%.17h', $value);
    }

    /**
     * @param (Closure(static): bool)|array<array-key, static|bool|float|int|string|null> $filtering
     * @return array<string, static>
     */
    public final static function filter(Closure|array $filtering): array {
        return array_filter(static::elements(), self::collectionPredicate($filtering));
    }

    /**
     * @param (Closure(static): bool)|array<array-key, static|bool|float|int|string|null> $excluding
     * @return array<string, static>
     */
    public final static function except(Closure|array $excluding): array {
        $elements = static::elements();
        $predicate = self::collectionPredicate($excluding);

        return array_filter(
            $elements,
            static fn (self $element): bool => !$predicate($element),
        );
    }

    /**
     * @return Generator<string, static>
     */
    public final static function iterate(): Generator {
        self::throwIfCalledViaRootEnum();

        $iterate = static function (): Generator {
            yield from static::elements();
        };

        return $iterate();
    }

    /**
     * @param (Closure(static): bool)|array<array-key, static|bool|float|int|string|null> $filtering
     * @return Generator<string, static>
     */
    public final static function iterateFilter(Closure|array $filtering): Generator {
        $elements = static::iterate();
        $predicate = self::collectionPredicate($filtering);

        $iterate = static function () use ($elements, $predicate): Generator {
            foreach ($elements as $name => $element) {
                if ($predicate($element)) {
                    yield $name => $element;
                }
            }
        };

        return $iterate();
    }

    /**
     * @param (Closure(static): bool)|array<array-key, static|bool|float|int|string|null> $excluding
     * @return Generator<string, static>
     */
    public final static function iterateExcept(Closure|array $excluding): Generator {
        $elements = static::iterate();
        $predicate = self::collectionPredicate($excluding);

        $iterate = static function () use ($elements, $predicate): Generator {
            foreach ($elements as $name => $element) {
                if (!$predicate($element)) {
                    yield $name => $element;
                }
            }
        };

        return $iterate();
    }

    /**
     * @param (Closure(static): bool)|array<array-key, static|bool|float|int|string|null> $condition
     * @return Closure(static): bool
     */
    private static function collectionPredicate(Closure|array $condition): Closure {
        if ($condition instanceof Closure) {
            return $condition;
        }

        return static function (self $element) use ($condition): bool {
            foreach ($condition as $candidate) {
                $matches = $candidate instanceof self
                    ? $element->equals($candidate)
                    : $element->value() === $candidate;
                if ($matches) {
                    return true;
                }
            }

            return false;
        };
    }

    /**
     * @return list<string>
     */
    public final static function listDebugOutput(string $delimiter = ' => '): array {
        return array_values(array_map(
            static fn(self $element): string => $element->debugOutput($delimiter),
            static::elements(),
        ));
    }

    /**
     * @return static
     */
    public final static function random(): self {
        self::throwIfCalledViaRootEnum();

        return static::elements()[array_rand(static::elements())];
    }

    /**
     * @return int
     */
    public final static function count(): int {
        self::throwIfCalledViaRootEnum();

        return count(static::constants());
    }

    /**
     * @param string $name
     * @return bool
     */
    public final static function has(string $name): bool {
        self::throwIfCalledViaRootEnum();

        return array_key_exists($name, static::constants());
    }

    /**
     * @param mixed $value
     * @return bool
     */
    public final static function hasValue($value): bool {
        self::throwIfCalledViaRootEnum();

        return in_array($value, static::constants(), true);
    }

    /**
     * @param bool|float|int|string|null $value
     * @return string
     */
    private static function nameByValue(bool|float|int|string|null $value): string {
        $name = array_search($value, static::constants(), true);

        $name === false && self::throwAgainstUnknownValue($value);

        return $name;
    }

    /**
     * check all values of an enum are
     * - scalar or null, excluding NAN
     * - the same type except null
     * - unique
     *
     * @param array<string, mixed> $constants
     */
    private static function checkConstantValuesValidity(array $constants): void {
        $uniqueValues = [];
        $previousType = null;
        foreach ($constants as $value) {
            if (in_array($value, $uniqueValues, true)) {
                throw new DuplicateEnumValueException("Each Enum constant must have a different value");
            }

            if (is_null($value)) {
                $uniqueValues[] = $value;
                continue;
            }

            $currentType = gettype($value);
            if (!is_scalar($value)) {
                throw new UnsupportedEnumValueTypeException("Enum value must be scalar or null, but $currentType given");
            }

            if (is_float($value) && is_nan($value)) {
                throw new UnsupportedEnumValueTypeException("NAN is not supported as an Enum constant value");
            }

            if ($currentType !== $previousType && !is_null($previousType)) {
                throw new MultipleEnumValueTypeException("All the Enum constants values must be the same type");
            }

            $uniqueValues[] = $value;
            $previousType = $currentType;
        }
    }

    /**
     * check callee class to avoid public static methods called directly from this class
     * like Enum::__callStatic(), Enum::values() or so
     */
    private static function throwIfCalledViaRootEnum(): void {
        if (static::class === self::class) {
            throw new RootEnumMethodCallException("Cannot call static method directly via root abstract Enum");
        }
    }

    /** @phpstan-assert bool|float|int|string|null $value */
    private static function throwAgainstUnsupportedValueType(mixed $value): void {
        if (!is_scalar($value) && $value !== null) {
            $type = get_debug_type($value);
            throw new TypeError("Enum value must be scalar or null, but $type given");
        }
    }

    private static function throwAgainstUnknownName(string $name): void {
        $enum = static::class;
        throw new EnumDomainException("Unknown Enum name: [$enum::$name]");
    }

    private static function throwAgainstUnknownValue($value): void {
        $enum = static::class;
        if (is_float($value) && is_nan($value)) {
            $value = 'NAN';
        }
        throw new EnumDomainException("Unknown Enum value in $enum: [$value]");
    }
}
