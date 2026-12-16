<?php

use RENOLIT\ReintDownloadmanager\Preview\DownloadManagerPreviewRenderer;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

(static function (string $extKey = 'reint_downloadmanager'): void {
    $languageFile = 'LLL:EXT:' . $extKey . '/Resources/Private/Language/locallang.xlf:';
    $flexFormPath = 'FILE:EXT:' . $extKey . '/Configuration/FlexForms/ContentElements/';

    /*
     * Registers the content elements (CType, icon, group and description for the
     * new content element wizard, FlexForm in the "Plugin" tab).
     * Plugin names must match ExtensionUtility::configurePlugin() in ext_localconf.php.
     */
    $plugins = [
        'DmList' => ['label' => 'celem1_ce', 'flexForm' => 'ListView.xml'],
        'DmTopdownloads' => ['label' => 'celem2_ce', 'flexForm' => 'TopDownloads.xml'],
        'DmFilesearch' => ['label' => 'celem3_ce', 'flexForm' => 'FileSearch.xml'],
    ];

    foreach ($plugins as $pluginName => $plugin) {
        $contentType = ExtensionUtility::registerPlugin(
            $extKey,
            $pluginName,
            $languageFile . $plugin['label'],
            'reint-dm-icon',
            'special',
            $languageFile . $plugin['label'] . '_desc',
            $flexFormPath . $plugin['flexForm']
        );
        /* backend preview with the selected collections and folders */
        $GLOBALS['TCA']['tt_content']['types'][$contentType]['previewRenderer'] = DownloadManagerPreviewRenderer::class;
    }
})();
