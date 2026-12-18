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

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use RENOLIT\ReintDownloadmanager\Command\CleanupDownloadsCommand;
use RENOLIT\ReintDownloadmanager\Service\DailyDownloads;
use RENOLIT\ReintDownloadmanager\Tests\Functional\AbstractDownloadManagerTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use TYPO3\CMS\Core\Resource\ResourceFactory;

final class DailyDownloadsTest extends AbstractDownloadManagerTestCase
{
    private const TABLE = 'tx_reintdownloadmanager_download_day';

    /**
     * the uid of each counter is the uid of the file
     */
    protected function setUp(): void
    {
        parent::setUp();
        $connection = $this->getConnectionPool()->getConnectionForTable(self::COUNTER_TABLE);
        $counters = [
            ['uid' => self::FILE_ALPHA, 'pid' => 0, 'hidden' => 0],
            ['uid' => self::FILE_UMLAUT, 'pid' => 0, 'hidden' => 0],
            ['uid' => self::FILE_GERMAN, 'pid' => 0, 'hidden' => 1],
            ['uid' => self::FILE_PRIVATE, 'pid' => 3, 'hidden' => 0],
        ];
        foreach ($counters as $counter) {
            $connection->insert(self::COUNTER_TABLE, $counter + ['sys_file_uid' => $counter['uid'], 'downloads' => 50]);
        }
        $days = [
            [self::FILE_ALPHA, 0, 2],
            [self::FILE_ALPHA, 6, 2],
            [self::FILE_ALPHA, 7, 90],
            [self::FILE_UMLAUT, 1, 3],
            [self::FILE_GERMAN, 0, 99],
            [self::FILE_PRIVATE, 0, 99],
        ];
        foreach ($days as [$downloadUid, $daysAgo, $downloads]) {
            $connection->insert(self::TABLE, [
                'download' => $downloadUid,
                'day' => date('Y-m-d', strtotime('-' . $daysAgo . ' days')),
                'downloads' => $downloads,
            ]);
        }
    }

    /**
     * @return array<string, array{int, int, int[]}>
     */
    public static function periodsDataProvider(): array
    {
        return [
            'today' => [1, 10, [self::FILE_ALPHA]],
            'two days' => [2, 10, [self::FILE_UMLAUT, self::FILE_ALPHA]],
            'one week' => [7, 10, [self::FILE_ALPHA, self::FILE_UMLAUT]],
            'limit' => [7, 1, [self::FILE_ALPHA]],
        ];
    }

    /**
     * @param int[] $expected
     */
    #[DataProvider('periodsDataProvider')]
    #[Test]
    public function topFilesDependOnPeriod(int $days, int $limit, array $expected): void
    {
        $fileUids = [self::FILE_ALPHA, self::FILE_UMLAUT, self::FILE_GERMAN, self::FILE_PRIVATE];

        self::assertSame($expected, $this->get(DailyDownloads::class)->findTopFileUids($fileUids, $limit, $days, [0]));
    }

    #[Test]
    public function downloadsOfOneDayAreAdded(): void
    {
        $subject = $this->get(DailyDownloads::class);
        $subject->count(self::FILE_ALPHA);
        $subject->count(self::FILE_UMLAUT);
        $subject->count(self::FILE_UMLAUT);

        self::assertSame(3, $this->getDownloadsOfToday(self::FILE_ALPHA));
        self::assertSame(2, $this->getDownloadsOfToday(self::FILE_UMLAUT));
    }

    #[Test]
    public function deletingFileRemovesOnlyItsDays(): void
    {
        $this->get(ResourceFactory::class)->getFileObject(self::FILE_ALPHA)->delete();

        self::assertSame(3, $this->countDays());
    }

    #[Test]
    public function commandRemovesOldDaysOnlyIfRequested(): void
    {
        $tester = new CommandTester($this->get(CleanupDownloadsCommand::class));

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertSame(6, $this->countDays());
        foreach (['0', '-1', 'abc'] as $invalid) {
            self::assertSame(Command::INVALID, $tester->execute(['--keep-days' => $invalid]));
        }
        self::assertSame(6, $this->countDays());
        self::assertSame(Command::SUCCESS, $tester->execute(['--keep-days' => '7']));
        self::assertSame(5, $this->countDays());
        self::assertSame(50, $this->getCounters()[self::FILE_ALPHA]);
    }

    private function countDays(): int
    {
        return $this->getConnectionPool()->getConnectionForTable(self::TABLE)->count('*', self::TABLE, []);
    }

    private function getDownloadsOfToday(int $downloadUid): int
    {
        return (int)$this->getConnectionPool()->getConnectionForTable(self::TABLE)
            ->select(['downloads'], self::TABLE, ['download' => $downloadUid, 'day' => date('Y-m-d')])
            ->fetchOne();
    }
}
