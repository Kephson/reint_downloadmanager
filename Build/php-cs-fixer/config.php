<?php

declare(strict_types=1);

use TYPO3\CodingStandards\CsFixerConfig;

$config = CsFixerConfig::create();
$config->setCacheFile(__DIR__ . '/../../.Build/.php-cs-fixer.cache');
$config->getFinder()
    ->in(__DIR__ . '/../../')
    ->exclude(['Documentation-GENERATED-temp', 'config', 'var']);

return $config;
