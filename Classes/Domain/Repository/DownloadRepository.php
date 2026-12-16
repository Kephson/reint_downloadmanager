<?php

namespace RENOLIT\ReintDownloadmanager\Domain\Repository;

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

use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Extbase\Persistence\Repository;
use TYPO3\CMS\Extbase\Persistence\QueryInterface;

/**
 * The repository for download statistics
 */
class DownloadRepository extends Repository
{
    private const TABLE = 'tx_reintdownloadmanager_domain_model_download';

    protected ConnectionPool $connectionPool;

    protected Context $context;

    public function injectConnectionPool(ConnectionPool $connectionPool): void
    {
        $this->connectionPool = $connectionPool;
    }

    public function injectContext(Context $context): void
    {
        $this->context = $context;
    }

    /**
     * increments the counter of a download record atomically in the database
     * (no read-modify-write, so parallel downloads are not lost)
     *
     * @param int $downloadUid uid of the download record
     * @return bool true if the record was updated
     */
    public function incrementDownloads(int $downloadUid): bool
    {
        if ($downloadUid <= 0) {
            return false;
        }
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $affectedRows = $queryBuilder
            ->update(self::TABLE)
            ->set('downloads', $queryBuilder->quoteIdentifier('downloads') . ' + 1', false)
            ->set('tstamp', (int)$this->context->getPropertyFromAspect('date', 'timestamp'), true, Connection::PARAM_INT)
            ->where(
                $queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($downloadUid, Connection::PARAM_INT))
            )
            ->executeStatement();

        return $affectedRows > 0;
    }

    /**
     * counter record of a file, hidden records are included to never create a second counter for the same file
     *
     * @param int $uid
     * @return ?object
     */
    public function getOneBySysFileUid(int $uid): ?object
    {
        $query = $this->createQuery();
        $query->getQuerySettings()->setIgnoreEnableFields(true);
        $query->matching(
            $query->equals('sys_file_uid', $uid)
        );
        return $query->execute()->getFirst();
    }

    /**
     * find the top ten downloads ordered by the counter
     *
     * @param array $storagePids
     * @param int $limit
     * @return object
     */
    public function findTopDownloadList(array $storagePids = [], int $limit = 10): object
    {

        $query = $this->createQuery();
        if (!empty($storagePids)) {
            $query->getQuerySettings()->setStoragePageIds($storagePids);
        }
        $query->setLimit($limit);
        $query->setOrderings(
            [
                'downloads' => QueryInterface::ORDER_DESCENDING,
            ]
        );
        return $query->execute();
    }
}
