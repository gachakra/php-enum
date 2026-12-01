<?php

declare(strict_types=1);

namespace Examples\NativeExtension\Inheritance;

require_once __DIR__ . '/../../../vendor/autoload.php';

use BackedEnum;
use Notonza\PhpEnumEx\NativeExtension\BackedEnumExtension;

enum ArticlePermission: int {
    case Read   = 1;
    case Write  = 2;
    case Manage = 3;
}

enum UserPermission: int {
    case View  = 1;
    case Edit  = 2;
    case Admin = 3;
}

/**
 * Illustrative hierarchical permission model.
 *
 * @template TCase of BackedEnum
 * @extends BackedEnumExtension<TCase>
 */
abstract readonly class PermissionPolicy extends BackedEnumExtension {

    abstract public function level(): int;

    final public function allows(int $requiredLevel): bool {
        return $this->level() >= $requiredLevel;
    }

    final public function isReadOnly(): bool {
        return $this->level() === 1;
    }
}

/** @extends PermissionPolicy<ArticlePermission> */
final readonly class ArticleAccess extends PermissionPolicy {

    public static function from(ArticlePermission $permission): self {
        return new self($permission);
    }

    public function level(): int {
        return $this->unwrap()->value;
    }

    public function canPublish(): bool {
        return $this->allows(ArticlePermission::Manage->value);
    }
}

/** @extends PermissionPolicy<UserPermission> */
final readonly class UserAccess extends PermissionPolicy {

    public static function from(UserPermission $permission): self {
        return new self($permission);
    }

    public function level(): int {
        return $this->unwrap()->value;
    }

    public function canDeleteUser(): bool {
        return $this->allows(UserPermission::Admin->value);
    }
}

$article = ArticleAccess::from(ArticlePermission::Write);
$user = UserAccess::from(UserPermission::Admin);

assert($article->allows(2));
assert(!$article->canPublish());
assert(!$article->isReadOnly());
assert($user->canDeleteUser());
assert($user->allows(3));
assert($article->isNot(UserPermission::Edit)); // Equal backing values, different cases.
