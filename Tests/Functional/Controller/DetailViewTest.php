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

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use RENOLIT\ReintDownloadmanager\Tests\Functional\AbstractDownloadManagerTestCase;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Resource\ResourceFactory;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Frontend\Page\CacheHashCalculator;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;

final class DetailViewTest extends AbstractDownloadManagerTestCase
{
    private const SETUP = 'plugin.tx_reintdownloadmanager_%s.settings.filelink = detail';
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    /**
     * @return array<string, array{string, string}>
     */
    public static function elementsDataProvider(): array
    {
        return [
            'list' => ['/list', 'dmlist'],
            'top downloads' => ['/top', 'dmtopdownloads'],
            'search' => ['/search', 'dmfilesearch'],
        ];
    }

    #[DataProvider('elementsDataProvider')]
    #[Test]
    public function detailsAreShownBeforeDownload(string $path, string $plugin): void
    {
        $this->getConnectionPool()->getConnectionForTable(self::COUNTER_TABLE)
            ->insert(self::COUNTER_TABLE, ['pid' => 0, 'sys_file_uid' => self::FILE_ALPHA, 'downloads' => 1]);
        $this->writeSite(sprintf(self::SETUP, $plugin));

        $overview = $this->getBody($path);
        self::assertStringNotContainsString('downloaduid', $overview);
        $details = $this->getBody($this->findLink($overview, 'fileuid', self::FILE_ALPHA));

        self::assertStringContainsString('<h2>Alpha Title</h2>', $details);
        self::assertMatchesRegularExpression('#<title>Alpha Title\b#', $details);
        self::assertStringContainsString('alpha.txt', $details);
        self::assertStringContainsString('About &lt;b&gt;alpha&lt;/b&gt;', $details);
        self::assertStringContainsString('2023-11-14', $details);
        self::assertStringContainsString('href="' . $path . '"', $details);
        self::assertStringNotContainsString('<img', $details);
        self::assertSame([self::FILE_ALPHA => 1], $this->getCounters());

        $response = $this->request($this->findLink($details, 'downloaduid', self::FILE_ALPHA));
        self::assertStringContainsString('alpha.txt', $response->getHeaderLine('Content-Disposition'));
        self::assertSame([self::FILE_ALPHA => 2], $this->getCounters());
    }

    #[Test]
    public function contentElementOverridesDefault(): void
    {
        $connection = $this->getConnectionPool()->getConnectionForTable('tt_content');
        $flexForm = (string)$connection->select(['pi_flexform'], 'tt_content', ['uid' => 1])->fetchOne();
        $field = '<field index="settings.filelink"><value index="vDEF">%s</value></field><field index="settings.lbpid">';
        $this->writeSite(sprintf(self::SETUP, 'dmlist'));

        foreach (['' => 'fileuid', 'detail' => 'fileuid', 'download' => 'downloaduid'] as $value => $argument) {
            $connection->update(
                'tt_content',
                ['pi_flexform' => str_replace('<field index="settings.lbpid">', sprintf($field, $value), $flexForm)],
                ['uid' => 1]
            );
            $this->writeSite(sprintf(self::SETUP, 'dmlist'));
            self::assertNotSame('', $this->findLink($this->getBody('/list'), $argument, self::FILE_ALPHA));
        }
    }

    #[Test]
    public function imageAndDescriptionOfMetadataAreShownInAllLanguages(): void
    {
        $this->writeSite(sprintf(self::SETUP, 'dmlist'));
        $link = $this->findLink($this->getBody('/list'), 'fileuid', self::FILE_FOLDER_BETA);
        $germanLink = $this->findLink($this->getBody('/de/list'), 'fileuid', self::FILE_FOLDER_BETA);
        self::assertStringNotContainsString('<img', $this->getBody($link));
        self::assertStringNotContainsString('<img', $this->getBody($germanLink));

        $metadataUid = $this->getMetadataUid(self::FILE_FOLDER_BETA);
        $this->process([
            'sys_file_metadata' => [$metadataUid => [
                'tx_reintdownloadmanager_image' => 'NEW1',
                'tx_reintdownloadmanager_description' => '<p>Long <strong>description</strong></p>',
            ]],
            'sys_file_reference' => ['NEW1' => ['pid' => 0, 'uid_local' => $this->createImage('1:/'), 'alternative' => 'Cover']],
        ]);
        $details = $this->getBody($link);
        self::assertStringContainsString('<strong>description</strong>', $details);
        self::assertMatchesRegularExpression('#<img[^>]+alt="Cover"#', $details);

        $this->process([], ['sys_file_metadata' => [$metadataUid => ['localize' => 1]]]);
        $details = $this->getBody($germanLink);
        self::assertMatchesRegularExpression('#<img[^>]+alt="Cover"#', $details);
        self::assertStringContainsString('Zurück zur Übersicht', $details);
    }

    #[Test]
    public function onlyPublicImagesAreTheirOwnPreview(): void
    {
        $this->writeSite(sprintf(self::SETUP, 'dmlist'));
        $publicImage = $this->createImage('1:/dm/sub/');
        $details = $this->getBody($this->findLink($this->getBody('/list'), 'fileuid', $publicImage));
        self::assertStringContainsString('<img', $details);

        $privateImage = $this->createImage('2:/');
        $this->getConnectionPool()->getConnectionForTable('sys_file_reference')
            ->update('sys_file_reference', ['uid_local' => $privateImage], ['uid' => 16]);
        $this->writeSite(sprintf(self::SETUP, 'dmlist'));
        $details = $this->getBody($this->findLink($this->getBody('/list'), 'fileuid', $privateImage));
        self::assertStringContainsString('image.png', $details);
        self::assertStringNotContainsString('<img', $details);
    }

