<?php

declare(strict_types=1);

namespace EnumExStaticAnalysis;

use Closure;
use Notonza\PhpEnumEx\Extension\Case\EnumCase;
use Notonza\PhpEnumEx\Extension\Collection\EnumCollection;
use function PHPStan\Testing\assertType;

enum Status {
    case Pending;
    case Paid;
}

/** @extends EnumCase<Status> */
final readonly class LocalizedStatus extends EnumCase {
    public function __construct(Status $case, private string $locale) {
        parent::__construct($case);
    }

    public function label(): string {
        return $this->locale . ':' . $this->name();
    }
}

/** @extends EnumCollection<Status, LocalizedStatus> */
final readonly class LocalizedCollection extends EnumCollection {
    public function __construct(string $locale) {
        parent::__construct(
            Status::class,
            static fn (Status $case) => new LocalizedStatus($case, $locale),
        );
    }
}

/** @param Closure(Status): LocalizedStatus $factory */
function checkFactory(Closure $factory): void {
    $collection = EnumCollection::of(Status::class)->wrapCasesAs($factory);
    assertType('EnumExStaticAnalysis\LocalizedStatus', $collection->fromName('Paid'));
    assertType('EnumExStaticAnalysis\Status', $collection->fromName('Paid')->unwrap());
}

$default = EnumCollection::of(Status::class);
assertType('Notonza\PhpEnumEx\Extension\Case\EnumCase<EnumExStaticAnalysis\Status>', $default->fromName('Paid'));
assertType('EnumExStaticAnalysis\Status', $default->fromName('Paid')->unwrap());

$explicit = $default->wrapCasesAs(EnumCase::of(...));
assertType('Notonza\PhpEnumEx\Extension\Case\EnumCase<EnumExStaticAnalysis\Status>', $explicit->fromName('Paid'));
assertType('EnumExStaticAnalysis\Status', $explicit->fromName('Paid')->unwrap());

$custom = EnumCollection::of(Status::class)->wrapCasesAs(static fn (Status $case) => new LocalizedStatus($case, 'ja'));
assertType('EnumExStaticAnalysis\LocalizedStatus', $custom->fromName('Paid'));
assertType('EnumExStaticAnalysis\Status', $custom->fromName('Paid')->unwrap());
assertType('EnumExStaticAnalysis\LocalizedStatus|null', $custom->tryFromValue('Paid'));

assertType('array<string, EnumExStaticAnalysis\LocalizedStatus>', $custom->filter(['Paid']));
assertType('EnumExStaticAnalysis\Status', $custom->fromName('Paid')->unwrap());

foreach ($custom as $element) {
    assertType('EnumExStaticAnalysis\LocalizedStatus', $element);
}

assertType('EnumExStaticAnalysis\LocalizedStatus', (new LocalizedCollection('ja'))->fromName('Paid'));

assertType('array<string, EnumExStaticAnalysis\LocalizedStatus>', $custom->only(targets: ['Paid']));
assertType('array<string, EnumExStaticAnalysis\LocalizedStatus>', $custom->except(targets: ['Paid']));
assertType('array<string, EnumExStaticAnalysis\LocalizedStatus>', $custom->reject(selector: static fn (LocalizedStatus $case): bool => $case->label() === 'ja:Paid'));
foreach ($custom->iterateOnly(['Paid']) as $element) {
    assertType('EnumExStaticAnalysis\LocalizedStatus', $element);
}
foreach ($custom->iterateReject(['Paid']) as $element) {
    assertType('EnumExStaticAnalysis\LocalizedStatus', $element);
}

assertType('array<string, EnumExStaticAnalysis\\Status>', $custom->nameToCase());
assertType('array<int|string, EnumExStaticAnalysis\\Status>', $custom->valueToCase());
assertType('array<string, EnumExStaticAnalysis\\LocalizedStatus>', $custom->nameToElement());
assertType('array<int|string, EnumExStaticAnalysis\\LocalizedStatus>', $custom->valueToElement());
assertType('array<string, int|string>', $custom->nameToValue());
assertType('array<int|string, string>', $custom->valueToName());
assertType('list<string>', $custom->qualifiedNames());
assertType('list<string>', $custom->listQualifiedInfo());
