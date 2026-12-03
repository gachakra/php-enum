<?php

declare(strict_types=1);

namespace Notonza\PhpEnumEx\Extension\Composite;

use Closure;
use UnitEnum;

/** Reusable, immutable construction factory returned by EnumComposite::as(). */
final readonly class EnumCompositeBuilder {

    /**
     * @internal Obtain this factory from EnumComposite::as().
     * @param Closure(list<UnitEnum>): EnumComposite $factory
     */
    public function __construct(private Closure $factory) {}

    /**
     * Creates a standard composite using the selected policies.
     * The same factory can create multiple independent composites.
     *
     * The following example assumes App\Country::Japan and App\Country::France.
     *
     * Example:
     * $factory = EnumComposite::as(
     *     CompositeOrder::Insensitive,
     *     CompositeDuplicates::Remove,
     * );
     * $a = $factory->of(Country::Japan, Country::Japan);
     * $b = $factory->of(Country::France, Country::Japan);
     * $a->unwrap(); // [Country::Japan]
     * $b->unwrap(); // [Country::France, Country::Japan]
     */
    public function of(UnitEnum ...$cases): EnumComposite {
        return ($this->factory)(array_values($cases));
    }
}
