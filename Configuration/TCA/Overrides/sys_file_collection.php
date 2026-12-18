<?php

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') or die();

(static function (string $table): void {
    /* additional RTE description which is shown in the frontend list view and the order of the files */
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
        'files_sorting' => [
            /* translations use the value of the collection in default language */
            'l10n_mode' => 'exclude',
            'exclude' => true,
            'label' => 'LLL:EXT:reint_downloadmanager/Resources/Private/Language/locallang_db.xlf:sys_file_collection.files_sorting',
            'description' => 'LLL:EXT:reint_downloadmanager/Resources/Private/Language/locallang_db.xlf:sys_file_collection.files_sorting.hint',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => 'LLL:EXT:reint_downloadmanager/Resources/Private/Language/locallang_db.xlf:sys_file_collection.files_sorting.default', 'value' => ''],
                    ['label' => 'LLL:EXT:reint_downloadmanager/Resources/Private/Language/locallang_db.xlf:sys_file_collection.files_sorting.title', 'value' => 'title'],
                    ['label' => 'LLL:EXT:reint_downloadmanager/Resources/Private/Language/locallang_db.xlf:sys_file_collection.files_sorting.date_desc', 'value' => 'date_desc'],
                    ['label' => 'LLL:EXT:reint_downloadmanager/Resources/Private/Language/locallang_db.xlf:sys_file_collection.files_sorting.date_asc', 'value' => 'date_asc'],
                ],
                'default' => '',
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
    foreach (['0' => 'files', 'static' => 'files', 'folder' => 'recursive', 'category' => 'category'] as $type => $field) {
        ExtensionManagementUtility::addToAllTCAtypes($table, 'files_sorting', (string)$type, 'after:' . $field);
    }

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
