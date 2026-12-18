<?php

/*
 * This file is part of the TYPO3 extension "reint_downloadmanager".
 *
 * (c) 2017-2026 Ephraim Härer, RENOLIT SE
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace RENOLIT\ReintDownloadmanager\Tests\Functional\Controller;

use Doctrine\DBAL\Exception;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use RENOLIT\ReintDownloadmanager\Tests\Functional\AbstractDownloadManagerTestCase;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Resource\ResourceFactory;
use TYPO3\CMS\Frontend\Page\CacheHashCalculator;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;

/**
 * Frontend requests like a visitor: open a page and follow its download links
 */
final class ManagerControllerTest extends AbstractDownloadManagerTestCase
{
    /**
     * @return array<string, array{string, string[], string[]}>
     */
    public static function viewsDataProvider(): array
    {
        return [
            'list' => ['/list', ['Private', 'Folder', 'Static EN', 'All languages'], ['Hidden', 'Static DE']],
            'list in German' => ['/de/list', ['Private', 'Folder', 'Static DE', 'Only DE'], ['Hidden', 'Static EN']],
            'search' => ['/search', ['Private', 'Static EN', 'Search files', 'placeholder="Find"'], ['Hidden', 'Static DE']],
            'search in German' => ['/de/search', ['Static DE', 'Dateien suchen'], ['Static EN']],
            'top downloads' => ['/top', ['My Top', 'No top downloads found.'], ['alpha']],
            'top downloads in German' => ['/de/top', ['Keine Top-Downloads gefunden.'], []],
        ];
    }

    /**
     * @param string[] $expected
     * @param string[] $unexpected
     */
    #[DataProvider('viewsDataProvider')]
    #[Test]
    public function viewShowsCollections(string $path, array $expected, array $unexpected): void
    {
        $body = $this->getBody($path);
        foreach ($expected as $text) {
            self::assertStringContainsString($text, $body);
        }
        foreach ($unexpected as $text) {
            self::assertStringNotContainsString($text, $body);
        }
    }

    /**
     * @return array<string, array{string, int}>
     */
    public static function downloadsDataProvider(): array
    {
        return [
            'list, file reference' => ['/list', self::FILE_ALPHA],
            'list, umlauts' => ['/list', self::FILE_UMLAUT],
            'list, file of a folder' => ['/list', self::FILE_FOLDER_BETA],
            'list, non-public storage' => ['/list', self::FILE_PRIVATE],
            'list in German' => ['/de/list', self::FILE_GERMAN],
            'search, file reference' => ['/search', self::FILE_ALPHA],
            'search, file of a folder' => ['/search', self::FILE_FOLDER_GAMMA],
        ];
    }

    #[DataProvider('downloadsDataProvider')]
    #[Test]
    public function linkDeliversAndCountsFile(string $path, int $fileUid): void
    {
        $response = $this->request($this->getDownloadLink($path, $fileUid));

        self::assertSame(200, $response->getStatusCode());
        self::assertStringStartsWith('attachment;', $response->getHeaderLine('Content-Disposition'));
        self::assertStringEqualsFile($this->getPathOfFile($fileUid), (string)$response->getBody());
        self::assertSame([$fileUid => 1], $this->getCounters());
    }

    #[Test]
    public function linkWorksWithoutFileMetadata(): void
    {
        $this->getConnectionPool()->getConnectionForTable('sys_file_metadata')->truncate('sys_file_metadata');

        foreach ([self::FILE_ALPHA, self::FILE_FOLDER_BETA, self::FILE_PRIVATE] as $fileUid) {
            $response = $this->request($this->getDownloadLink('/list', $fileUid));
            self::assertStringEqualsFile($this->getPathOfFile($fileUid), (string)$response->getBody());
        }
    }

    #[Test]
    public function fileIsCountedOncePerSession(): void
    {
        $link = $this->getDownloadLink('/list', self::FILE_ALPHA);
        $response = $this->request($link);
        self::assertCount(1, $response->getHeader('Set-Cookie'));
        self::assertSame(1, preg_match('/^fe_typo_user=([^;]+)/', $response->getHeaderLine('Set-Cookie'), $matches));

        $this->request($link, ['fe_typo_user' => urldecode($matches[1])]);
        self::assertSame([self::FILE_ALPHA => 1], $this->getCounters());

        $this->request($link);
        self::assertSame([self::FILE_ALPHA => 2], $this->getCounters());
    }

