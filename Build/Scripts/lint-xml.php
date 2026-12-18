<?php

declare(strict_types=1);

/*
 * Checks if all XLIFF and FlexForm files are well-formed. Translated XLIFF files need the attribute
 * "target-language", TYPO3 ignores all translations without it, and have to contain the same labels.
 */

$root = dirname(__DIR__, 2);
$files = array_merge(
    glob($root . '/Resources/Private/Language/*.xlf') ?: [],
    glob($root . '/Configuration/Sets/*/*.xlf') ?: [],
    glob($root . '/Configuration/FlexForms/ContentElements/*.xml') ?: []
);
libxml_use_internal_errors(true);

$getIds = static function (DOMDocument $document): array {
    $ids = [];
    foreach ($document->getElementsByTagName('trans-unit') as $unit) {
        $ids[] = $unit->getAttribute('id');
    }
    return $ids;
};

$errors = [];
foreach ($files as $file) {
    $name = substr($file, strlen($root) + 1);
    $document = new DOMDocument();
    if (!$document->load($file)) {
        foreach (libxml_get_errors() as $error) {
            $errors[] = sprintf('%s:%d %s', $name, $error->line, trim($error->message));
        }
        libxml_clear_errors();
        continue;
    }
    if (!str_ends_with($file, '.xlf')) {
        continue;
    }
    $ids = $getIds($document);
    foreach (array_unique(array_diff_assoc($ids, array_unique($ids))) as $id) {
        $errors[] = sprintf('%s: label "%s" exists more than once', $name, $id);
    }
    if (preg_match('/^([a-z]{2})\.(.+)$/', basename($file), $matches) !== 1) {
        if (!is_file(dirname($file) . '/de.' . basename($file))) {
            $errors[] = sprintf('%s: German translation is missing', $name);
        }
        continue;
    }
    $targetLanguage = $document->getElementsByTagName('file')->item(0)?->getAttribute('target-language');
    if ($targetLanguage !== $matches[1]) {
        $errors[] = sprintf('%s: attribute target-language="%s" is missing', $name, $matches[1]);
    }
    $source = new DOMDocument();
    if ($source->load(dirname($file) . '/' . $matches[2])) {
        foreach (array_diff($ids, $getIds($source)) as $id) {
            $errors[] = sprintf('%s: label "%s" does not exist in %s', $name, $id, $matches[2]);
        }
        foreach (array_diff($getIds($source), $ids) as $id) {
            $errors[] = sprintf('%s: label "%s" is not translated', $name, $id);
        }
    }
}

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}
echo count($files) . ' XML files are valid' . PHP_EOL;
