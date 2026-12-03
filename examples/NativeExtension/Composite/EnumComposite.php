<?php

declare(strict_types=1);

namespace Examples\NativeExtension\Composite;

require_once __DIR__ . '/../../../vendor/autoload.php';

use InvalidArgumentException;
use Notonza\PhpEnumEx\Extension\Composite\CompositeDuplicates;
use Notonza\PhpEnumEx\Extension\Composite\CompositeOrder;
use Notonza\PhpEnumEx\Extension\Composite\EnumComposite;

enum Country {
    case Japan;
    case France;
}

enum OrderStatus {
    case Pending;
    case Paid;
}

enum UserRole {
    case Admin;
    case Guest;
}

enum Requirement {
    case IdentityVerification;
    case AgeVerification;
    case AddressVerification;
}

final readonly class OrderStatusPolicy extends EnumComposite {

    public function __construct(
        public OrderStatus $status,
        public UserRole    $role,
    ) {
        parent::__construct(
            CompositeOrder::Insensitive,
            CompositeDuplicates::Reject,
            $status,
            $role,
        );
    }

    public function canCancel(): bool {
        return match ([$this->status, $this->role]) {
            [OrderStatus::Pending, UserRole::Admin] => true,
            [OrderStatus::Pending, UserRole::Guest] => true,
            [OrderStatus::Paid, UserRole::Admin]    => true,
            default                                 => false,
        };
    }
}

$route = EnumComposite::of(Country::Japan, Country::France, Country::Japan);

assert($route->unwrap() === [Country::Japan, Country::France, Country::Japan]);
assert(count($route) === 3);
assert(!$route->isEmpty());
assert($route->isNotEmpty());

$empty = EnumComposite::of();
assert($empty->isEmpty());
assert(!$empty->isNotEmpty());
assert(!$empty->hasAny());
assert($empty->hasAll());

assert($route->at(1) === Country::France);
assert(iterator_to_array($route) === $route->unwrap());
assert($route->hasAll(Country::Japan, Country::Japan));

$defaultRequirements = [
    Requirement::IdentityVerification,
    Requirement::AgeVerification,
];

$regionalRequirements = [
    Requirement::IdentityVerification,
    Requirement::AddressVerification,
];

$requirements = EnumComposite::as(
    CompositeOrder::Insensitive,
    CompositeDuplicates::Remove,
)->of(
    ...$defaultRequirements,
    ...$regionalRequirements,
);

assert(count($requirements) === 3);
assert($requirements->hasAll(Requirement::IdentityVerification, Requirement::AddressVerification));

$policy = new OrderStatusPolicy(OrderStatus::Paid, UserRole::Admin);
$guest  = new OrderStatusPolicy(OrderStatus::Paid, UserRole::Guest);

assert($policy->canCancel());
assert(!$guest->canCancel());
assert(!$policy->equals($guest));

$reversed = EnumComposite::as(CompositeOrder::Insensitive)->of(UserRole::Admin, OrderStatus::Paid);
assert($policy->equals($reversed));
assert(!$policy->equalsExactly($reversed));
assert($policy->equalsIgnoringOrder($reversed));

$result = match ($policy->unwrap()) {
    [OrderStatus::Paid, UserRole::Admin] => 'refund',
    default                              => 'deny',
};

assert($result === 'refund');

try {
    EnumComposite::as(duplicates: CompositeDuplicates::Reject)->of(Country::Japan, Country::Japan);
    throw new \LogicException('Expected duplicate rejection');
} catch (InvalidArgumentException) {
    // The duplicate was rejected rather than silently removed.
}
