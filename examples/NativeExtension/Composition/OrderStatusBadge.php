<?php

declare(strict_types=1);

namespace Examples\NativeExtension\Composition;

require_once __DIR__ . '/../Presentation/OrderStatus.php';

use Examples\NativeExtension\Presentation\OrderStatus;
use Examples\NativeExtension\Presentation\OrderStatusPresentation;
use Notonza\PhpEnumEx\Extension\Case\EnumCase;

/** @extends EnumCase<OrderStatus> */
final readonly class OrderStatusBadge extends EnumCase {

    public function __construct(
        private OrderStatusPresentation $presentation,
    ) {
        parent::__construct($presentation->unwrap());
    }

    public function label(): string {
        return $this->presentation->label();
    }

    public function color(): string {
        return match ($this->unwrap()) {
            OrderStatus::Pending   => 'gray',
            OrderStatus::Paid      => 'green',
            OrderStatus::Shipped   => 'blue',
            OrderStatus::Cancelled => 'red',
        };
    }
}

$presentation = new OrderStatusPresentation(OrderStatus::Paid, 'ja');
$english = new OrderStatusPresentation(OrderStatus::Paid, 'en');

$badge = new OrderStatusBadge($presentation);
$englishBadge = new OrderStatusBadge($english);

assert($badge->label() === '支払い済み');
assert($englishBadge->label() === 'Paid');
assert($badge->color() === 'green');
assert($englishBadge->color() === 'green');
assert($badge->unwrap() === OrderStatus::Paid);
assert($badge->is($presentation));
assert($badge->is(OrderStatus::Paid));
assert($badge->is($englishBadge));
assert($badge->label() !== $englishBadge->label());

$pending = new OrderStatusBadge(new OrderStatusPresentation(OrderStatus::Pending, 'ja'));
assert($pending->color() === 'gray');
assert(!$badge->is($pending));

$shipped = new OrderStatusBadge(new OrderStatusPresentation(OrderStatus::Shipped, 'en'));
$cancelled = new OrderStatusBadge(new OrderStatusPresentation(OrderStatus::Cancelled, 'en'));
assert($shipped->color() === 'blue');
assert($cancelled->color() === 'red');
