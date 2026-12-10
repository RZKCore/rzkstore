<?php

declare(strict_types=1);

$reportPath = $argv[1] ?? '';
$auditStatus = isset($argv[2]) ? (int) $argv[2] : 1;
$report = json_decode((string) @file_get_contents($reportPath), true);

if (! is_array($report) || ! is_array($report['advisories'] ?? null)) {
    fwrite(STDERR, "Composer audit did not produce a valid JSON report.\n");
    exit(1);
}

$lock = json_decode((string) @file_get_contents(dirname(__DIR__).'/composer.lock'), true);
$lockedVersion = null;
foreach ($lock['packages'] ?? [] as $package) {
    if (($package['name'] ?? null) === 'laravel/framework') {
        $lockedVersion = ltrim((string) ($package['version'] ?? ''), 'v');
        break;
    }
}

// Packagist currently serializes these disjoint, patched Laravel ranges in a
// form Composer treats as matching every version. Keep this exception narrow:
// exact advisory identity, exact upstream range, and exact locked framework.
$knownFalsePositives = [
    'PKSA-4hy6-m98j-dz9f' => [
        'cve' => 'CVE-2026-114508',
        'affectedVersions' => '>=12.45.0|<13.27.0',
    ],
    'PKSA-8qx3-n5y5-vvnd' => [
        'cve' => 'CVE-2025-27515',
        'affectedVersions' => '<11.44.1|>=12|<12.1.1',
    ],
];

$unexpected = [];
$ignored = [];
foreach ($report['advisories'] as $packageName => $advisories) {
    foreach ($advisories as $advisory) {
        $id = (string) ($advisory['advisoryId'] ?? '');
        $known = $knownFalsePositives[$id] ?? null;
        $matchesException = $packageName === 'laravel/framework'
            && $lockedVersion === '13.46.0'
            && $known !== null
            && ($advisory['cve'] ?? null) === $known['cve']
            && ($advisory['affectedVersions'] ?? null) === $known['affectedVersions'];

        if ($matchesException) {
            $ignored[] = $id;
            continue;
        }

        $unexpected[] = $packageName.' '.($id !== '' ? $id : '(unknown advisory)');
    }
}

$abandoned = $report['abandoned'] ?? [];
if (! is_array($abandoned)) {
    $unexpected[] = 'invalid abandoned-package section in Composer audit report';
} else {
    foreach ($abandoned as $packageName => $details) {
        $unexpected[] = 'abandoned package '.$packageName;
    }
}

if ($unexpected !== []) {
    fwrite(STDERR, "Composer audit found unreviewed issues:\n - ".implode("\n - ", $unexpected)."\n");
    exit(1);
}

if ($auditStatus !== 0 && $ignored === []) {
    fwrite(STDERR, "Composer audit failed without a reviewed advisory exception.\n");
    exit(1);
}

if ($ignored !== []) {
    fwrite(STDOUT, 'Reviewed fixed-version false positives: '.implode(', ', $ignored)." (laravel/framework {$lockedVersion}).\n");
} else {
    fwrite(STDOUT, "Composer audit passed with no advisories.\n");
}
