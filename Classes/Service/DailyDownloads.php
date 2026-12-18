<?php

/*
 * This file is part of the TYPO3 extension "reint_downloadmanager".
 *
 * (c) 2017-2026 Ephraim Härer, RENOLIT SE
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace RENOLIT\ReintDownloadmanager\Service;

use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;

/**
 * Number of downloads per day, in addition to the total number in the counter records.
 */
final readonly class DailyDownloads
{
    private const TABLE = 'tx_reintdownloadmanager_download_day';
    private const COUNTER_TABLE = 'tx_reintdownloadmanager_domain_model_download';

    public function __construct(
        private ConnectionPool $connectionPool,
        private Context $context,
    ) {}

    /**
     * counts a download for the current day
     *
     * @param int $downloadUid uid of the counter record
     */
    public function count(int $downloadUid): void
    {
        $this->add($downloadUid, $this->getFirstDay(1), 1);
    }

    private function add(int $downloadUid, string $day, int $number): void
    {
        if ($this->increment($downloadUid, $day, $number)) {
            return;
        }
        try {
            $this->connectionPool->getConnectionForTable(self::TABLE)->insert(
                self::TABLE,
                ['download' => $downloadUid, 'day' => $day, 'downloads' => $number]
            );
        } catch (UniqueConstraintViolationException) {
            /* created by a simultaneous download */
            $this->increment($downloadUid, $day, $number);
        }
    }

    /**
     * files with the most downloads of the last days, files with a hidden counter are skipped
     *
     * @param int[] $fileUids only consider these files
     * @param int $days number of days including today
     * @param int[] $storagePids pages with the counter records
     * @return list<int> sys_file uids
     * @throws Exception
     */
    public function findTopFileUids(array $fileUids, int $limit, int $days, array $storagePids): array
    {
        if ($fileUids === [] || $storagePids === []) {
            return [];
        }
        /* default restrictions: without hidden and deleted counters */
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::COUNTER_TABLE);
        $rows = $queryBuilder
            ->select('c.sys_file_uid')
            ->addSelectLiteral($queryBuilder->expr()->sum('d.downloads', 'period_downloads'))
            ->from(self::COUNTER_TABLE, 'c')
            ->join('c', self::TABLE, 'd', $queryBuilder->expr()->eq('d.download', $queryBuilder->quoteIdentifier('c.uid')))
            ->where(
                $queryBuilder->expr()->in('c.sys_file_uid', $queryBuilder->createNamedParameter($fileUids, Connection::PARAM_INT_ARRAY)),
                $queryBuilder->expr()->in('c.pid', $queryBuilder->createNamedParameter($storagePids, Connection::PARAM_INT_ARRAY)),
                $queryBuilder->expr()->gte('d.day', $queryBuilder->createNamedParameter($this->getFirstDay($days)))
            )
            ->groupBy('c.uid', 'c.sys_file_uid')
            ->orderBy('period_downloads', 'DESC')
            /* defined order of files with the same number of downloads */
            ->addOrderBy('c.uid', 'ASC')
            ->setMaxResults($limit)
            ->executeQuery()
            ->fetchAllAssociative();

        return array_map(intval(...), array_column($rows, 'sys_file_uid'));
    }

    /**
     * moves the downloads per day to another counter record
     *
     * @throws Exception
     */
    public function move(int $fromDownloadUid, int $toDownloadUid): void
    {
        $connection = $this->connectionPool->getConnectionForTable(self::TABLE);
        $rows = $connection->select(['day', 'downloads'], self::TABLE, ['download' => $fromDownloadUid])->fetchAllAssociative();
        foreach ($rows as $row) {
            $this->add($toDownloadUid, (string)$row['day'], (int)$row['downloads']);
        }
        $connection->delete(self::TABLE, ['download' => $fromDownloadUid]);
    }

    /**
     * removes the days of counter records which do not exist anymore
     *
     * @throws Exception
     */
    public function removeOrphanedDays(): void
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $queryBuilder->getRestrictions()->removeAll();
        $orphanedUids = $queryBuilder
            ->select('d.download')
            ->distinct()
            ->from(self::TABLE, 'd')
            ->leftJoin('d', self::COUNTER_TABLE, 'c', $queryBuilder->expr()->eq('c.uid', $queryBuilder->quoteIdentifier('d.download')))
            ->where($queryBuilder->expr()->isNull('c.uid'))
            ->executeQuery()
            ->fetchFirstColumn();

        foreach (array_chunk(array_map(intval(...), $orphanedUids), 1000) as $uids) {
            $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
            $queryBuilder
                ->delete(self::TABLE)
                ->where($queryBuilder->expr()->in('download', $queryBuilder->createNamedParameter($uids, Connection::PARAM_INT_ARRAY)))
                ->executeStatement();
        }
    }

    /**
     * @param int $days number of days to keep, including today
     * @return int number of removed records
     */
    public function removeOlderThan(int $days): int
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);

        return $queryBuilder
            ->delete(self::TABLE)
            ->where($queryBuilder->expr()->lt('day', $queryBuilder->createNamedParameter($this->getFirstDay($days))))
            ->executeStatement();
    }

    private function increment(int $downloadUid, string $day, int $number): bool
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);

        return $queryBuilder
            ->update(self::TABLE)
            ->set('downloads', $queryBuilder->quoteIdentifier('downloads') . ' + ' . $number, false)
            ->where(
                $queryBuilder->expr()->eq('download', $queryBuilder->createNamedParameter($downloadUid, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('day', $queryBuilder->createNamedParameter($day))
            )
            ->executeStatement() > 0;
    }

    /**
     * first day of a period which ends today, 1 is today
     */
    public function getFirstDay(int $days): string
    {
        $now = (new \DateTimeImmutable())->setTimestamp((int)$this->context->getPropertyFromAspect('date', 'timestamp'));

        return $now->modify(sprintf('-%d days', max(1, $days) - 1))->format('Y-m-d');
    }
}
