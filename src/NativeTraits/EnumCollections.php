<?php

declare(strict_types=1);

namespace Notonza\PhpEnumEx\NativeTraits;

use Closure;
use Notonza\PhpEnumEx\Internal\CaseFormatter;
use Notonza\PhpEnumEx\Internal\NativeCasePredicate;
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

    public static function has(string $name): bool {
        return array_key_exists($name, static::elements());
    }

    public static function of(string $name): static {
        return static::elements()[$name]
            ?? throw new ValueError('Unknown enum case: ' . static::class . '::' . $name);
    }

    /**
     * Preserves declaration order and case names. Array entries match by case identity
     * or strictly equal backing value; other entries do not match.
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