    #[Test]
    public function forbiddenFileTypeShowsErrorOnlyInThisRequest(): void
    {
        $response = $this->request($this->getDownloadLink('/list', self::FILE_FORBIDDEN_TYPE));

        self::assertFalse($response->hasHeader('Content-Disposition'));
        self::assertStringContainsString('You have no access to download this file.', (string)$response->getBody());
        self::assertSame([], $this->getCounters());
        /* the views are cached, the message must not be part of the cached page */
        self::assertStringNotContainsString('alert-danger', $this->getBody('/list'));
    }

    #[Test]
    public function missingFileShowsTranslatedError(): void
    {
        $link = $this->getDownloadLink('/de/list', self::FILE_GERMAN);
        unlink($this->getPathOfFile(self::FILE_GERMAN));

        $body = (string)$this->request($link)->getBody();
        self::assertStringContainsString('Download nicht möglich', $body);
        self::assertStringContainsString('Die angeforderte Datei wurde nicht gefunden.', $body);
        self::assertSame([], $this->getCounters());
    }

    /**
     * @return array<string, array{int}>
     */
    public static function filesOutsideOfCollectionsDataProvider(): array
    {
        return [
            'file without collection' => [self::FILE_WITHOUT_COLLECTION],
            'file of a hidden collection' => [self::FILE_IN_HIDDEN_COLLECTION],
            'unknown file' => [9999],
        ];
    }

    #[DataProvider('filesOutsideOfCollectionsDataProvider')]
    #[Test]
    public function filesOutsideOfConfiguredCollectionsAreNotDelivered(int $fileUid): void
    {
        $link = $this->buildLinkToFile($this->getDownloadLink('/list', self::FILE_ALPHA), $fileUid);

        $response = $this->request($link);
        self::assertFalse($response->hasHeader('Content-Disposition'));
        self::assertStringContainsString('The requested file could not be found.', (string)$response->getBody());
        self::assertSame([], $this->getCounters());
    }

    #[Test]
    public function redirectsToPublicFilesOnly(): void
    {
        $this->writeSite(
            "plugin.tx_reintdownloadmanager_dmlist.settings.redirecttofile = 1\n"
            . 'plugin.tx_reintdownloadmanager_dmlist.settings.addfiletstamp = 1'
        );

        $response = $this->request($this->getDownloadLink('/list', self::FILE_ALPHA));
        self::assertSame(303, $response->getStatusCode());
        self::assertStringEndsWith('/fileadmin/dm/alpha.txt?v=1700000000', $response->getHeaderLine('Location'));

        $response = $this->request($this->getDownloadLink('/list', self::FILE_PRIVATE));
        self::assertStringStartsWith('attachment;', $response->getHeaderLine('Content-Disposition'));

        self::assertSame([self::FILE_ALPHA => 1, self::FILE_PRIVATE => 1], $this->getCounters());
    }

    #[Test]
    public function topDownloadsShowMostDownloadedFilesOfConfiguredCollections(): void
    {
        $connection = $this->getConnectionPool()->getConnectionForTable(self::COUNTER_TABLE);
        $counters = [
            self::FILE_ALPHA => 5,
            self::FILE_FOLDER_BETA => 7,
            self::FILE_PRIVATE => 3,
            self::FILE_WITHOUT_COLLECTION => 99,
        ];
        foreach ($counters as $fileUid => $downloads) {
            $connection->insert(self::COUNTER_TABLE, ['pid' => 0, 'sys_file_uid' => $fileUid, 'downloads' => $downloads]);
        }

        self::assertSame(
            [self::FILE_FOLDER_BETA, self::FILE_ALPHA],
            array_keys($this->getDownloadLinks('/top'))
        );
    }

    #[Test]
    public function topDownloadsOfPeriodOnlyConsiderRecentDownloads(): void
    {
        $connection = $this->getConnectionPool()->getConnectionForTable(self::COUNTER_TABLE);
        $connection->insert(self::COUNTER_TABLE, ['pid' => 0, 'sys_file_uid' => self::FILE_FOLDER_BETA, 'downloads' => 99]);
        $connection->update('tt_content', ['pi_flexform' => str_replace(
            '<field index="settings.topdnum">',
            '<field index="settings.topdperiod"><value index="vDEF">7</value></field><field index="settings.topdnum">',
            (string)$connection->select(['pi_flexform'], 'tt_content', ['uid' => 2])->fetchOne()
        )], ['uid' => 2]);

        $this->request($this->getDownloadLink('/list', self::FILE_ALPHA));
        self::assertSame([self::FILE_ALPHA], array_keys($this->getDownloadLinks('/top')));
    }

