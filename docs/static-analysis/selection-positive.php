<?php

declare(strict_types=1);

namespace EnumExSelectionStaticAnalysis;

use Notonza\PhpEnumEx\ClassBased\Enum;
use Notonza\PhpEnumEx\EnumTraits\EnumCollections;
use function PHPStan\Testing\assertType;

enum Colour {
    use EnumCollections;

    case Red;
    case Blue;
}

enum EmptyColour {
    use EnumCollections;
}

assertType('array<string, EnumExSelectionStaticAnalysis\Colour>', Colour::only(targets: ['Red']));
assertType('array<string, EnumExSelectionStaticAnalysis\Colour>', Colour::except(targets: ['Red']));
foreach (Colour::iterateOnly(['Red']) as $name => $case) {
    assertType('string', $name);
    assertType('EnumExSelectionStaticAnalysis\Colour', $case);
}
foreach (Colour::iterateExcept(['Red']) as $name => $case) {
    assertType('string', $name);
    assertType('EnumExSelectionStaticAnalysis\Colour', $case);
}

EmptyColour::only([]);
EmptyColour::except([]);
iterator_to_array(EmptyColour::iterateOnly([]));
iterator_to_array(EmptyColour::iterateExcept([]));

final class First extends Enum {
    public const int ZERO = 0;
    public const int ONE  = 1;
}

final class Second extends Enum {
    public const int ZERO = 0;
}

$targets = [Second::fromValue(0), 0];
assertType('array<string, EnumExSelectionStaticAnalysis\First>', First::only($targets));
assertType('array<string, EnumExSelectionStaticAnalysis\First>', First::except($targets));
assertType('array<string, EnumExSelectionStaticAnalysis\First>', First::filter($targets));
assertType('array<string, EnumExSelectionStaticAnalysis\First>', First::reject($targets));
foreach (First::iterateOnly($targets) as $element) {
    assertType('EnumExSelectionStaticAnalysis\First', $element);
}
foreach (First::iterateExcept($targets) as $element) {
    assertType('EnumExSelectionStaticAnalysis\First', $element);
}
foreach (First::iterateFilter($targets) as $element) {
    assertType('EnumExSelectionStaticAnalysis\First', $element);
}
foreach (First::iterateReject($targets) as $element) {
    assertType('EnumExSelectionStaticAnalysis\First', $element);
}

assertType('array<string, EnumExSelectionStaticAnalysis\\Colour>', Colour::nameToCase());
assertType('array<int|string, EnumExSelectionStaticAnalysis\\Colour>', Colour::valueToCase());
assertType('array<string, int|string>', Colour::nameToValue());
assertType('array<int|string, string>', Colour::valueToName());
assertType('list<string>', Colour::qualifiedNames());
assertType('list<string>', Colour::listQualifiedInfo());
