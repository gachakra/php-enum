<?php

declare(strict_types=1);

namespace Examples\NativeTraits\Collections;

require_once __DIR__ . '/../../../vendor/autoload.php';

use Notonza\PhpEnum\NativeTraits\BackedEnumCollections;
use Notonza\PhpEnum\NativeTraits\EnumCollections;
use Notonza\PhpEnum\NativeTraits\EnumMethods;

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
assert(DayOfWeek::Monday->debugOutput() === DayOfWeek::class . '::Monday');

assert(OrderStatus::values() === ['pending', 'paid', 'shipped']);
assert(OrderStatus::fromValue('paid') === OrderStatus::Paid);
assert(OrderStatus::hasValue('pending'));
assert(OrderStatus::filter(['paid', OrderStatus::Pending]) === [
    'Pending' => OrderStatus::Pending,
    'Paid' => OrderStatus::Paid,
]);
assert(iterator_to_array(OrderStatus::iterateExcept(
    static fn (OrderStatus $case): bool => $case->is(OrderStatus::Shipped),
)) === [
    'Pending' => OrderStatus::Pending,
    'Paid' => OrderStatus::Paid,
]);
assert(OrderStatus::Paid->debugOutput() === OrderStatus::class . "::Paid => 'paid'");
