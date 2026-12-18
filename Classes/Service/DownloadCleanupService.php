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
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;

/**
 * Removes download counter records whose sys_file record does not exist anymore, and old daily downloads.
 */
final readonly class DownloadCleanupService
{
    private const TABLE = 'tx_reintdownloadmanager_domain_model_download';

    public function __construct(
        private ConnectionPool $connectionPool,
        private DailyDownloads $dailyDownloads,
    ) {}

    /**
     * removes all counter records of files which do not exist anymore in sys_file
     *
     * @return int number of removed records
     * @throws Exception
     */
    public function removeOrphanedEntries(): int
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        /* also find hidden or soft deleted counter records */
        $queryBuilder->getRestrictions()->removeAll();
        $orphanedUids = $queryBuilder
            ->select('d.uid')
            ->from(self::TABLE, 'd')
            ->leftJoin(
                'd',
                'sys_file',
                'f',
                $queryBuilder->expr()->eq('f.uid', $queryBuilder->quoteIdentifier('d.sys_file_uid'))
            )
            ->where($queryBuilder->expr()->isNull('f.uid'))
            ->executeQuery()
            ->fetchFirstColumn();

        $removed = $this->deleteByUids(array_map(intval(...), $orphanedUids));
        $this->dailyDownloads->removeOrphanedDays();

        return $removed;
    }

    /**
     * removes the counter records of one file, e.g. after the file was deleted
     *
     * @return int number of removed records
     * @throws Exception
     */
    public function removeEntriesForFile(int $fileUid): int
    {
        if ($fileUid <= 0) {
            return 0;
        }

        $removed = $this->connectionPool->getConnectionForTable(self::TABLE)->delete(
            self::TABLE,
            ['sys_file_uid' => $fileUid],
            [Connection::PARAM_INT]
        );
        if ($removed > 0) {
            $this->dailyDownloads->removeOrphanedDays();
        }

        return $removed;
    }

    /**
     * removes the downloads per day, the total numbers are kept
     *
     * @param int $days number of days to keep, including today
     * @return int number of removed records
     */
    public function removeDailyDownloadsOlderThan(int $days): int
    {
        return $this->dailyDownloads->removeOlderThan($days);
    }

    /**
     * @param int[] $uids
     */
    private function deleteByUids(array $uids): int
    {
        $removed = 0;
        foreach (array_chunk($uids, 1000) as $uidChunk) {
            $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
            $removed += $queryBuilder
                ->delete(self::TABLE)
                ->where(
                    $queryBuilder->expr()->in(
                        'uid',
                        $queryBuilder->createNamedParameter($uidChunk, Connection::PARAM_INT_ARRAY)
                    )
                )
                ->executeStatement();
        }

        return $removed;
    }
}
