<?php

declare(strict_types=1);

namespace Examples\NativeExtension\Collections;

require_once __DIR__ . '/../../../vendor/autoload.php';

use Notonza\PhpEnumEx\Extension\Case\EnumCase;
use Notonza\PhpEnumEx\Extension\Collection\EnumCollection;

enum NoPermission {
}

enum FilePermission: int {
    case READ    = 1 << 0;
    case WRITE   = 1 << 1;
    case EXECUTE = 1 << 2;
}

/** @extends EnumCase<FilePermission> */
final readonly class PermissionCheck extends EnumCase {

    public function __construct(
        FilePermission $permission,
        private int    $mask,
    ) {
        parent::__construct($permission);
    }

    public function isGranted(): bool {
        $flag = $this->unwrap()->value;

        return ($this->mask & $flag) === $flag;
    }
}

$mask = FilePermission::READ->value
      | FilePermission::WRITE->value;

$permissions = EnumCollection::of(FilePermission::class);
assert(!$permissions->isEmpty());
assert($permissions->isNotEmpty());
assert($permissions->nameToValue() === ['READ' => 1, 'WRITE' => 2, 'EXECUTE' => 4]);
assert($permissions->valueToName() === [1 => 'READ', 2 => 'WRITE', 4 => 'EXECUTE']);
assert($permissions->nameToCase()['WRITE'] === FilePermission::WRITE);
assert($permissions->valueToCase()[2] === FilePermission::WRITE);
assert($permissions->qualifiedNames()[1] === FilePermission::class . '::WRITE');
assert($permissions->listQualifiedInfo(' = ')[1] === FilePermission::class . '::WRITE = 2');

$empty = EnumCollection::of(NoPermission::class);
assert($empty->isEmpty());
assert(!$empty->isNotEmpty());

$checks = $permissions->wrapCasesAs(
    fn (FilePermission $case)
        => new PermissionCheck($case, $mask),
);

assert($checks->nameToElement()['WRITE']->isGranted());
assert($checks->valueToElement()[2]->unwrap() === FilePermission::WRITE);

$granted = $checks->filter(
    fn (PermissionCheck $case): bool
        => $case->isGranted(),
);

$denied = $checks->reject(
    fn (PermissionCheck $case): bool
        => $case->isGranted(),
);

assert(array_keys($granted) === ['READ', 'WRITE']);
assert(array_keys($denied) === ['EXECUTE']);
assert($granted['READ']->unwrap() === FilePermission::READ);
assert($denied['EXECUTE']->unwrap() === FilePermission::EXECUTE);

$guest = $permissions->wrapCasesAs(
    fn (FilePermission $case)
        => new PermissionCheck($case, FilePermission::READ->value),
);

assert($checks->fromName('WRITE')->isGranted());
assert(!$guest->fromName('WRITE')->isGranted());
assert($checks->fromName('WRITE')->is($guest->fromName('WRITE')));
assert($permissions->fromName('WRITE')::class === EnumCase::class);

foreach ([0, 0b111, 0b1000, 0b1011] as $mask) {
    $view = $permissions->wrapCasesAs(
        fn (FilePermission $case)
            => new PermissionCheck($case, $mask),
    );
    $expected = array_filter(
        FilePermission::cases(),
        fn (FilePermission $case): bool
            => ($mask & $case->value) === $case->value,
    );
    assert(array_values(array_map(
        fn (PermissionCheck $case): FilePermission => $case->unwrap(),
        $view->filter(fn (PermissionCheck $case): bool => $case->isGranted()),
    )) === array_values($expected));
}
