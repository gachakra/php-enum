<?php

declare(strict_types=1);

namespace Notonza\PhpEnumEx\EnumTraits;

use Closure;
use Notonza\PhpEnumEx\Internal\CaseFormatter;
use Notonza\PhpEnumEx\Internal\NativeCasePredicate;
use Notonza\PhpEnumEx\Internal\NativeCaseLookup;
use Notonza\PhpEnumEx\Internal\NativeCaseValue;
use Generator;
use UnitEnum;
use ValueError;

/** @phpstan-require-implements UnitEnum */
trait EnumCollections {

    /** @return array<string, static> */
    public static function elements(): array {
        $elements = [];
        foreach (static::cases() as $case) {
            $elements[$case->name] = $case;
        }

        return $elements;
    }

    /** @return list<string> */
    public static function names(): array {
        return array_keys(static::elements());
    }

    public static function count(): int {
        return count(static::cases());
    }

    public static function has(mixed $name): bool {
        return NativeCaseLookup::hasName(static::cases(), $name);
    }

    public static function of(mixed $name): static {
        return NativeCaseLookup::byName(static::cases(), $name)
            ?? throw new ValueError('Unknown enum case: ' . static::class . '::' . $name);
    }

    public static function fromName(mixed $name): static {
        return NativeCaseLookup::byName(static::cases(), $name)
            ?? throw new ValueError('Unknown enum case: ' . static::class . '::' . $name);
    }

    public static function tryFromName(mixed $name): ?static {
        return NativeCaseLookup::byName(static::cases(), $name);
    }

    /** @return list<int|string> */
    public static function values(): array {
        return array_map(NativeCaseValue::of(...), static::cases());
    }

    public static function hasValue(mixed $value): bool {
        return NativeCaseLookup::hasValue(static::cases(), $value);
    }

    public static function fromValue(mixed $value): static {
        return NativeCaseLookup::byValue(static::cases(), $value)
            ?? throw new ValueError('Unknown enum value for ' . static::class . ': ' . var_export($value, true));
    }

    public static function tryFromValue(mixed $value): ?static {
        return NativeCaseLookup::byValue(static::cases(), $value);
    }

    /**
     * PHP converts integer-like string keys to integers.
     * @return array<int|string, static>
     */
    public static function valueToElement(): array {
        return NativeCaseValue::map(static::cases());
    }

    /**
     * Preserves declaration order and case names. Array entries match by case identity
     * (including wrappers) or strictly equal logical value; other entries do not match.
     *
     * @param (Closure(static): bool)|array<array-key, mixed> $filtering
     * @return array<string, static>
     */
    public static function filter(Closure|array $filtering): array {
        return array_filter(static::elements(), NativeCasePredicate::fromCondition($filtering));
    }

    /**
     * Excludes matches using the same conditions as filter().
     *
     * @param (Closure(static): bool)|array<array-key, mixed> $excluding
     * @return array<string, static>
     */
    public static function except(Closure|array $excluding): array {
        $elements = static::elements();
        $predicate = NativeCasePredicate::fromCondition($excluding);

        return array_filter(
            $elements,
            static fn (UnitEnum $case): bool => !$predicate($case),
        );
    }

    /** @return Generator<string, static> */
    public static function iterate(): Generator {
        yield from static::elements();
    }

    /**
     * Lazily yields matches using the same conditions as filter().
     *
     * @param (Closure(static): bool)|array<array-key, mixed> $filtering
     * @return Generator<string, static>
     */
    public static function iterateFilter(Closure|array $filtering): Generator {
        $predicate = NativeCasePredicate::fromCondition($filtering);

        foreach (static::iterate() as $name => $case) {
            if ($predicate($case)) {
                yield $name => $case;
            }
        }
    }

    /**
     * Lazily yields non-matches using the same conditions as filter().
     *
     * @param (Closure(static): bool)|array<array-key, mixed> $excluding
     * @return Generator<string, static>
     */
    public static function iterateExcept(Closure|array $excluding): Generator {
        $predicate = NativeCasePredicate::fromCondition($excluding);

        foreach (static::iterate() as $name => $case) {
            if (!$predicate($case)) {
                yield $name => $case;
            }
        }
    }

    public static function random(): static {
        $cases = static::cases();

        return $cases[array_rand($cases)];
    }

    /** @return list<string> */
    public static function listDebugOutput(string $delimiter = ' => '): array {
        return array_map(
            static fn (UnitEnum $case): string => CaseFormatter::debugOutput($case, $delimiter),
            static::cases(),
        );
    }
}
