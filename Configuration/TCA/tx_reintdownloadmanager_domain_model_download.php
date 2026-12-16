<?php

use RENOLIT\ReintDownloadmanager\Backend\DownloadRecordLabel;

/*
 * Download counter, one record per file (sys_file). Records are written by the frontend only,
 * so there is no localization, workspace or start/end time support. Hidden records are
 * excluded from the top downloads list.
 */
return [
    'ctrl' => [
        'title' => 'LLL:EXT:reint_downloadmanager/Resources/Private/Language/locallang_db.xlf:tx_reintdownloadmanager_domain_model_download',
        'label' => 'sys_file_uid',
        'label_userFunc' => DownloadRecordLabel::class . '->getTitle',
        'default_sortby' => 'downloads DESC',
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'delete' => 'deleted',
        'enablecolumns' => [
            'disabled' => 'hidden',
        ],
        'iconfile' => 'EXT:reint_downloadmanager/Resources/Public/Images/renolit_table.png',
        'security' => [
            'ignoreRootLevelRestriction' => true,
            'ignorePageTypeRestriction' => true,
        ],
    ],
    'types' => [
        '1' => [
            'showitem' => 'sys_file_uid, downloads, --div--;core.form.tabs:access, hidden',
        ],
    ],
    'columns' => [
        'hidden' => [
            'exclude' => true,
            'label' => 'LLL:EXT:core/Resources/Private/Language/locallang_general.xlf:LGL.enabled',
            'config' => [
                'type' => 'check',
                'renderType' => 'checkboxToggle',
                'items' => [
                    [
                        'label' => '',
                        'invertStateDisplay' => true,
                    ],
                ],
            ],
        ],
        'sys_file_uid' => [
            'exclude' => true,
            'label' => 'LLL:EXT:reint_downloadmanager/Resources/Private/Language/locallang_db.xlf:tx_reintdownloadmanager_domain_model_download.sys_file_uid',
            'config' => [
                'type' => 'number',
                'size' => 10,
                'default' => 0,
                'range' => [
                    'lower' => 0,
                ],
                'readOnly' => true,
            ],
        ],
        'downloads' => [
            'exclude' => true,
            'label' => 'LLL:EXT:reint_downloadmanager/Resources/Private/Language/locallang_db.xlf:tx_reintdownloadmanager_domain_model_download.downloads',
            'config' => [
                'type' => 'number',
                'size' => 10,
                'default' => 0,
                'range' => [
                    'lower' => 0,
                ],
                'searchable' => false,
                'readOnly' => true,
            ],
        ],
    ],
];