    #[Test]
    public function titleOfFileReferenceIsShownAndUpdated(): void
    {
        $this->writeSite(sprintf(self::SETUP, 'dmlist'));
        $link = $this->findLink($this->getBody('/list'), 'fileuid', self::FILE_ALPHA);
        self::assertStringContainsString('<h2>Alpha Title</h2>', $this->getBody($link));

        $this->process(['sys_file_reference' => [11 => ['title' => 'Own title']]]);
        self::assertStringContainsString('<h2>Own title</h2>', $this->getBody($link));
        self::assertStringContainsString('Own title', $this->getBody('/list'));
    }

    /**
     * @return array<string, array{int, int}>
     */
    public static function unavailableFilesDataProvider(): array
    {
        return [
            'file without collection' => [self::FILE_WITHOUT_COLLECTION, 1],
            'file of hidden collection' => [self::FILE_IN_HIDDEN_COLLECTION, 1],
            'unknown file' => [999, 1],
        ];
    }

    #[DataProvider('unavailableFilesDataProvider')]
    #[Test]
    public function unavailableFilesAreNotFound(int $fileUid, int $element): void
    {
        $this->writeSite(sprintf(self::SETUP, 'dmlist'));

        self::assertSame(404, $this->request($this->buildDetailLink($fileUid, $element))->getStatusCode());
    }

    #[Test]
    public function removedFileIsNotFound(): void
    {
        $this->writeSite(sprintf(self::SETUP, 'dmlist'));
        unlink($this->getPathOfFile(self::FILE_ALPHA));

        self::assertSame(404, $this->request($this->buildDetailLink(self::FILE_ALPHA, 1))->getStatusCode());
    }

    #[Test]
    public function detailsAreNotFoundIfNotEnabled(): void
    {
        self::assertSame(404, $this->request($this->buildDetailLink(self::FILE_ALPHA, 1))->getStatusCode());
    }

    #[Test]
    public function otherElementOnPageStillShowsItsFiles(): void
    {
        $connection = $this->getConnectionPool()->getConnectionForTable('tt_content');
        $row = $connection->select(['*'], 'tt_content', ['uid' => 1])->fetchAssociative();
        self::assertIsArray($row);
        $connection->insert('tt_content', ['uid' => 50, 'sorting' => 99] + $row);
        $this->writeSite(sprintf(self::SETUP, 'dmlist'));

        $body = $this->getBody($this->buildDetailLink(self::FILE_ALPHA, 50));
        self::assertSame(1, substr_count($body, 'class="dm-detail"'));
        self::assertStringContainsString('id="accordion-1"', $body);
        self::assertStringNotContainsString('id="accordion-50"', $body);
    }

    private function createImage(string $folder): int
    {
        foreach ([1, 2] as $storageUid) {
            $this->get(StorageRepository::class)->findByUid($storageUid)?->setEvaluatePermissions(false);
        }
        $file = $this->get(ResourceFactory::class)->getFolderObjectFromCombinedIdentifier($folder)->createFile('image.png');
        $file->setContents((string)base64_decode(self::PNG, true));

        return $file->getUid();
    }

    private function getMetadataUid(int $fileUid): int
    {
        return (int)$this->getConnectionPool()->getConnectionForTable('sys_file_metadata')
            ->select(['uid'], 'sys_file_metadata', ['file' => $fileUid, 'sys_language_uid' => 0])
            ->fetchOne();
    }

    /**
     * @param array<string, array<int|string, array<string, mixed>>> $data
     * @param array<string, array<int, array<string, mixed>>> $commands
     */
    private function process(array $data, array $commands = []): void
    {
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($this->setUpBackendUser(1));
        $dataHandler = $this->get(DataHandler::class);
        $dataHandler->start($data, $commands);
        $dataHandler->process_datamap();
        $dataHandler->process_cmdmap();
        self::assertSame([], $dataHandler->errorLog);
        unset($GLOBALS['BE_USER'], $GLOBALS['LANG']);
    }

    private function buildDetailLink(int $fileUid, int $element): string
    {
        $parameters = ['tx_reintdownloadmanager_dmlist' => [
            'action' => 'detail',
            'controller' => 'Manager',
            'element' => (string)$element,
            'fileuid' => (string)$fileUid,
        ]];
        $cacheHash = $this->get(CacheHashCalculator::class)->generateForParameters(http_build_query(['id' => 10] + $parameters));

        return '/list?' . http_build_query($parameters + ['cHash' => $cacheHash]);
    }

    private function findLink(string $body, string $argument, int $fileUid): string
    {
        self::assertSame(1, preg_match('/href="([^"]+' . $argument . '%5D=' . $fileUid . '&amp;[^"]+)"/', $body, $matches));

        return htmlspecialchars_decode($matches[1]);
    }

    private function getBody(string $path): string
    {
        $response = $this->request($path);
        self::assertSame(200, $response->getStatusCode());

        return (string)$response->getBody();
    }

    private function request(string $path): ResponseInterface
    {
        return $this->executeFrontendSubRequest(new InternalRequest('https://website.local' . $path));
    }
}
