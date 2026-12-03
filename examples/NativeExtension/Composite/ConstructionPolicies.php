<?php

declare(strict_types=1);

namespace Examples\NativeExtension\Composite;

require_once __DIR__ . '/../../../vendor/autoload.php';

use InvalidArgumentException;
use LogicException;
use Notonza\PhpEnumEx\Extension\Composite\CompositeDuplicates;
use Notonza\PhpEnumEx\Extension\Composite\CompositeOrder;
use Notonza\PhpEnumEx\Extension\Composite\EnumComposite;

enum WorkflowStep {
    case Prepare;
    case Validate;
    case Publish;
}

enum PackageItem {
    case Charger;
    case Cable;
    case Adapter;
}

enum NotificationChannel {
    case Email;
    case Sms;
    case Push;
}

// Sensitive + Remove: merge an ordered workflow without repeating a step.

$baseSteps = [
    WorkflowStep::Prepare,
    WorkflowStep::Validate,
];

$additionalSteps = [
    WorkflowStep::Validate,
    WorkflowStep::Publish,
];

$mergeWorkflow = EnumComposite::as(
    CompositeOrder::Sensitive,
    CompositeDuplicates::Remove,
);

$workflow = $mergeWorkflow->of(...$baseSteps, ...$additionalSteps);

assert($workflow->unwrap() === [
    WorkflowStep::Prepare,
    WorkflowStep::Validate,
    WorkflowStep::Publish,
]);

$reordered = $mergeWorkflow->of(
    WorkflowStep::Prepare,
    WorkflowStep::Publish,
    WorkflowStep::Validate,
);

assert(!$workflow->equals($reordered));
assert($workflow->equalsIgnoringOrder($reordered));

// Sensitive + Reject: validate an explicitly configured workflow.
// Unlike merging, a repeated step here is a configuration error.

$validateWorkflow = EnumComposite::as(
    CompositeOrder::Sensitive,
    CompositeDuplicates::Reject,
);

$configured = $validateWorkflow->of(
    WorkflowStep::Prepare,
    WorkflowStep::Validate,
    WorkflowStep::Publish,
);

assert($configured->equals($workflow));

try {
    $validateWorkflow->of(
        WorkflowStep::Prepare,
        WorkflowStep::Validate,
        WorkflowStep::Prepare,
    );
    throw new LogicException('Expected duplicate workflow step rejection');
} catch (InvalidArgumentException) {
    // Report the configuration error rather than silently removing a step.
}

// The same immutable builder can still be used after rejected input.
assert($validateWorkflow->of(...$baseSteps)->equals(EnumComposite::of(...$baseSteps)));

// Insensitive + Preserve: compare package contents, including quantities.

$package = EnumComposite::as(
    CompositeOrder::Insensitive,
    CompositeDuplicates::Preserve,
);

$expected = $package->of(
    PackageItem::Charger,
    PackageItem::Cable,
    PackageItem::Cable,
);

$packed = $package->of(
    PackageItem::Cable,
    PackageItem::Charger,
    PackageItem::Cable,
);

$missingCable = $package->of(
    PackageItem::Charger,
    PackageItem::Cable,
);

assert($expected->equals($packed));
assert(!$expected->equalsExactly($packed));
assert(!$expected->equals($missingCable));
assert($packed->hasAll(PackageItem::Cable, PackageItem::Cable));
assert(!$packed->hasAll(PackageItem::Cable, PackageItem::Cable, PackageItem::Cable));
assert(!$packed->has(PackageItem::Adapter));
assert($packed->at(0) === PackageItem::Cable);

// Insensitive + Reject: validate a set of configured notification channels.
// Channel order is not part of the configuration's meaning.

$validateChannels = EnumComposite::as(
    CompositeOrder::Insensitive,
    CompositeDuplicates::Reject,
);

$channels = $validateChannels->of(
    NotificationChannel::Email,
    NotificationChannel::Push,
);

$sameChannels = $validateChannels->of(
    NotificationChannel::Push,
    NotificationChannel::Email,
);

assert($channels->equals($sameChannels));
assert(!$channels->equalsExactly($sameChannels));
assert(!$channels->has(NotificationChannel::Sms));

try {
    $validateChannels->of(
        NotificationChannel::Email,
        NotificationChannel::Push,
        NotificationChannel::Email,
    );
    throw new LogicException('Expected duplicate notification channel rejection');
} catch (InvalidArgumentException) {
    // Reject duplicate entries in the explicitly configured channel set.
}

// Different construction policies can yield the same structural value.

$mergedChannels = EnumComposite::as(
    CompositeOrder::Insensitive,
    CompositeDuplicates::Remove,
)->of(
    NotificationChannel::Email,
    NotificationChannel::Push,
    NotificationChannel::Email,
);

assert($channels->equals($mergedChannels));

// An identical sequence with a different order policy is not equal by equals().
$orderedChannels = EnumComposite::of(...$channels->unwrap());

assert(!$channels->equals($orderedChannels));
assert($channels->equalsExactly($orderedChannels));
assert($channels->equalsIgnoringOrder($orderedChannels));
