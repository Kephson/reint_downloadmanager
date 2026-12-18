<?php

/*
 * This file is part of the TYPO3 extension "reint_downloadmanager".
 *
 * (c) 2017-2026 Ephraim Härer, RENOLIT SE
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace RENOLIT\ReintDownloadmanager\Tests\Unit\Service;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use RENOLIT\ReintDownloadmanager\Service\FileDeliveryService;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\ResourceStorage;
use TYPO3\CMS\Core\Resource\Security\FileNameValidator;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class FileDeliveryServiceTest extends UnitTestCase
{
    private const PUBLIC_URL = 'https://example.com/fileadmin/file.pdf';

    private FileDeliveryService $subject;

    protected function setUp(): void
    {
        parent::setUp();
        $this->subject = new FileDeliveryService(new FileNameValidator());
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function fileNamesDataProvider(): array
    {
        return [
            'pdf' => ['manual.pdf', true],
            'upper case extension' => ['MANUAL.PDF', true],
            'umlauts and spaces' => ['Übersicht 2024.docx', true],
            'without extension' => ['README', true],
            'php' => ['shell.php', false],
            'php in the middle' => ['shell.php.txt', false],
            'phar' => ['tool.phar', false],
            'ini' => ['settings.ini', false],
            'upper case ini' => ['SETTINGS.INI', false],
            'env' => ['.env', false],
            'sql dump' => ['dump.sql', false],
            'htaccess' => ['.htaccess', false],
            'htpasswd' => ['.htpasswd', false],
            'empty' => ['', false],
        ];
    }

    #[DataProvider('fileNamesDataProvider')]
    #[Test]
    public function accessDependsOnFileType(string $fileName, bool $expected): void
    {
        self::assertSame($expected, $this->subject->isAccessAllowed($this->createFile($fileName)));
    }

    #[Test]
    public function redirectUrlIsNullByDefault(): void
    {
        self::assertNull($this->subject->getRedirectUrl($this->createFile(), [], new ServerRequest()));
    }

    #[Test]
    public function redirectUrlIsNullForNonPublicStorage(): void
    {
        $file = $this->createFile('file.pdf', false);
        self::assertNull($this->subject->getRedirectUrl($file, ['redirecttofile' => '1'], new ServerRequest()));
    }

    /**
     * @return array<string, array{string, string, int, string}>
     */
    public static function redirectUrlDataProvider(): array
    {
        return [
            'without timestamp' => [self::PUBLIC_URL, '0', 1700000000, self::PUBLIC_URL],
            'with timestamp' => [self::PUBLIC_URL, '1', 1700000000, self::PUBLIC_URL . '?v=1700000000'],
            'url with query' => [self::PUBLIC_URL . '?a=b', '1', 1700000000, self::PUBLIC_URL . '?a=b&v=1700000000'],
            'unknown timestamp' => [self::PUBLIC_URL, '1', 0, self::PUBLIC_URL],
        ];
    }

    #[DataProvider('redirectUrlDataProvider')]
    #[Test]
    public function redirectUrlContainsModificationTime(string $publicUrl, string $addTimestamp, int $time, string $expected): void
    {
        $file = $this->createFile('file.pdf', true, $publicUrl, $time);
        $settings = ['redirecttofile' => '1', 'addfiletstamp' => $addTimestamp];
        self::assertSame($expected, $this->subject->getRedirectUrl($file, $settings, new ServerRequest()));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function contentDispositionDataProvider(): array
    {
        return [
            'simple' => ['file.pdf', 'attachment; filename=file.pdf'],
            'umlauts' => [
                'Übersicht 2024.pdf',
                'attachment; filename="Uebersicht 2024.pdf"; filename*=utf-8\'\'%C3%9Cbersicht%202024.pdf',
            ],
            'other characters' => ['日.pdf', 'attachment; filename=_.pdf; filename*=utf-8\'\'%E6%97%A5.pdf'],
            'header injection' => ["a\r\nX-Evil: 1.pdf", 'attachment; filename="aX-Evil 1.pdf"'],
            'path separators' => ['../../a.pdf', 'attachment; filename=....a.pdf'],
            'nothing left' => ['???', 'attachment; filename=download'],
        ];
    }

    #[DataProvider('contentDispositionDataProvider')]
    #[Test]
    public function downloadResponseHasSafeFileName(string $fileName, string $expected): void
    {
        $response = $this->subject->createDownloadResponse($this->createFile($fileName), new ServerRequest());
        self::assertSame($expected, $response->getHeaderLine('Content-Disposition'));
    }

    #[Test]
    public function downloadResponseIsNeverCachedOrDisplayed(): void
    {
        $response = $this->subject->createDownloadResponse($this->createFile('page.html'), new ServerRequest());
        self::assertSame('application/octet-stream', $response->getHeaderLine('Content-Type'));
        self::assertSame('nosniff', $response->getHeaderLine('X-Content-Type-Options'));
        self::assertStringContainsString('no-store', $response->getHeaderLine('Cache-Control'));
    }

    private function createFile(
        string $name = 'file.pdf',
        bool $isPublic = true,
        string $publicUrl = self::PUBLIC_URL,
        int $modificationTime = 1700000000,
    ): File {
        $storage = self::createStub(ResourceStorage::class);
        $storage->method('isPublic')->willReturn($isPublic);
        $storage->method('streamFile')->willReturn(new Response());
        $file = self::createStub(File::class);
        $file->method('getName')->willReturn($name);
        $file->method('getStorage')->willReturn($storage);
        $file->method('getPublicUrl')->willReturn($publicUrl);
        $file->method('getModificationTime')->willReturn($modificationTime);

        return $file;
    }
}
