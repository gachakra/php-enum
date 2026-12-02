<?php

declare(strict_types=1);

namespace Examples\ClassBased\Inheritance;

require_once __DIR__ . '/../../../vendor/autoload.php';

use Notonza\PhpEnumEx\ClassBased\Enum;

/**
 * @method static static READ()
 * @method static static WRITE()
 * @method static static EXECUTE()
 */
class FilePermission extends Enum {

    public const int READ    = 1 << 0;
    public const int WRITE   = 1 << 1;
    public const int EXECUTE = 1 << 2;

    public function isGrantedBy(int $mask): bool {
        $flag = $this->value();
        if (!is_int($flag)) {
            throw new \LogicException('Permission flag must be an integer');
        }

        return ($mask & $flag) === $flag;
    }

    /** @return array<string, static> */
    public static function granted(int $mask): array {
        return static::filter(
            fn (self $permission): bool
                => $permission->isGrantedBy($mask),
        );
    }

    /** @return array<string, static> */
    public static function denied(int $mask): array {
        return static::except(
            fn (self $permission): bool
                => $permission->isGrantedBy($mask),
        );
    }
}

/**
 * @method static static DELETE()
 * @method static static SHARE()
 */
final class ExtendedFilePermission extends FilePermission {

    public const int DELETE = 1 << 3;
    public const int SHARE  = 1 << 4;
}

$mask = ExtendedFilePermission::READ
      | ExtendedFilePermission::WRITE
      | ExtendedFilePermission::SHARE;

assert(ExtendedFilePermission::SHARE()->isGrantedBy($mask));
assert(!ExtendedFilePermission::DELETE()->isGrantedBy($mask));

$granted = ExtendedFilePermission::granted($mask);
$denied = ExtendedFilePermission::denied($mask);

assert(count($granted) === 3);
assert($granted['READ'] === ExtendedFilePermission::READ());
assert($granted['WRITE'] === ExtendedFilePermission::WRITE());
assert($granted['SHARE'] === ExtendedFilePermission::SHARE());
assert(count($denied) === 2);
assert($denied['EXECUTE'] === ExtendedFilePermission::EXECUTE());
assert($denied['DELETE'] === ExtendedFilePermission::DELETE());

// The original enum still exposes only its own permissions.
assert(FilePermission::granted($mask) === [
    'READ'  => FilePermission::READ(),
    'WRITE' => FilePermission::WRITE(),
]);
assert(FilePermission::denied($mask) === [
    'EXECUTE' => FilePermission::EXECUTE(),
]);
assert(!FilePermission::has('SHARE'));

assert(ExtendedFilePermission::granted(0) === []);
assert(ExtendedFilePermission::denied(0) === ExtendedFilePermission::elements());
