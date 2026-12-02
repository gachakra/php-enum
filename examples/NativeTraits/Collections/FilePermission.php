<?php

declare(strict_types=1);

namespace Examples\NativeTraits\Collections;

require_once __DIR__ . '/../../../vendor/autoload.php';

use Notonza\PhpEnumEx\NativeTraits\BackedEnumCollections;

enum FilePermission: int {

    use BackedEnumCollections;

    case READ    = 1 << 0;
    case WRITE   = 1 << 1;
    case EXECUTE = 1 << 2;

    public function isGrantedBy(int $mask): bool {
        return ($mask & $this->value) === $this->value;
    }

    /** @return array<string, self> */
    public static function granted(int $mask): array {
        return self::filter(
            fn (self $permission): bool
                => $permission->isGrantedBy($mask),
        );
    }

    /** @return array<string, self> */
    public static function denied(int $mask): array {
        return self::except(
            fn (self $permission): bool
                => $permission->isGrantedBy($mask),
        );
    }
}

$mask = FilePermission::READ->value
      | FilePermission::WRITE->value;

assert(FilePermission::READ->isGrantedBy($mask));
assert(!FilePermission::EXECUTE->isGrantedBy($mask));
assert(FilePermission::granted($mask) === [
    'READ'  => FilePermission::READ,
    'WRITE' => FilePermission::WRITE,
]);
assert(FilePermission::denied($mask) === [
    'EXECUTE' => FilePermission::EXECUTE,
]);

assert(FilePermission::granted(0) === []);
assert(FilePermission::denied(0) === FilePermission::elements());
assert(FilePermission::granted($mask | FilePermission::EXECUTE->value) === FilePermission::elements());
assert(FilePermission::denied($mask | FilePermission::EXECUTE->value) === []);
