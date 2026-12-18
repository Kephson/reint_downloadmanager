<?php

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') or die();

(static function (string $table): void {
    /* additional RTE description which is shown in the frontend list view */
    $additionalColumns = [
        'description_frontend' => [
            'l10n_mode' => 'prefixLangTitle',
            'exclude' => true,
            'label' => 'LLL:EXT:reint_downloadmanager/Resources/Private/Language/locallang_db.xlf:sys_file_collection.description_frontend',
            'config' => [
                'type' => 'text',
                'enableRichtext' => true,
                'cols' => 20,
                'rows' => 5,
                'nullable' => true,
                'default' => null,
            ],
        ],
    ];
    ExtensionManagementUtility::addTCAcolumns($table, $additionalColumns);
    ExtensionManagementUtility::addToAllTCAtypes(
        $table,
        'description_frontend',
        '',
        'after:description'
    );

    /*
     * Make file collections manually sortable (drag & drop in the list module).
     * The download list uses this order for collections loaded from pages/folders.
     * Note: this applies to all file collections of the installation, the core default
     * would be sorting by creation date. The "sorting" column is created by TYPO3 automatically.
     */
    $GLOBALS['TCA'][$table]['ctrl']['sortby'] = 'sorting';

    /* collections with a category have the icon of a folder by default */
    $GLOBALS['TCA'][$table]['ctrl']['typeicon_classes']['category'] ??= 'mimetypes-x-sys_category';
})('sys_file_collection');
