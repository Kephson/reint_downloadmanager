<?php

/*
 * This file is part of the TYPO3 extension "reint_downloadmanager".
 *
 * (c) 2017-2026 Ephraim Härer, RENOLIT SE
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace RENOLIT\ReintDownloadmanager\Tests\Functional\Domain\Repository;

use PHPUnit\Framework\Attributes\Test;
use RENOLIT\ReintDownloadmanager\Domain\Repository\DownloadRepository;
use RENOLIT\ReintDownloadmanager\Tests\Functional\AbstractDownloadManagerTestCase;

final class DownloadRepositoryTest extends AbstractDownloadManagerTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $connection = $this->getConnectionPool()->getConnectionForTable(self::COUNTER_TABLE);
        foreach ([[1, self::FILE_ALPHA, 5, 0], [2, self::FILE_FOLDER_BETA, 7, 0], [3, self::FILE_PRIVATE, 9, 1]] as [$uid, $fileUid, $downloads, $hidden]) {
            $connection->insert(
                self::COUNTER_TABLE,
                ['uid' => $uid, 'pid' => 0, 'sys_file_uid' => $fileUid, 'downloads' => $downloads, 'hidden' => $hidden]
            );
        }
    }

    #[Test]
    public function incrementsOnlyTheGivenCounter(): void
    {
        $subject = $this->get(DownloadRepository::class);

        self::assertTrue($subject->incrementDownloads(1));
        self::assertFalse($subject->incrementDownloads(99));
        self::assertFalse($subject->incrementDownloads(0));
        self::assertSame(
            [self::FILE_ALPHA => 6, self::FILE_FOLDER_BETA => 7, self::FILE_PRIVATE => 9],
            $this->getCounters()
        );
    }

    #[Test]
    public function findsCounterOfFileIncludingHiddenRecords(): void
    {
        $subject = $this->get(DownloadRepository::class);

        self::assertSame(5, $subject->getOneBySysFileUid(self::FILE_ALPHA)?->getDownloads());
        self::assertSame(9, $subject->getOneBySysFileUid(self::FILE_PRIVATE)?->getDownloads());
        self::assertNull($subject->getOneBySysFileUid(self::FILE_GERMAN));
    }

    #[Test]
    public function topDownloadsAreSortedAndLimitedWithoutHiddenRecords(): void
    {
        $subject = $this->get(DownloadRepository::class);
        $find = static fn(array $fileUids, int $limit): array => array_map(
            static fn($download): int => $download->getSysFileUid(),
            $subject->findTopDownloadList($fileUids, $limit)->toArray()
        );
        $all = [self::FILE_ALPHA, self::FILE_FOLDER_BETA, self::FILE_PRIVATE];

        self::assertSame([self::FILE_FOLDER_BETA, self::FILE_ALPHA], $find($all, 10));
        self::assertSame([self::FILE_FOLDER_BETA], $find($all, 1));
        self::assertSame([self::FILE_ALPHA], $find([self::FILE_ALPHA], 10));
    }

    #[Test]
    public function topDownloadsWithSameCounterAreSortedByUid(): void
    {
        $connection = $this->getConnectionPool()->getConnectionForTable(self::COUNTER_TABLE);
        $connection->insert(self::COUNTER_TABLE, ['uid' => 5, 'pid' => 0, 'sys_file_uid' => self::FILE_GERMAN, 'downloads' => 5]);
        $connection->insert(self::COUNTER_TABLE, ['uid' => 4, 'pid' => 0, 'sys_file_uid' => self::FILE_UMLAUT, 'downloads' => 5]);

        $downloads = $this->get(DownloadRepository::class)
            ->findTopDownloadList([self::FILE_GERMAN, self::FILE_UMLAUT, self::FILE_ALPHA], 10)
            ->toArray();

        self::assertSame(
            [self::FILE_ALPHA, self::FILE_UMLAUT, self::FILE_GERMAN],
            array_map(static fn($download): int => $download->getSysFileUid(), $downloads)
        );
    }
}
