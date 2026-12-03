<?php

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use Notonza\PhpEnumEx\EnumTraits\EnumCollections;

$report = json_decode(file_get_contents($argv[1]), true, flags: JSON_THROW_ON_ERROR);
$trait = new ReflectionClass(EnumCollections::class);
$traitPath = $trait->getFileName();
$legacy = [
    'of' => ['binaryOp.invalid'],
    'fromName' => ['binaryOp.invalid'],
    'names' => ['return.type'],
    'random' => ['return.type', 'offsetAccess.notFound'],
    'iterate' => ['foreach.emptyArray', 'generator.keyType'],
    'iterateFilter' => ['foreach.emptyArray', 'generator.keyType'],
    'iterateReject' => ['foreach.emptyArray', 'generator.keyType'],
];

// PHPStan 2.3.7 specializes the map callback to never for this empty consumer.
// The callback is never executed at runtime. Keep the exception specific to
// this consumer, method, diagnostic identifier and exact message.
$valueToName = $trait->getMethod('valueToName');
$emptyColourPath = $traitPath . ' (in context of class EnumExSelectionStaticAnalysis\\EmptyColour)';

$failed = $report['totals']['errors'] !== 0;
foreach ($report['errors'] as $error) {
    fwrite(STDERR, $error . PHP_EOL);
}
foreach ($report['files'] as $path => $file) {
    foreach ($file['messages'] as $diagnostic) {
        $known = false;
        if (str_starts_with($path, $traitPath)) {
            foreach ($legacy as $method => $identifiers) {
                if (!in_array($method, ['of', 'fromName'], true)
                    && !str_ends_with($path, '\\EmptyColour)')) {
                    continue;
                }
                $reflection = $trait->getMethod($method);
                if ($diagnostic['line'] >= $reflection->getStartLine()
                    && $diagnostic['line'] <= $reflection->getEndLine()
                    && in_array($diagnostic['identifier'] ?? '', $identifiers, true)) {
                    $known = true;
                    break;
                }
            }
        }
        $emptyMapFalsePositive = $path === $emptyColourPath
            && $diagnostic['line'] >= $valueToName->getStartLine()
            && $diagnostic['line'] <= $valueToName->getEndLine()
            && ($diagnostic['identifier'] ?? '') === 'return.type'
            && $diagnostic['message'] === 'Anonymous function should return string but returns mixed.';
        echo $emptyMapFalsePositive ? '[known false positive] ' : ($known ? '[pre-existing] ' : '[unexpected] ');
        $known = $known || $emptyMapFalsePositive;
        echo $path, ':', $diagnostic['line'], ': [', $diagnostic['identifier'] ?? 'unknown', '] ', $diagnostic['message'], PHP_EOL;
        $failed = $failed || !$known;
    }
}
exit($failed ? 1 : 0);
