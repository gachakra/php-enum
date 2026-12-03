<?php

declare(strict_types=1);

namespace Examples\NativeTraits\Collections;

require_once __DIR__ . '/../../../vendor/autoload.php';

use Notonza\PhpEnumEx\EnumTraits\EnumCollections;
use Notonza\PhpEnumEx\EnumTraits\EnumMethods;

enum DayOfWeek {
    use EnumCollections;
    use EnumMethods;

    case Monday;
    case Tuesday;
    case Wednesday;
}

enum OrderStatus: string {
    use EnumCollections;
    use EnumMethods;

    case Pending = 'pending';
    case Paid    = 'paid';
    case Shipped = 'shipped';
}

assert(DayOfWeek::names() === ['Monday', 'Tuesday', 'Wednesday']);
assert(DayOfWeek::of('Monday')->is(DayOfWeek::Monday));
assert(DayOfWeek::count() === 3);
assert(DayOfWeek::filter([DayOfWeek::Tuesday]) === ['Tuesday' => DayOfWeek::Tuesday]);
assert(DayOfWeek::except([DayOfWeek::Tuesday]) === [
    'Monday' => DayOfWeek::Monday,
    'Wednesday' => DayOfWeek::Wednesday,
]);
assert(DayOfWeek::Monday->qualifiedInfo() === DayOfWeek::class . '::Monday');

assert(OrderStatus::values() === ['pending', 'paid', 'shipped']);
assert(OrderStatus::nameToValue() === ['Pending' => 'pending', 'Paid' => 'paid', 'Shipped' => 'shipped']);
assert(OrderStatus::valueToName() === ['pending' => 'Pending', 'paid' => 'Paid', 'shipped' => 'Shipped']);
assert(OrderStatus::nameToCase()['Paid'] === OrderStatus::Paid);
assert(OrderStatus::valueToCase()['paid'] === OrderStatus::Paid);
assert(OrderStatus::qualifiedNames() === [
    OrderStatus::class . '::Pending',
    OrderStatus::class . '::Paid',
    OrderStatus::class . '::Shipped',
]);
assert(OrderStatus::listQualifiedInfo(' = ')[1] === OrderStatus::class . "::Paid = 'paid'");
assert(OrderStatus::fromValue('paid') === OrderStatus::Paid);
assert(OrderStatus::hasValue('pending'));
assert(OrderStatus::filter(['paid', OrderStatus::Pending]) === [
    'Pending' => OrderStatus::Pending,
    'Paid' => OrderStatus::Paid,
]);
assert(iterator_to_array(OrderStatus::iterateFilter(
    static fn (OrderStatus $case): bool => $case->is(OrderStatus::Paid),
)) === ['Paid' => OrderStatus::Paid]);
assert(iterator_to_array(OrderStatus::iterateExcept([
    OrderStatus::Shipped,
])) === [
    'Pending' => OrderStatus::Pending,
    'Paid' => OrderStatus::Paid,
]);
assert(OrderStatus::Paid->qualifiedInfo() === OrderStatus::class . "::Paid => 'paid'");

assert(OrderStatus::only(['paid']) === ['Paid' => OrderStatus::Paid]);
assert(OrderStatus::reject(static fn (OrderStatus $case): bool => $case->is(OrderStatus::Paid)) === [
    'Pending' => OrderStatus::Pending,
    'Shipped' => OrderStatus::Shipped,
]);
assert(iterator_to_array(OrderStatus::iterateOnly(['paid'])) === OrderStatus::only(['paid']));
assert(iterator_to_array(OrderStatus::iterateReject(['paid'])) === OrderStatus::except(['paid']));
