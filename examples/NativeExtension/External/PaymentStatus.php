<?php

declare(strict_types=1);

namespace Examples\NativeExtension\External\Vendor {

    // Simulated third-party SDK: application code cannot modify this enum.
    enum PaymentStatus: string {
        case Succeeded  = 'succeeded';
        case Processing = 'processing';
        case Failed     = 'failed';
        case Refunded   = 'refunded';
    }
}

namespace Examples\NativeExtension\External {

    require_once __DIR__ . '/../../../vendor/autoload.php';

    use Examples\NativeExtension\External\Vendor\PaymentStatus;
    use Notonza\PhpEnumEx\NativeExtension\BackedEnumCase;

    /** @extends BackedEnumCase<PaymentStatus> */
    final readonly class PaymentStatusPolicy extends BackedEnumCase {

        public static function from(PaymentStatus $status): self {
            return new self($status);
        }

        public function isCompleted(): bool {
            return match ($this->unwrap()) {
                PaymentStatus::Succeeded, PaymentStatus::Refunded => true,
                PaymentStatus::Processing, PaymentStatus::Failed  => false,
            };
        }

        public function requiresNotification(): bool {
            return match ($this->unwrap()) {
                PaymentStatus::Succeeded, PaymentStatus::Failed    => true,
                PaymentStatus::Processing, PaymentStatus::Refunded => false,
            };
        }
    }

    $policy = PaymentStatusPolicy::from(PaymentStatus::Failed);

    assert(!$policy->isCompleted());
    assert($policy->requiresNotification());
    assert($policy->unwrap() === PaymentStatus::Failed);
}
