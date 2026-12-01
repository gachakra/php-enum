<?php

declare(strict_types=1);

namespace Notonza\PhpEnumEx\NativeTraits;

use BackedEnum;
use Closure;
use Notonza\PhpEnumEx\Internal\CaseFormatter;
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
     * Preserves declaration order and case names. Raw values match backed cases strictly.
     *
     * @param (Closure(static): bool)|array<array-key, UnitEnum|int|string> $filtering
     * @return array<string, static>
     */
    public static function filter(Closure|array $filtering): array {
        return array_filter(static::elements(), self::collectionPredicate($filtering));
    }

    /**
     * @param (Closure(static): bool)|array<array-key, UnitEnum|int|string> $excluding
     * @return array<string, static>
     */
    public static function except(Closure|array $excluding): array {
        $elements = static::elements();
        $predicate = self::collectionPredicate($excluding);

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
     * @param (Closure(static): bool)|array<array-key, UnitEnum|int|string> $filtering
     * @return Generator<string, static>
     */
    public static function iterateFilter(Closure|array $filtering): Generator {
        $predicate = self::collectionPredicate($filtering);

        foreach (static::iterate() as $name => $case) {
            if ($predicate($case)) {
                yield $name => $case;
            }
        }
    }

    /**
     * @param (Closure(static): bool)|array<array-key, UnitEnum|int|string> $excluding
     * @return Generator<string, static>
     */
    public static function iterateExcept(Closure|array $excluding): Generator {
        $predicate = self::collectionPredicate($excluding);

        foreach (static::iterate() as $name => $case) {
            if (!$predicate($case)) {
                yield $name => $case;
            }
        }
    }

    /**
     * @param (Closure(static): bool)|array<array-key, UnitEnum|int|string> $condition
     * @return Closure(static): bool
     */
    private static function collectionPredicate(Closure|array $condition): Closure {
        if ($condition instanceof Closure) {
            return $condition;
        }

        return static function (UnitEnum $case) use ($condition): bool {
            foreach ($condition as $candidate) {
                if ($case === $candidate
                    || ($case instanceof BackedEnum && $case->value === $candidate)) {
                    return true;
                }
            }

            return false;
        };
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
