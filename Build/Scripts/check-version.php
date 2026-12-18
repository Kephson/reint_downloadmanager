<?php

declare(strict_types=1);

/*
 * Checks if all files contain the same version, optionally the one of a Git tag:
 * php Build/Scripts/check-version.php [tag]
 */

$root = dirname(__DIR__, 2);
$read = static fn(string $file): string => (string)file_get_contents($root . '/' . $file);
$match = static fn(string $pattern, string $file): string => preg_match($pattern, $read($file), $matches) === 1 ? $matches[1] : '';

$composerJson = json_decode($read('composer.json'), true, 512, JSON_THROW_ON_ERROR);
$versions = [
    'composer.json' => (string)($composerJson['extra']['typo3/cms']['version'] ?? ''),
    'ext_emconf.php' => $match('/\'version\' => \'([^\']+)\'/', 'ext_emconf.php'),
    'Documentation/Settings.cfg' => $match('/^release = (\S+)/m', 'Documentation/Settings.cfg'),
    /* newest entry */
    'Documentation/ChangeLog/Index.rst' => $match('/^- \*\*[^*]+\*\* -> (\S+)/m', 'Documentation/ChangeLog/Index.rst'),
];
$expected = $argv[1] ?? $versions['composer.json'];

$errors = [];
if (preg_match('/^\d+\.\d+\.\d+$/', $expected) !== 1) {
    $errors[] = sprintf('"%s" is not a valid version, expected is e.g. 6.0.0', $expected);
}
foreach ($versions as $file => $version) {
    if ($version !== $expected) {
        $errors[] = sprintf('%s contains version "%s" instead of "%s"', $file, $version, $expected);
    }
}

/* minor versions: "version" of the documentation and the list of supported versions */
$minorVersion = implode('.', array_slice(explode('.', $expected), 0, 2));
if ($match('/^version = (\S+)/m', 'Documentation/Settings.cfg') !== $minorVersion) {
    $errors[] = sprintf('Documentation/Settings.cfg does not contain "version = %s"', $minorVersion);
}
if (!str_contains($read('SECURITY.md'), '| ' . $minorVersion . '.x ')) {
    $errors[] = sprintf('SECURITY.md does not list the version %s.x', $minorVersion);
}

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}
echo 'Version ' . $expected . ' is used in all files' . PHP_EOL;
