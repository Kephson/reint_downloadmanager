<?php

/*
 * This file is part of the TYPO3 extension "reint_downloadmanager".
 *
 * (c) 2017-2026 Ephraim Härer, RENOLIT SE
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace RENOLIT\ReintDownloadmanager\Tests\Functional;

use Symfony\Component\Yaml\Yaml;
use TYPO3\CMS\Core\Cache\Backend\Typo3DatabaseBackend;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Resource\ResourceFactory;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Creates real files in a public and a non-public storage, collections and pages:
 * see Fixtures/Records.csv for the records and FILES for the uids of the files.
 */
abstract class AbstractDownloadManagerTestCase extends FunctionalTestCase
{
    protected const COUNTER_TABLE = 'tx_reintdownloadmanager_domain_model_download';

    protected const FILE_ALPHA = 1;
    protected const FILE_UMLAUT = 2;
    protected const FILE_FORBIDDEN_TYPE = 3;
    protected const FILE_WITHOUT_COLLECTION = 4;
    protected const FILE_GERMAN = 5;
    protected const FILE_IN_HIDDEN_COLLECTION = 6;
    protected const FILE_FOLDER_BETA = 7;
    protected const FILE_FOLDER_GAMMA = 8;
    protected const FILE_PRIVATE = 9;

    /**
     * combined identifiers by sys_file uid
     */
    private const FILES = [
        self::FILE_ALPHA => '1:/dm/alpha.txt',
        self::FILE_UMLAUT => '1:/dm/Übersicht 2024.txt',
        self::FILE_FORBIDDEN_TYPE => '1:/dm/secret.ini',
        self::FILE_WITHOUT_COLLECTION => '1:/dm/outside.txt',
        self::FILE_GERMAN => '1:/dm/german.txt',
        self::FILE_IN_HIDDEN_COLLECTION => '1:/dm/hidden.txt',
        self::FILE_FOLDER_BETA => '1:/dm/sub/beta.txt',
        self::FILE_FOLDER_GAMMA => '1:/dm/sub/Gamma.PDF',
        self::FILE_PRIVATE => '2:/private.txt',
    ];

    protected array $coreExtensionsToLoad = ['filemetadata'];

    protected array $testExtensionsToLoad = ['renolit/reint-downloadmanager'];

    protected array $configurationToUseInTestInstance = [
        'SYS' => [
            'UTF8filesystem' => true,
            'caching' => [
                'cacheConfigurations' => [
                    /* disabled by the testing framework, but the views have to work with cached pages */
                    'pages' => ['backend' => Typo3DatabaseBackend::class],
                ],
            ],
        ],
    ];

    protected function setUp(): void
    {
        /* Only collect garbage between the tests: the destructor of the Extbase ReflectionService writes its cache.
         * If it is called while TYPO3 serializes something else, the cache entry is broken and unserialize() fails. */
        gc_disable();
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/Fixtures/Records.csv');
        $this->createFiles();
        $this->writeSite();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        gc_collect_cycles();
        gc_enable();
    }

    /**
     * Site with three languages: English (default), German (fallback: English), Austrian (fallback: German, English).
     * The caches (site configuration, TypoScript, pages) are kept between the tests of a class.
     *
     * @param array<string, mixed>|null $siteSettings use the site set with these settings instead of importing the TypoScript
     */
    protected function writeSite(string $additionalSetup = '', ?array $siteSettings = null): void
    {
        $path = Environment::getConfigPath() . '/sites/main';
        GeneralUtility::mkdir_deep($path);
        file_put_contents(
            $path . '/constants.typoscript',
            $siteSettings === null ? "@import 'EXT:reint_downloadmanager/Configuration/TypoScript/constants.typoscript'\n" : ''
        );
        file_put_contents(
            $path . '/setup.typoscript',
            ($siteSettings === null ? "@import 'EXT:reint_downloadmanager/Configuration/TypoScript/setup.typoscript'\n" : '')
            . "@import 'EXT:reint_downloadmanager/Tests/Functional/Fixtures/setup.typoscript'\n"
            . $additionalSetup . "\n"
        );
        $this->get(SiteWriter::class)->write('main', [
            'rootPageId' => 1,
            'base' => 'https://website.local/',
            'dependencies' => $siteSettings === null ? [] : ['renolit/reint-downloadmanager'],
            'languages' => [
                $this->buildLanguage(0, 'en_US.UTF-8', '/'),
                $this->buildLanguage(1, 'de_DE.UTF-8', '/de/', '0'),
                $this->buildLanguage(2, 'de_AT.UTF-8', '/at/', '1,0'),
            ],
        ]);
        file_put_contents($path . '/settings.yaml', Yaml::dump($siteSettings ?? []));
        $this->get(CacheManager::class)->flushCaches();
    }

    protected function getPathOfFile(int $fileUid): string
    {
        [$storageUid, $identifier] = explode(':', self::FILES[$fileUid], 2);

        return Environment::getPublicPath() . ($storageUid === '1' ? '/fileadmin' : '/private') . $identifier;
    }

    /**
     * @return array<int, int> number of downloads by sys_file uid
     */
    protected function getCounters(): array
    {
        $queryBuilder = $this->getConnectionPool()->getQueryBuilderForTable(self::COUNTER_TABLE);
        $queryBuilder->getRestrictions()->removeAll();
        $rows = $queryBuilder
            ->select('sys_file_uid', 'downloads')
            ->from(self::COUNTER_TABLE)
            ->orderBy('sys_file_uid')
            ->executeQuery()
            ->fetchAllKeyValue();

        return array_map(intval(...), $rows);
    }

    private function createFiles(): void
    {
        $storageRepository = $this->get(StorageRepository::class);
        $resourceFactory = $this->get(ResourceFactory::class);
        foreach (self::FILES as $uid => $combinedIdentifier) {
            $path = $this->getPathOfFile($uid);
            GeneralUtility::mkdir_deep(dirname($path));
            file_put_contents($path, 'content of ' . $combinedIdentifier);
            touch($path, 1700000000);
        }
        foreach ([1, 2] as $storageUid) {
            $storageRepository->findByUid($storageUid)?->setEvaluatePermissions(false);
        }
        foreach (self::FILES as $uid => $combinedIdentifier) {
            self::assertSame($uid, $resourceFactory->getFileObjectFromCombinedIdentifier($combinedIdentifier)?->getUid());
        }
        $this->getConnectionPool()->getConnectionForTable('sys_file_metadata')->update(
            'sys_file_metadata',
            ['title' => 'Alpha Title', 'description' => 'About <b>alpha</b>', 'keywords' => 'kwone'],
            ['file' => self::FILE_ALPHA]
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function buildLanguage(int $id, string $locale, string $base, string $fallbacks = ''): array
    {
        return [
            'languageId' => $id,
            'title' => $locale,
            'navigationTitle' => $locale,
            'locale' => $locale,
            'base' => $base,
            'flag' => 'global',
            'enabled' => true,
        ] + ($id > 0 ? ['fallbackType' => 'fallback', 'fallbacks' => $fallbacks] : []);
    }
}
