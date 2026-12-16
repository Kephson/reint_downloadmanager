<?php

declare(strict_types=1);

namespace RENOLIT\ReintDownloadmanager\Service;

/* * *************************************************************
 *
 *  Copyright notice
 *
 *  (c) 2017-2026 Ephraim Härer <ephraim.haerer@renolit.com>, RENOLIT SE
 *
 *  All rights reserved
 *
 *  This script is part of the TYPO3 project. The TYPO3 project is
 *  free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 3 of the License, or
 *  (at your option) any later version.
 *
 *  The GNU General Public License can be found at
 *  http://www.gnu.org/copyleft/gpl.html.
 *
 *  This script is distributed in the hope that it will be useful,
 *  but WITHOUT ANY WARRANTY; without even the implied warranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *  GNU General Public License for more details.
 *
 *  This copyright notice MUST APPEAR in all copies of the script!
 * ************************************************************* */

use Doctrine\DBAL\Exception;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;

/**
 * Removes download counter records whose sys_file record does not exist anymore.
 */
final class DownloadCleanupService
{
    private const TABLE = 'tx_reintdownloadmanager_domain_model_download';

    public function __construct(
        private readonly ConnectionPool $connectionPool,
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

        return $this->deleteByUids(array_map('intval', $orphanedUids));
    }

    /**
     * removes the counter records of one file, e.g. after the file was deleted
     *
     * @return int number of removed records
     */
    public function removeEntriesForFile(int $fileUid): int
    {
        if ($fileUid <= 0) {
            return 0;
        }

        return $this->connectionPool->getConnectionForTable(self::TABLE)->delete(
            self::TABLE,
            ['sys_file_uid' => $fileUid],
            [Connection::PARAM_INT]
        );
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