    #[Test]
    public function botsAreOnlyCountedIfConfigured(): void
    {
        $userAgent = 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)';
        $response = $this->request($this->getDownloadLink('/list', self::FILE_ALPHA), [], $userAgent);
        self::assertTrue($response->hasHeader('Content-Disposition'));
        self::assertFalse($response->hasHeader('Set-Cookie'));
        self::assertSame([], $this->getCounters());

        $this->writeSite('plugin.tx_reintdownloadmanager_dmlist.settings.countbots = 1');
        $this->request($this->getDownloadLink('/list', self::FILE_ALPHA), [], $userAgent);
        self::assertSame([self::FILE_ALPHA => 1], $this->getCounters());
    }

    #[Test]
    public function headRequestsAreNotCounted(): void
    {
        $response = $this->executeFrontendSubRequest(
            (new InternalRequest('https://website.local' . $this->getDownloadLink('/list', self::FILE_ALPHA)))->withMethod('HEAD')
        );

        self::assertSame(200, $response->getStatusCode());
        self::assertTrue($response->hasHeader('Content-Disposition'));
        self::assertFalse($response->hasHeader('Set-Cookie'));
        self::assertSame([], $this->getCounters());
    }

    #[Test]
    public function additionalFileInformationIsOptional(): void
    {
        self::assertStringNotContainsString('dm-file-', $this->getBody('/list'));
    }

    #[Test]
    public function additionalFileInformationIsShown(): void
    {
        $this->writeSite(
            'plugin.tx_reintdownloadmanager_dmlist.settings.fileinfo = icon,size,date,description'
        );

        $body = $this->getBody('/de/list');
        self::assertStringContainsString('dm-file-icon', $body);
        self::assertMatchesRegularExpression('/dm-file-size[^>]*>\d+ B</', $body);
        self::assertStringContainsString('14.11.2023', $body);
        self::assertStringContainsString('About &lt;b&gt;alpha&lt;/b&gt;', $this->getBody('/list'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function pathsDataProvider(): array
    {
        return ['list' => ['/list'], 'search' => ['/search']];
    }

    #[DataProvider('pathsDataProvider')]
    #[Test]
    public function changedCollectionIsShownImmediately(string $path): void
    {
        self::assertStringContainsString('Static EN', $this->getBody($path));

        $this->saveRecord('sys_file_collection', 1, ['title' => 'Changed title']);
        self::assertStringContainsString('Changed title', $this->getBody($path));
    }

    #[DataProvider('pathsDataProvider')]
    #[Test]
    public function changedFilesAreShownImmediately(string $path): void
    {
        self::assertStringNotContainsString('new.txt', $this->getBody($path));

        $folder = $this->get(ResourceFactory::class)->getFolderObjectFromCombinedIdentifier('1:/dm/sub/');
        $file = $folder->createFile('new.txt');
        self::assertStringContainsString('new.txt', $this->getBody($path));

        $file->rename('renamed.txt');
        self::assertStringContainsString('renamed.txt', $this->getBody($path));
    }

    #[Test]
    public function changedFileTitleIsShownImmediately(): void
    {
        self::assertStringContainsString('Alpha Title', $this->getBody('/list'));

        $this->saveRecord('sys_file_metadata', $this->getMetadataUid(self::FILE_ALPHA), ['title' => 'Changed title']);
        self::assertStringContainsString('Changed title', $this->getBody('/list'));
    }

    /**
     * @return array<string, array{string, string, int[]}>
     */
    public static function fileSortingDataProvider(): array
    {
        return [
            'default' => ['/list', '', [self::FILE_ALPHA, self::FILE_UMLAUT, self::FILE_FORBIDDEN_TYPE]],
            'unknown value' => ['/list', 'unknown', [self::FILE_ALPHA, self::FILE_UMLAUT, self::FILE_FORBIDDEN_TYPE]],
            'title' => ['/list', 'title', [self::FILE_UMLAUT, self::FILE_FORBIDDEN_TYPE, self::FILE_ALPHA]],
            'newest first, same date by title' => ['/list', 'date_desc', [self::FILE_UMLAUT, self::FILE_FORBIDDEN_TYPE, self::FILE_ALPHA]],
            'oldest first, same date by title' => ['/list', 'date_asc', [self::FILE_FORBIDDEN_TYPE, self::FILE_ALPHA, self::FILE_UMLAUT]],
            'search' => ['/search', 'title', [self::FILE_UMLAUT, self::FILE_FORBIDDEN_TYPE, self::FILE_ALPHA]],
        ];
    }

    /**
     * @param int[] $expected
     */
    #[DataProvider('fileSortingDataProvider')]
    #[Test]
    public function filesAreSortedAsConfiguredInCollection(string $path, string $sorting, array $expected): void
    {
        $connection = $this->getConnectionPool()->getConnectionForTable('sys_file_metadata');
        $titles = [self::FILE_ALPHA => 'File 10', self::FILE_UMLAUT => 'Äpfel', self::FILE_FORBIDDEN_TYPE => 'File 2'];
        foreach ($titles as $fileUid => $title) {
            $connection->update('sys_file_metadata', ['title' => $title], ['file' => $fileUid]);
        }
        touch($this->getPathOfFile(self::FILE_UMLAUT), 1750000000);
        $connection->update('sys_file', ['modification_date' => 1750000000], ['uid' => self::FILE_UMLAUT]);
        $connection->update('sys_file_collection', ['files_sorting' => $sorting], ['uid' => 1]);

        self::assertSame($expected, array_values(array_intersect(array_keys($this->getDownloadLinks($path)), $expected)));
    }

    #[Test]
    public function translationUsesFileSortingOfDefaultLanguage(): void
    {
        $this->saveRecord('sys_file_collection', 1, ['files_sorting' => 'title']);

        self::assertSame('title', $this->getConnectionPool()->getConnectionForTable('sys_file_collection')
            ->select(['files_sorting'], 'sys_file_collection', ['uid' => 4])->fetchOne());
    }

    #[Test]
    public function filesOfCategoryAreShownAndDelivered(): void
    {
        $this->createCategoryCollection();
        foreach (['/list', '/search'] as $path) {
            self::assertStringContainsString('By category', $this->getBody($path));
            self::assertArrayNotHasKey(self::FILE_WITHOUT_COLLECTION, $this->getDownloadLinks($path));
        }

        $this->saveRecord('sys_file_metadata', $this->getMetadataUid(self::FILE_WITHOUT_COLLECTION), ['categories' => '1']);

        self::assertArrayHasKey(self::FILE_WITHOUT_COLLECTION, $this->getDownloadLinks('/search'));
        $this->request($this->getDownloadLink('/list', self::FILE_WITHOUT_COLLECTION));
        self::assertSame([self::FILE_WITHOUT_COLLECTION => 1], $this->getCounters());
        self::assertArrayHasKey(self::FILE_WITHOUT_COLLECTION, $this->getDownloadLinks('/top'));
    }

    #[Test]
    public function removedFileOfCategoryDoesNotBreakTheList(): void
    {
        $this->createCategoryCollection();
        $this->saveRecord('sys_file_metadata', $this->getMetadataUid(self::FILE_WITHOUT_COLLECTION), ['categories' => '1']);
        $this->getConnectionPool()->getConnectionForTable('sys_file')
            ->delete('sys_file', ['uid' => self::FILE_WITHOUT_COLLECTION]);

        $body = $this->getBody('/list');
        self::assertStringContainsString('By category', $body);
        self::assertStringContainsString('Static EN', $body);
    }

    private function createCategoryCollection(): void
    {
        $this->getConnectionPool()->getConnectionForTable('sys_category')
            ->insert('sys_category', ['uid' => 1, 'pid' => 0, 'title' => 'Category']);
        $this->getConnectionPool()->getConnectionForTable('sys_file_collection')->insert(
            'sys_file_collection',
            ['uid' => 20, 'pid' => 2, 'title' => 'By category', 'type' => 'category', 'category' => 1, 'sorting' => 99]
        );
    }

    private function getMetadataUid(int $fileUid): int
    {
        return (int)$this->getConnectionPool()->getConnectionForTable('sys_file_metadata')
            ->select(['uid'], 'sys_file_metadata', ['file' => $fileUid])->fetchOne();
    }

    /**
     * @return array<string, array{string, string, int|null}>
     */
    public static function cacheLifetimeDataProvider(): array
    {
        return [
            'top downloads' => ['/top', '', 3600],
            'top downloads with own lifetime' => ['/top', '600', 600],
            'top downloads without limit' => ['/top', '0', null],
            'list' => ['/list', '', null],
        ];
    }

    #[DataProvider('cacheLifetimeDataProvider')]
    #[Test]
    public function onlyTopDownloadsLimitCacheLifetime(string $path, string $setting, ?int $expected): void
    {
        if ($setting !== '') {
            $this->writeSite('plugin.tx_reintdownloadmanager_dmtopdownloads.settings.topdcachelifetime = ' . $setting);
        }
        $this->getBody($path);

        $expires = $this->getCacheExpiry();
        if ($expected === null) {
            self::assertGreaterThan(time() + 7200, $expires);
        } else {
            self::assertEqualsWithDelta(time() + $expected, $expires, 30);
        }
    }

    /**
     * @return array<string, array{string, array<string, int>, int|null}>
     */
    public static function collectionDatesDataProvider(): array
    {
        /* full minutes like in the backend */
        $minute = intdiv(time(), 60) * 60;
        $past = $minute - 600;
        $soon = $minute + 600;
        $later = $minute + 1200;
        return [
            'start date' => ['/list', ['starttime' => $soon], $soon],
            'end date' => ['/search', ['endtime' => $soon], $soon],
            'first of both dates' => ['/list', ['starttime' => $soon, 'endtime' => $later], $soon],
            'start date in the past' => ['/list', ['starttime' => $past, 'endtime' => $later], $later],
            'not a full minute' => ['/list', ['starttime' => $soon + 10], $soon + 60],
            'before the lifetime of the top downloads' => ['/top', ['endtime' => $soon], $soon],
            'dates in the past' => ['/list', ['starttime' => $past, 'endtime' => $past], null],
            'hidden collection' => ['/list', ['starttime' => $soon, 'hidden' => 1], null],
        ];
    }

    /**
     * @param array<string, int> $fields
     */
    #[DataProvider('collectionDatesDataProvider')]
    #[Test]
    public function cacheExpiresWithNextDateOfCollection(string $path, array $fields, ?int $expected): void
    {
        $this->getConnectionPool()->getConnectionForTable('sys_file_collection')
            ->update('sys_file_collection', $fields, ['uid' => 1]);
        $this->getBody($path);

        if ($expected === null) {
            self::assertGreaterThan(time() + 7200, $this->getCacheExpiry());
        } else {
            self::assertEqualsWithDelta($expected, $this->getCacheExpiry(), 5);
        }
    }

    /**
     * @throws Exception
     */
    private function getCacheExpiry(): int
    {
        return (int)$this->getConnectionPool()->getConnectionForTable('cache_pages')
            ->executeQuery('SELECT MAX(expires) FROM cache_pages')->fetchOne();
    }

    /**
     * saves a record like an editor in the backend
     *
     * @param array<string, string> $fields
     */
    private function saveRecord(string $table, int $uid, array $fields): void
    {
        $backendUser = $this->setUpBackendUser(1);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($backendUser);
        $dataHandler = $this->get(DataHandler::class);
        $dataHandler->start([$table => [$uid => $fields]], []);
        $dataHandler->process_datamap();
        self::assertSame([], $dataHandler->errorLog);
        unset($GLOBALS['BE_USER'], $GLOBALS['LANG']);
    }

    /**
     * replaces the file uid of a link and adds the valid cHash, like a link created by another plugin
     */
    private function buildLinkToFile(string $link, int $fileUid): string
    {
        [$path, $query] = explode('?', $link, 2);
        parse_str($query, $parameters);
        unset($parameters['cHash']);
        $parameters = array_replace_recursive(
            $parameters,
            ['tx_reintdownloadmanager_dmlist' => ['downloaduid' => (string)$fileUid]]
        );
        $cacheHash = $this->get(CacheHashCalculator::class)->generateForParameters(
            http_build_query(['id' => 10] + $parameters)
        );

        return $path . '?' . http_build_query($parameters + ['cHash' => $cacheHash]);
    }

    private function getBody(string $path): string
    {
        $response = $this->request($path);
        self::assertSame(200, $response->getStatusCode());

        return (string)$response->getBody();
    }

    private function getDownloadLink(string $path, int $fileUid): string
    {
        $links = $this->getDownloadLinks($path);
        self::assertArrayHasKey($fileUid, $links);

        return $links[$fileUid];
    }

    /**
     * @return array<int, string> links of the page by sys_file uid
     */
    private function getDownloadLinks(string $path): array
    {
        preg_match_all('/href="([^"]+downloaduid%5D=(\d+)&amp;[^"]+)"/', $this->getBody($path), $matches);

        $links = [];
        foreach ($matches[2] as $index => $fileUid) {
            $links[(int)$fileUid] = htmlspecialchars_decode($matches[1][$index]);
        }

        return $links;
    }

    /**
     * @param array<string, string> $cookies
     */
    private function request(string $path, array $cookies = [], string $userAgent = ''): ResponseInterface
    {
        return $this->executeFrontendSubRequest(
            (new InternalRequest('https://website.local' . $path))
                ->withCookieParams($cookies)
                ->withHeader('User-Agent', $userAgent)
        );
    }
}
