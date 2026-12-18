<?php

declare(strict_types=1);

/*
 * Sets the version for a new release in all files, which do not need a text:
 * php Build/Scripts/set-version.php 6.1.0
 *
 * The entry in the ChangeLog and the table in SECURITY.md are maintained manually,
 * check-version.php reports if they are missing.
 */

$version = $argv[1] ?? '';
if (preg_match('/^(\d+\.\d+)\.\d+$/', $version, $matches) !== 1) {
    fwrite(STDERR, 'Usage: php Build/Scripts/set-version.php 6.1.0' . PHP_EOL);
    exit(1);
}
$minorVersion = $matches[1];
$root = dirname(__DIR__, 2);

/* file => [pattern => new value], each pattern has to match exactly once */
$replacements = [
    'composer.json' => ['/("version": ")[^"]+(?=")/' => $version],
    'ext_emconf.php' => ['/(\'version\' => \')[^\']+(?=\')/' => $version],
    'Documentation/guides.xml' => [
        '/( release=")[^"]+(?=")/' => $version,
        '/^(\s+version=")[^"]+(?=")/m' => $minorVersion,
    ],
];

$contents = [];
foreach ($replacements as $file => $patterns) {
    $content = (string)file_get_contents($root . '/' . $file);
    foreach ($patterns as $pattern => $value) {
        $content = (string)preg_replace($pattern, '${1}' . $value, $content, -1, $count);
        if ($count !== 1) {
            fwrite(STDERR, sprintf('%s: expected one version, found %d. Nothing was changed.', $file, $count) . PHP_EOL);
            exit(1);
        }
    }
    $contents[$file] = $content;
}
foreach ($contents as $file => $content) {
    file_put_contents($root . '/' . $file, $content);
    echo 'Updated ' . $file . PHP_EOL;
}

/* shows what is still missing */
passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/check-version.php') . ' ' . escapeshellarg($version), $exitCode);
exit($exitCode);
