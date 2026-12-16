<?php

use TYPO3\CMS\Extbase\Utility\ExtensionUtility;
use RENOLIT\ReintDownloadmanager\Controller\ManagerController;

if (!defined('TYPO3')) {
    die('Access denied.');
}

(static function ($extKey = 'reint_downloadmanager') {
    ExtensionUtility::configurePlugin(
        $extKey,
        'DmList',
        [
            ManagerController::class => 'list, download',
        ],
        [
            ManagerController::class => 'download',
        ]
    );
    ExtensionUtility::configurePlugin(
        $extKey,
        'DmTopdownloads',
        [
            ManagerController::class => 'topdownloads, download',
        ],
        [
            ManagerController::class => 'download',
        ]
    );
    ExtensionUtility::configurePlugin(
        $extKey,
        'DmFilesearch',
        [
            ManagerController::class => 'filesearch, download',
        ],
        [
            ManagerController::class => 'download',
        ]
    );
})();
