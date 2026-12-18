<?php

declare(strict_types=1);

/*
 * Test data for "ddev install-typo3": files in a public and a non-public storage, file collections,
 * pages in English and German with all content elements of the extension.
 * Expects an empty TYPO3 installation.
 */

use TYPO3\CMS\Core\Authentication\CommandLineUserAuthentication;
use TYPO3\CMS\Core\Configuration\ConfigurationManager;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Resource\ResourceFactory;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;

$classLoader = require dirname(__DIR__, 2) . '/.Build/vendor/autoload.php';
SystemEnvironmentBuilder::run(0, SystemEnvironmentBuilder::REQUESTTYPE_CLI);
Bootstrap::init($classLoader);
Bootstrap::initializeBackendUser(CommandLineUserAuthentication::class);
$GLOBALS['BE_USER']->authenticate();
$GLOBALS['LANG'] = GeneralUtility::makeInstance(LanguageServiceFactory::class)->create('en');

/* ddev sets this in config/system/additional.php, but not before the next start of the project */
GeneralUtility::makeInstance(ConfigurationManager::class)->setLocalConfigurationValueByPath('SYS/trustedHostsPattern', '.*');

$connectionPool = GeneralUtility::makeInstance(ConnectionPool::class);
$insert = static function (string $table, array $row) use ($connectionPool): int {
    $connection = $connectionPool->getConnectionForTable($table);
    $connection->insert($table, $row + ['tstamp' => time(), 'crdate' => time()]);
    return (int)$connection->lastInsertId();
};
$flexForm = static function (array $values): string {
    $fields = '';
    foreach ($values as $name => $value) {
        $fields .= sprintf('<field index="%s"><value index="vDEF">%s</value></field>', $name, htmlspecialchars((string)$value));
    }
    return '<?xml version="1.0" encoding="utf-8" standalone="yes" ?><T3FlexForms><data><sheet index="sDEF">'
        . '<language index="lDEF">' . $fields . '</language></sheet></data></T3FlexForms>';
};

/* storages */
$connectionPool->getConnectionForTable('sys_file_storage')->truncate('sys_file_storage');
foreach ([1 => ['fileadmin', 'fileadmin/', 1], 2 => ['Not public', 'dmprivate/', 0]] as $uid => [$name, $path, $isPublic]) {
    GeneralUtility::mkdir_deep(Environment::getPublicPath() . '/' . $path);
    $insert('sys_file_storage', [
        'uid' => $uid,
        'pid' => 0,
        'name' => $name,
        'driver' => 'Local',
        'configuration' => $flexForm(['basePath' => $path, 'pathType' => 'relative', 'caseSensitive' => 1]),
        'is_default' => $uid === 1 ? 1 : 0,
        'is_browsable' => 1,
        'is_public' => $isPublic,
        'is_writable' => 1,
        'is_online' => 1,
    ]);
}

/* files: "secret.ini" must not be delivered, "outside.txt" is not part of any collection */
$files = [
    'alpha' => ['1:/dm/alpha.txt', 'alpha', ['title' => 'Alpha Title', 'keywords' => 'kwone, kwtwo', 'description' => "First line\nSecond line"]],
    'umlaut' => ['1:/dm/Übersicht 2024.txt', 'umlaut', []],
    'forbidden' => ['1:/dm/secret.ini', 'a=b', []],
    'outside' => ['1:/dm/outside.txt', 'outside', []],
    'german' => ['1:/dm/german.txt', 'deutsch', []],
    'hidden' => ['1:/dm/hidden.txt', 'hidden', []],
    'beta' => ['1:/dm/sub/beta.txt', str_repeat('beta', 1000), []],
    'gamma' => ['1:/dm/sub/Gamma.PDF', '%PDF-1.4', ['alternative' => 'Only an alternative text']],
    'private' => ['2:/private.txt', 'private', []],
];
$basePaths = ['1' => '/fileadmin', '2' => '/dmprivate'];
$storageRepository = GeneralUtility::makeInstance(StorageRepository::class);
$resourceFactory = GeneralUtility::makeInstance(ResourceFactory::class);
$fileUids = [];
foreach ($files as [$combinedIdentifier, $content]) {
    [$storageUid, $identifier] = explode(':', $combinedIdentifier, 2);
    $path = Environment::getPublicPath() . $basePaths[$storageUid] . $identifier;
    GeneralUtility::mkdir_deep(dirname($path));
    file_put_contents($path, $content);
}
foreach (array_keys($basePaths) as $storageUid) {
    $storageRepository->findByUid((int)$storageUid)?->setEvaluatePermissions(false);
}
foreach ($files as $key => [$combinedIdentifier, , $metaData]) {
    $file = $resourceFactory->getFileObjectFromCombinedIdentifier($combinedIdentifier);
    $fileUids[$key] = $file->getUid();
    if ($metaData !== []) {
        $file->getMetaData()->add($metaData)->save();
    }
}

