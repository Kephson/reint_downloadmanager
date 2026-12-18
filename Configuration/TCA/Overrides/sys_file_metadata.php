<?php

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') or die();

(static function (string $table): void {
    /* image and description for the detail view of a file */
    $labels = 'LLL:EXT:reint_downloadmanager/Resources/Private/Language/locallang_db.xlf:sys_file_metadata.';
    ExtensionManagementUtility::addTCAcolumns($table, [
        'tx_reintdownloadmanager_image' => [
            'l10n_mode' => 'exclude',
            'exclude' => true,
            'label' => $labels . 'tx_reintdownloadmanager_image',
            'config' => [
                'type' => 'file',
                'allowed' => 'common-image-types',
                'maxitems' => 1,
            ],
        ],
        'tx_reintdownloadmanager_description' => [
            'l10n_mode' => 'prefixLangTitle',
            'exclude' => true,
            'label' => $labels . 'tx_reintdownloadmanager_description',
            'config' => [
                'type' => 'text',
                'enableRichtext' => true,
                'cols' => 40,
                'rows' => 10,
            ],
        ],
    ]);
    ExtensionManagementUtility::addToAllTCAtypes(
        $table,
        '--div--;' . $labels . 'tab, tx_reintdownloadmanager_image, tx_reintdownloadmanager_description'
    );
})('sys_file_metadata');
