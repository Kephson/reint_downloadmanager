<?php

/** @noinspection PhpUndefinedVariableInspection */
/*
 * Extension configuration for the TYPO3 Extension Repository (TER).
 *
 * Deprecated since TYPO3 14.2: TYPO3 reads the metadata from composer.json
 * ("version" and "providesPackages" in extra.typo3/cms), keep both files in sync.
 */

$EM_CONF[$_EXTKEY] = [
    'title' => 'Download manager',
    'description' => 'A simple download manager with different views of file collections as downloadable lists.',
    'version' => '6.2.0',
    'category' => 'plugin',
    'constraints' => [
        'depends' => [
            'typo3' => '14.3.0-14.3.99',
            'backend' => '14.3.0-14.3.99',
            'extbase' => '14.3.0-14.3.99',
            'fluid' => '14.3.0-14.3.99',
            'frontend' => '14.3.0-14.3.99',
            'php' => '8.2.0-8.5.99',
        ],
        'conflicts' => [],
        'suggests' => [
            'dashboard' => '',
            'fal_securedownload' => '',
            'filemetadata' => '',
        ],
    ],
    'state' => 'stable',
    'author' => 'Ephraim Härer',
    'author_email' => 'ephraim.haerer@renolit.com',
    'author_company' => 'https://www.renolit.com',
    'autoload' => [
        'psr-4' => [
            'RENOLIT\\ReintDownloadmanager\\' => 'Classes',
        ],
    ],
];
