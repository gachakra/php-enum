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
 * - all non-null constant values must be the same type; one null value may coexist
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
 * Examples below assume App\Currency extends Enum and declares integer constants
 * JPY = 392, USD = 840 and EUR = 978 in that order, using the default constructor and string conversion.
 *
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
     * Resolves an argument-free static method call as an exact constant name and returns its cached element.
     * An existing method with a matching name takes precedence; use of() in that case.
     *
     * Example:
     * Currency::JPY(); // cached Currency element for JPY
     * Currency::JPY(392); // throws BadMethodCallException
     *
     * @param string $name
     * @param array<array-key, mixed> $args
     * @return static
     * @throws BadMethodCallException If arguments are supplied.
     * @throws EnumDomainException If the constant name is unknown.
     * @throws RootEnumMethodCallException If called directly on the abstract root Enum.
     */
    public final static function __callStatic(string $name, array $args): self {
        self::throwIfCalledViaRootEnum();

        empty($args)
        || throw new BadMethodCallException("No arguments required for Enum, but given");

        return static::of($name);
    }

    /**
     * Initializes an element from a declared constant value using strict value lookup.
     * Direct construction does not register the new instance in the static element cache.
     *
     * Example:
     * // Inside a subclass constructor:
     * parent::__construct(392); // initializes the JPY element
     *
     * @param bool|float|int|string|null $value
     * @throws TypeError If the value has an unsupported type.
     * @throws EnumDomainException If no declared constant has the exact value.
     */
    protected function __construct(mixed $value) {
        self::throwAgainstUnsupportedValueType($value);

        $this->name = self::nameByValue($value);
        $this->scalar = $value;
    }

    /**
     * Returns the name of the constant represented by this element.
     *
     * Example:
     * Currency::JPY()->name(); // 'JPY'
     *
     * @return string
     */
    public final function name(): string {
        return $this->name;
    }

    /**
     * Returns the original scalar or null constant value without string conversion.
     *
     * Example:
     * Currency::JPY()->value(); // 392
     *
     * @return bool|float|int|string|null
     */
    public final function value(): bool|float|int|string|null {
        return $this->scalar;
    }

    /**
     * Converts the original value using PHP's standard string conversion.
     * Subclasses may override the presentation without changing the stored value.
     *
     * Example:
     * (string) Currency::JPY(); // '392' (default implementation)
     *
     * @return string
     */
    public function __toString(): string {
        return (string)$this->scalar;
    }

    /**
     * Returns the concrete enum class's fully qualified name followed by :: and the constant name.
     *
     * Example:
     * Currency::JPY()->canonicalName(); // 'App\Currency::JPY'
     *
     * @return string
     */
    public final function canonicalName(): string {
        return static::class . '::' . $this->name;
    }

    /**
     * Returns the canonical name followed by the exported constant value using the supplied delimiter.
     *
     * Example:
     * Currency::JPY()->debugOutput(); // 'App\Currency::JPY => 392'
     *
     * @param string $delimiter
     * @return string
     */
    #[Pure]
    public final function debugOutput(string $delimiter = ' => '): string {
        return $this->canonicalName() . $delimiter . var_export($this->scalar, true);
    }

    /**
     * Compares enum objects using PHP object equality (==), including their class and properties.
     * Separate instances can be equal; this does not require identical object references (===).
     *
     * Example:
     * Currency::JPY()->equals(Currency::JPY()); // true
     * Currency::JPY()->equals(Currency::USD()); // false
     */
    public final function equals(self $other): bool {
        return $this == $other;
    }

    /**
     * Returns true when this element is equal to the other enum object, using equals().
     *
     * Example:
     * Currency::JPY()->is(Currency::JPY()); // true
     * Currency::JPY()->is(Currency::USD()); // false
     *
     * @see self::equals()
     */
    public final function is(self $other): bool {
        return $this->equals($other);
    }

    /**
     * Returns true when this element is not equal to the other enum object.
     *
     * Example:
     * Currency::JPY()->isNot(Currency::USD()); // true
     * Currency::JPY()->isNot(Currency::JPY()); // false
     */
    public final function isNot(self $other): bool {
        return !$this->is($other);
    }

    /**
     * Returns the cached element for the exact, case-sensitive constant name.
     *
     * Example:
     * Currency::of('JPY'); // cached Currency element for JPY
     * Currency::of('GBP'); // throws EnumDomainException
     *
     * @param string $name
     * @return static
     * @throws EnumDomainException If the name is unknown.
     * @throws RootEnumMethodCallException If called directly on the abstract root Enum.
     */
    public final static function of(string $name): self {
        self::throwIfCalledViaRootEnum();

        return static::elements()[$name]
            ?? self::throwAgainstUnknownName($name);
    }

    /**
     * Returns the cached element whose declared scalar or null value strictly matches the input.
     * No numeric or string coercion is performed.
     *
     * Example:
     * Currency::fromValue(392); // Currency::JPY()
     * Currency::fromValue('392'); // throws EnumDomainException
     *
     * @param bool|float|int|string|null $value
     * @return static
     * @throws TypeError If the value has an unsupported type.
     * @throws EnumDomainException If the value is not declared.
     * @throws RootEnumMethodCallException If called directly on the abstract root Enum.
     */
    public final static function fromValue(mixed $value): self {
        self::throwIfCalledViaRootEnum();
        self::throwAgainstUnsupportedValueType($value);

        return static::of(self::nameByValue($value));
    }

    /**
     * Returns all elements keyed by constant name in the order supplied by reflection.
     * Initializes and caches the declared elements for each concrete enum class.
     *
     * Example:
     * Currency::elements();
     * // ['JPY' => Currency::JPY(), 'USD' => Currency::USD(), 'EUR' => Currency::EUR()]
     *
     * @return array<string, static>
     * @throws RootEnumMethodCallException If called directly on the abstract root Enum.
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
     * Returns all reflected constant names and original values, including inherited constants.
     * Validates supported scalar/null types, rejects NAN and duplicate values, and requires a single non-null value type.
     *
     * Example:
     * Currency::constants(); // ['JPY' => 392, 'USD' => 840, 'EUR' => 978]
     *
     * @return array<string, bool|float|int|string|null>
     * @throws DuplicateEnumValueException If constant values are duplicated.
     * @throws MultipleEnumValueTypeException If non-null constant values have different types.
     * @throws UnsupportedEnumValueTypeException If a value is unsupported or NAN.
     * @throws RuntimeException If reflection fails.
     * @throws RootEnumMethodCallException If called directly on the abstract root Enum.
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
     * Returns the reflected constant names in their original order.
     *
     * Example:
     * Currency::names(); // ['JPY', 'USD', 'EUR']
     *
     * @return list<string>
     * @throws RootEnumMethodCallException If called directly on the abstract root Enum.
     */
    public final static function names(): array {
        self::throwIfCalledViaRootEnum();

        return self::$names[static::class]
            ??= array_keys(static::constants());
    }

    /**
     * Returns the original scalar or null values in reflected constant order.
     *
     * Example:
     * Currency::values(); // [392, 840, 978]
     *
     * @return list<bool|float|int|string|null>
     * @throws RootEnumMethodCallException If called directly on the abstract root Enum.
     */
    public final static function values(): array {
        self::throwIfCalledViaRootEnum();

        return self::$values[static::class]
            ??= array_values(static::constants());
    }

    /**
     * Returns constant names mapped to PHP string conversions of their original values.
     * This does not call custom element __toString() methods.
     *
     * Example:
     * Currency::toStrings(); // ['JPY' => '392', 'USD' => '840', 'EUR' => '978']
     *
     * @return array<string, string>
     * @throws RootEnumMethodCallException If called directly on the abstract root Enum.
     */
    public final static function toStrings(): array {
        self::throwIfCalledViaRootEnum();

        return self::$strings[static::class]
            ??= array_map('strval', self::constants());
    }

    /**
     * Maps original values to cached elements using PHP array key semantics.
     * Booleans map to 0/1, null to an empty string, and integer-like strings follow PHP key conversion.
     * Floats use integer keys when exactly representable; otherwise they use a locale-independent
     * string representation with the first significant-digit precision that round-trips (up to 17),
     * or INF / -INF for infinities.
     *
     * Example:
     * Currency::valueToElement();
     * // [392 => Currency::JPY(), 840 => Currency::USD(), 978 => Currency::EUR()]
     *
     * @return array<array-key, static>
     * @throws EnumDomainException If distinct values produce the same PHP array key.
     * @throws RootEnumMethodCallException If called directly on the abstract root Enum.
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
     * Returns matching cached elements with original name keys and reflected constant order.
     * A closure receives each element; array entries match enum equality via equals() or an exact scalar/null value.
     * Elements of another enum class are accepted as targets but do not match.
     * An empty array matches nothing.
     *
     * Example:
     * Currency::filter([Currency::JPY()]); // ['JPY' => Currency::JPY()]
     * Currency::filter([392]); // ['JPY' => Currency::JPY()]
     * Currency::filter(fn (Currency $c): bool => $c->value() === 978);
     * // ['EUR' => Currency::EUR()]
     *
     * @param (Closure(static): bool)|array<array-key, self|bool|float|int|string|null> $selector
     * @return array<string, static>
     * @throws RootEnumMethodCallException If called directly on the abstract root Enum.
     */
    public final static function filter(array|Closure $selector): array {
        return array_filter(static::elements(), self::collectionPredicate($selector));
    }

    /**
     * Returns cached elements not matched by the same conditions as filter(), preserving name keys and order.
     * An empty array excludes nothing.
     *
     * Example:
     * Currency::reject([Currency::JPY()]);
     * // ['USD' => Currency::USD(), 'EUR' => Currency::EUR()]
     * Currency::reject([392]); // same result
     *
     * @param (Closure(static): bool)|array<array-key, self|bool|float|int|string|null> $selector
     * @return array<string, static>
     * @throws RootEnumMethodCallException If called directly on the abstract root Enum.
     */
    public final static function reject(array|Closure $selector): array {
        $elements = static::elements();
        $predicate = self::collectionPredicate($selector);

        return array_filter(
            $elements,
            static fn (self $element): bool => !$predicate($element),
        );
    }

    /**
     * Returns matching cached elements with original name keys and reflected constant order.
     * Array selectors use the same strict matching rules as filter().
     * An empty array matches nothing.
     *
     * Example:
     * Currency::only([Currency::JPY()]); // ['JPY' => Currency::JPY()]
     * Currency::only([392]); // ['JPY' => Currency::JPY()]
     *
     * @param array<array-key, self|bool|float|int|string|null> $targets
     * @return array<string, static>
     * @throws RootEnumMethodCallException If called directly on the abstract root Enum.
     */
    public final static function only(array $targets): array {
        return self::filter($targets);
    }

    /**
     * Returns cached elements not matched by the array selectors accepted by only(), preserving name keys and order.
     * An empty array excludes nothing.
     *
     * Example:
     * Currency::except([Currency::JPY()]);
     * // ['USD' => Currency::USD(), 'EUR' => Currency::EUR()]
     * Currency::except([392]); // same result
     *
     * @param array<array-key, self|bool|float|int|string|null> $targets
     * @return array<string, static>
     * @throws RootEnumMethodCallException If called directly on the abstract root Enum.
     */
    public final static function except(array $targets): array {
        return self::reject($targets);
    }

    /**
     * Returns a lazy iterator over cached elements keyed by constant name in reflected constant order.
     * Element initialization may construct all elements when iteration first begins.
     *
     * Example:
     * iterator_to_array(Currency::iterate());
     * // ['JPY' => Currency::JPY(), 'USD' => Currency::USD(), 'EUR' => Currency::EUR()]
     *
     * @return Generator<string, static>
     * @throws RootEnumMethodCallException If called directly on the abstract root Enum.
     */
    public final static function iterate(): Generator {
        self::throwIfCalledViaRootEnum();

        $iterate = static function (): Generator {
            yield from static::elements();
        };

        return $iterate();
    }

    /**
     * Lazily yields matching elements with the same conditions, keys and order as filter().
     * Closure predicates are evaluated as iteration advances; element initialization is still collection-wide.
     *
     * Example:
     * iterator_to_array(Currency::iterateFilter([840]));
     * // ['USD' => Currency::USD()]
     *
     * @param (Closure(static): bool)|array<array-key, self|bool|float|int|string|null> $selector
     * @return Generator<string, static>
     * @throws RootEnumMethodCallException If called directly on the abstract root Enum.
     */
    public final static function iterateFilter(array|Closure $selector): Generator {
        $elements = static::iterate();
        $predicate = self::collectionPredicate($selector);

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
     * Lazily yields non-matching elements with the same conditions, keys and order as reject().
     * Closure predicates are evaluated as iteration advances; element initialization is still collection-wide.
     *
     * Example:
     * iterator_to_array(Currency::iterateReject([392]));
     * // ['USD' => Currency::USD(), 'EUR' => Currency::EUR()]
     *
     * @param (Closure(static): bool)|array<array-key, self|bool|float|int|string|null> $selector
     * @return Generator<string, static>
     * @throws RootEnumMethodCallException If called directly on the abstract root Enum.
     */
    public final static function iterateReject(array|Closure $selector): Generator {
        $elements = static::iterate();
        $predicate = self::collectionPredicate($selector);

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
     * Lazily yields matching elements with the same conditions, keys and order as only().
     * Element initialization is still collection-wide.
     *
     * Example:
     * iterator_to_array(Currency::iterateOnly([840]));
     * // ['USD' => Currency::USD()]
     *
     * @param array<array-key, self|bool|float|int|string|null> $targets
     * @return Generator<string, static>
     * @throws RootEnumMethodCallException If called directly on the abstract root Enum.
     */
    public final static function iterateOnly(array $targets): Generator {
        return self::iterateFilter($targets);
    }

    /**
     * Lazily yields non-matching elements with the same conditions, keys and order as except().
     * Element initialization is still collection-wide.
     *
     * Example:
     * iterator_to_array(Currency::iterateExcept([392]));
     * // ['USD' => Currency::USD(), 'EUR' => Currency::EUR()]
     *
     * @param array<array-key, self|bool|float|int|string|null> $targets
     * @return Generator<string, static>
     * @throws RootEnumMethodCallException If called directly on the abstract root Enum.
     */
    public final static function iterateExcept(array $targets): Generator {
        return self::iterateReject($targets);
    }

    /**
     * @param (Closure(static): bool)|array<array-key, self|bool|float|int|string|null> $condition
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
     * Returns a list of debug strings in reflected constant order.
     *
     * Example:
     * Currency::listDebugOutput();
     * // ['App\Currency::JPY => 392', 'App\Currency::USD => 840',
     * //  'App\Currency::EUR => 978']
     *
     * @return list<string>
     * @param string $delimiter Separator between the canonical name and exported constant value.
     * @throws RootEnumMethodCallException If called directly on the abstract root Enum.
     */
    public final static function listDebugOutput(string $delimiter = ' => '): array {
        return array_values(array_map(
            static fn(self $element): string => $element->debugOutput($delimiter),
            static::elements(),
        ));
    }

    /**
     * Returns a randomly selected cached element.
     *
     * Example:
     * Currency::random(); // e.g. Currency::USD()
     *
     * @return static
     * @throws \ValueError If no elements exist.
     * @throws RootEnumMethodCallException If called directly on the abstract root Enum.
     */
    public final static function random(): self {
        self::throwIfCalledViaRootEnum();

        return static::elements()[array_rand(static::elements())];
    }

    /**
     * Returns the number of reflected constants without constructing elements.
     *
     * Example:
     * Currency::count(); // 3
     *
     * @return int
     * @throws RootEnumMethodCallException If called directly on the abstract root Enum.
     */
    public final static function count(): int {
        self::throwIfCalledViaRootEnum();

        return count(static::constants());
    }

    /**
     * Checks whether the given constant name exists using PHP array-key lookup.
     *
     * Example:
     * Currency::has('JPY'); // true
     * Currency::has('jpy'); // false
     *
     * @param string $name
     * @return bool
     * @throws RootEnumMethodCallException If called directly on the abstract root Enum.
     */
    public final static function has(string $name): bool {
        self::throwIfCalledViaRootEnum();

        return array_key_exists($name, static::constants());
    }

    /**
     * Checks whether the original value is strictly equal to a declared constant value.
     * Unsupported input types simply do not match a valid enum.
     *
     * Example:
     * Currency::hasValue(392); // true
     * Currency::hasValue('392'); // false
     *
     * @param mixed $value
     * @return bool
     * @throws RootEnumMethodCallException If called directly on the abstract root Enum.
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

    /**
     * Alias of canonicalName().
     *
     * @see self::canonicalName()
     */
    public final function qualifiedName(): string {
        return $this->canonicalName();
    }

    /**
     * Alias of debugOutput().
     *
     * @see self::debugOutput()
     */
    public final function qualifiedInfo(string $delimiter = ' => '): string {
        return $this->debugOutput($delimiter);
    }

    /**
     * Returns the canonical names of all elements, in reflected constant order.
     *
     * Example:
     * Currency::qualifiedNames(); // ['App\\Currency::JPY', 'App\\Currency::USD', 'App\\Currency::EUR']
     *
     * @return list<string>
     * @throws RootEnumMethodCallException If called directly on the abstract root Enum.
     */
    public final static function qualifiedNames(): array {
        return array_values(array_map(
            static fn(self $element): string => $element->canonicalName(),
            static::elements(),
        ));
    }

    /**
     * Alias of listDebugOutput().
     *
     * @see self::listDebugOutput()
     * @return list<string>
     * @throws RootEnumMethodCallException If called directly on the abstract root Enum.
     */
    public final static function listQualifiedInfo(string $delimiter = ' => '): array {
        return static::listDebugOutput($delimiter);
    }

    /**
     * Alias of constants(): constant names mapped to original scalar/null values.
     *
     * @see self::constants()
     * @return array<string, bool|float|int|string|null>
     * @throws RootEnumMethodCallException If called directly on the abstract root Enum.
     */
    public final static function nameToValue(): array {
        return static::constants();
    }

    /**
     * Compatibility alias of elements(); returns class-based enum elements, not native cases.
     *
     * @see self::elements()
     * @return array<string, static>
     * @throws RootEnumMethodCallException If called directly on the abstract root Enum.
     */
    public final static function nameToCase(): array {
        return static::elements();
    }

    /**
     * Alias of elements(): constant names mapped to cached class-based enum elements.
     *
     * @see self::elements()
     * @return array<string, static>
     * @throws RootEnumMethodCallException If called directly on the abstract root Enum.
     */
    public final static function nameToElement(): array {
        return static::elements();
    }

    /**
     * Projects the existing value-to-element map to constant names, preserving its keys and checks.
     *
     * Example:
     * Currency::valueToName(); // [392 => 'JPY', 840 => 'USD', 978 => 'EUR']
     *
     * @return array<array-key, string>
     * @throws EnumDomainException If distinct values produce the same PHP array key.
     * @throws RootEnumMethodCallException If called directly on the abstract root Enum.
     */
    public final static function valueToName(): array {
        return array_map(static fn(self $element): string => $element->name(), static::valueToElement());
    }

    /**
     * Compatibility alias of valueToElement(); returns class-based enum elements, not native cases.
     *
     * @see self::valueToElement()
     * @return array<array-key, static>
     * @throws EnumDomainException If distinct values produce the same PHP array key.
     * @throws RootEnumMethodCallException If called directly on the abstract root Enum.
     */
    public final static function valueToCase(): array {
        return static::valueToElement();
    }
}