/* pages: the uids are used in the conditions of constants.typoscript */
$pages = [
    1 => ['Start', '/', 1, 0],
    2 => ['Collections', '/collections', 254, 1],
    3 => ['Collections 2', '/collections-2', 254, 1],
    10 => ['List', '/list', 1, 1],
    11 => ['Top downloads', '/top', 1, 1],
    12 => ['Search', '/search', 1, 1],
    13 => ['Redirect', '/redirect', 1, 1],
    14 => ['Empty', '/empty', 1, 1],
    15 => ['Redirect with timestamp', '/stamp', 1, 1],
    16 => ['File information', '/info', 1, 1],
];
foreach ($pages as $uid => [$title, $slug, $doktype, $pid]) {
    $page = ['pid' => $pid, 'title' => $title, 'slug' => $slug, 'doktype' => $doktype, 'sorting' => $uid, 'is_siteroot' => $pid === 0 ? 1 : 0];
    $insert('pages', $page + ['uid' => $uid, 'perms_userid' => 1, 'perms_user' => 31, 'perms_everybody' => 1]);
    if ($doktype === 1) {
        $insert('pages', ['title' => $title . ' (DE)'] + $page + ['uid' => 100 + $uid, 'sys_language_uid' => 1, 'l10n_parent' => $uid]);
    }
}

/* collections: [pid, title, type, additional fields, files] */
$collections = [
    1 => [2, 'Static EN', 'static', ['sorting' => 20, 'description_frontend' => '<p>Description for the <strong>frontend</strong></p>'], ['alpha', 'umlaut', 'forbidden']],
    2 => [2, 'Folder', 'folder', ['sorting' => 10, 'folder_identifier' => '1:/dm/sub/'], []],
    3 => [2, 'Hidden', 'static', ['sorting' => 30, 'hidden' => 1], ['hidden']],
    4 => [2, 'Static DE', 'static', ['sorting' => 21, 'sys_language_uid' => 1, 'l10n_parent' => 1], ['german']],
    5 => [3, 'Not public', 'static', ['sorting' => 5], ['private']],
];
foreach ($collections as $uid => [$pid, $title, $type, $fields, $fileKeys]) {
    $insert('sys_file_collection', $fields + ['uid' => $uid, 'pid' => $pid, 'title' => $title, 'type' => $type, 'files' => count($fileKeys)]);
    foreach ($fileKeys as $index => $fileKey) {
        $insert('sys_file_reference', [
            'pid' => $pid,
            'uid_local' => $fileUids[$fileKey],
            'uid_foreign' => $uid,
            'tablenames' => 'sys_file_collection',
            'fieldname' => 'files',
            'sorting_foreign' => $index + 1,
            'sys_language_uid' => $fields['sys_language_uid'] ?? 0,
        ]);
    }
}

/* content elements for all languages, the first one also contains a missing (99) and a hidden (3) collection */
$contentElements = [
    [10, 'dmlist', ['lbpid' => '5,99,3', 'dfolder' => '2']],
    [11, 'dmtopdownloads', ['dfolder' => '2,3', 'topdnum' => '3', 'topdtitle' => 'My top downloads']],
    [12, 'dmfilesearch', ['dfolder' => '2,3', 'searchplaceholder' => 'Find']],
    [13, 'dmlist', ['lbpid' => '1,5']],
    [14, 'dmlist', []],
    [15, 'dmlist', ['lbpid' => '1']],
    [16, 'dmlist', ['dfolder' => '2,3']],
];
foreach ($contentElements as [$pid, $plugin, $settings]) {
    $values = [];
    foreach ($settings as $name => $value) {
        $values['settings.' . $name] = $value;
    }
    $insert('tt_content', [
        'pid' => $pid,
        'CType' => 'reintdownloadmanager_' . $plugin,
        'header' => $pages[$pid][0],
        'sys_language_uid' => -1,
        'pi_flexform' => $flexForm($values),
    ]);
}

/* some downloads, so the top downloads are not empty */
foreach (['beta' => 7, 'alpha' => 5, 'private' => 2, 'outside' => 99] as $key => $downloads) {
    $insert('tx_reintdownloadmanager_domain_model_download', ['pid' => 0, 'sys_file_uid' => $fileUids[$key], 'downloads' => $downloads]);
}

echo sprintf('Created %d files, %d collections and %d pages', count($files), count($collections), count($pages)) . PHP_EOL;
