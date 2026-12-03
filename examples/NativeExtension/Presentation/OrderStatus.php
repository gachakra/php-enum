<?php

declare(strict_types=1);

namespace Examples\NativeExtension\Presentation;

require_once __DIR__ . '/../../../vendor/autoload.php';

use DomainException;
use Notonza\PhpEnumEx\Extension\Case\EnumCase;
use Notonza\PhpEnumEx\Extension\Collection\EnumCollection;

enum OrderStatus {
    case Pending;
    case Paid;
    case Shipped;
    case Cancelled;

    public function canCancel(): bool {
        return $this === self::Pending || $this === self::Paid;
    }
}

/** @extends EnumCase<OrderStatus> */
final readonly class OrderStatusPresentation extends EnumCase {

    public function __construct(OrderStatus $status, private string $locale) {
        parent::__construct($status);
    }

    public function label(): string {
        return match ($this->locale) {
            'ja'    => match ($this->unwrap()) {
                OrderStatus::Pending   => '支払い待ち',
                OrderStatus::Paid      => '支払い済み',
                OrderStatus::Shipped   => '発送済み',
                OrderStatus::Cancelled => 'キャンセル済み',
            },
            'en'    => match ($this->unwrap()) {
                OrderStatus::Pending   => 'Pending',
                OrderStatus::Paid      => 'Paid',
                OrderStatus::Shipped   => 'Shipped',
                OrderStatus::Cancelled => 'Cancelled',
            },
            default => throw new DomainException('Unsupported locale: ' . $this->locale),
        };
    }

    public function color(): string {
        return match ($this->unwrap()) {
            OrderStatus::Pending   => 'yellow',
            OrderStatus::Paid      => 'blue',
            OrderStatus::Shipped   => 'green',
            OrderStatus::Cancelled => 'gray',
        };
    }

    public function __toString(): string {
        return $this->label();
    }
}

$status = OrderStatus::Paid;
$ja     = new OrderStatusPresentation($status, 'ja');
$en     = new OrderStatusPresentation($status, 'en');

assert($status->canCancel());
assert($ja->label() === '支払い済み');
assert($en->label() === 'Paid');
assert($ja->color() === 'blue');
assert($ja->is($en)); // Same case, different presentation state.
assert($ja->unwrap() === $status);

$statuses = EnumCollection::of(OrderStatus::class);
$japanese = $statuses->wrapCasesAs(
    static fn (OrderStatus $case)
        => new OrderStatusPresentation($case, 'ja'),
);
$english = $statuses->wrapCasesAs(
    static fn (OrderStatus $case)
        => new OrderStatusPresentation($case, 'en'),
);

assert($statuses->fromValue('Paid')->value() === 'Paid');
assert((string) $japanese->fromName('Paid') === '支払い済み');
assert($english->fromName('Paid')->label() === 'Paid');
assert($japanese->fromName('Paid')->is($english->fromName('Paid')));
assert($japanese->fromName('Paid')->is($en));
