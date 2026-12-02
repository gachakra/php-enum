<?php

declare(strict_types=1);

namespace Examples\NativeTraits\Collections;

require_once __DIR__ . '/../../../vendor/autoload.php';

use Notonza\PhpEnumEx\NativeTraits\BackedEnumCollections;
use Notonza\PhpEnumEx\NativeTraits\EnumCollections;
use Notonza\PhpEnumEx\NativeTraits\EnumMethods;

enum DayOfWeek {
    use EnumCollections;
    use EnumMethods;

    case Monday;
    case Tuesday;
    case Wednesday;
}

enum OrderStatus: string {
    use BackedEnumCollections;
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
assert(DayOfWeek::Monday->debugOutput() === DayOfWeek::class . '::Monday');

assert(OrderStatus::values() === ['pending', 'paid', 'shipped']);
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
assert(OrderStatus::Paid->debugOutput() === OrderStatus::class . "::Paid => 'paid'");
