<?php

/*
 * This file is part of the TYPO3 extension "reint_downloadmanager".
 *
 * (c) 2017-2026 Ephraim Härer, RENOLIT SE
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace RENOLIT\ReintDownloadmanager\Tests\Functional\Service;

use PHPUnit\Framework\Attributes\Test;
use RENOLIT\ReintDownloadmanager\Command\CleanupDownloadsCommand;
use RENOLIT\ReintDownloadmanager\Tests\Functional\AbstractDownloadManagerTestCase;
use RENOLIT\ReintDownloadmanager\Updates\MergeDuplicateCounters;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use TYPO3\CMS\Core\Resource\ResourceFactory;

final class DownloadCleanupServiceTest extends AbstractDownloadManagerTestCase
{
    private const DAY_TABLE = 'tx_reintdownloadmanager_download_day';

    protected function setUp(): void
    {
        parent::setUp();
        $connection = $this->getConnectionPool()->getConnectionForTable(self::COUNTER_TABLE);
        foreach ([self::FILE_ALPHA, self::FILE_FOLDER_BETA, 777] as $fileUid) {
            $connection->insert(self::COUNTER_TABLE, ['pid' => 0, 'sys_file_uid' => $fileUid, 'downloads' => 1]);
        }
    }

    #[Test]
    public function commandRemovesOnlyOrphanedCounters(): void
    {
        $tester = new CommandTester($this->get(CleanupDownloadsCommand::class));

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertSame([self::FILE_ALPHA => 1, self::FILE_FOLDER_BETA => 1], $this->getCounters());
    }

    #[Test]
    public function duplicateCountersAreMerged(): void
    {
        $connection = $this->getConnectionPool()->getConnectionForTable(self::COUNTER_TABLE);
        $connection->truncate(self::COUNTER_TABLE);
        $counters = [
            ['uid' => 1, 'pid' => 0, 'sys_file_uid' => self::FILE_ALPHA, 'downloads' => 40],
            ['uid' => 2, 'pid' => 0, 'sys_file_uid' => self::FILE_ALPHA, 'downloads' => 2, 'hidden' => 1],
            ['uid' => 3, 'pid' => 0, 'sys_file_uid' => self::FILE_ALPHA, 'downloads' => 1],
            /* not merged: other storage page, deleted, other file */
            ['uid' => 4, 'pid' => 3, 'sys_file_uid' => self::FILE_ALPHA, 'downloads' => 5],
            ['uid' => 5, 'pid' => 0, 'sys_file_uid' => self::FILE_ALPHA, 'downloads' => 9, 'deleted' => 1],
            ['uid' => 6, 'pid' => 0, 'sys_file_uid' => self::FILE_FOLDER_BETA, 'downloads' => 7],
        ];
        foreach ($counters as $counter) {
            $connection->insert(self::COUNTER_TABLE, $counter);
        }
        foreach ([[1, '2026-12-01', 10], [2, '2026-12-01', 1], [2, '2026-12-02', 1], [3, '2026-12-02', 1], [6, '2026-12-01', 7]] as [$uid, $day, $downloads]) {
            $connection->insert(self::DAY_TABLE, ['download' => $uid, 'day' => $day, 'downloads' => $downloads]);
        }

        $wizard = $this->get(MergeDuplicateCounters::class);
        self::assertTrue($wizard->updateNecessary());
        self::assertTrue($wizard->executeUpdate());
        self::assertFalse($wizard->updateNecessary());

        /* select() of the connection would skip hidden records */
        $queryBuilder = $connection->createQueryBuilder();
        $queryBuilder->getRestrictions()->removeAll();
        $rows = $queryBuilder->select('uid', 'downloads', 'hidden')->from(self::COUNTER_TABLE)->where('deleted = 0')->orderBy('uid')
            ->executeQuery()->fetchAllNumeric();
        self::assertEquals([[1, 43, 1], [4, 5, 0], [6, 7, 0]], $rows);
        $days = $connection->select(['download', 'day', 'downloads'], self::DAY_TABLE, [], [], ['download' => 'ASC', 'day' => 'ASC'])->fetchAllNumeric();
        self::assertEquals([[1, '2026-12-01', 11], [1, '2026-12-02', 2], [6, '2026-12-01', 7]], $days);
    }

    #[Test]
    public function commandMergesDuplicates(): void
    {
        $this->getConnectionPool()->getConnectionForTable(self::COUNTER_TABLE)
            ->insert(self::COUNTER_TABLE, ['pid' => 0, 'sys_file_uid' => self::FILE_ALPHA, 'downloads' => 4]);
        $tester = new CommandTester($this->get(CleanupDownloadsCommand::class));

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertStringContainsString('Merged 1 duplicate', $tester->getDisplay());
        self::assertSame([self::FILE_ALPHA => 5, self::FILE_FOLDER_BETA => 1], $this->getCounters());
    }

    #[Test]
    public function deletingFileRemovesItsCounter(): void
    {
        $this->get(ResourceFactory::class)->getFileObject(self::FILE_ALPHA)->delete();

        self::assertSame([self::FILE_FOLDER_BETA => 1, 777 => 1], $this->getCounters());
    }
}
