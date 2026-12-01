<?php

declare(strict_types=1);

namespace Gachakra\PhpEnum\Traits;

use BackedEnum;
use Closure;
use Gachakra\PhpEnum\Internal\CaseFormatter;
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
        $elements = static::elements();
        if ($filtering instanceof Closure) {
            return array_filter($elements, $filtering);
        }

        return array_filter($elements, static function (UnitEnum $case) use ($filtering): bool {
            foreach ($filtering as $candidate) {
                if ($case === $candidate
                    || ($case instanceof BackedEnum && $case->value === $candidate)) {
                    return true;
                }
            }

            return false;
        });
    }

    /** @return Generator<string, static> */
    public static function iterate(): Generator {
        foreach (static::cases() as $case) {
            yield $case->name => $case;
        }
    }

    /**
     * @param Closure(static): bool $excluding
     * @return Generator<string, static>
     */
    public static function iterateExcept(Closure $excluding): Generator {
        foreach (static::iterate() as $name => $case) {
            if (!$excluding($case)) {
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
