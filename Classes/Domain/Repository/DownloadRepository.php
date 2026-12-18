<?php

/*
 * This file is part of the TYPO3 extension "reint_downloadmanager".
 *
 * (c) 2017-2026 Ephraim Härer, RENOLIT SE
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace RENOLIT\ReintDownloadmanager\Domain\Repository;

use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Extbase\Persistence\Exception\InvalidQueryException;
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
     * find the top ten downloads ordered by the counter,
     * the records are searched in the storage pid of the plugin, where they are also created
     *
     * @param int[] $fileUids only consider these files, must not be empty
     * @param int $limit
     * @return object
     * @throws InvalidQueryException
     */
    public function findTopDownloadList(array $fileUids, int $limit = 10): object
    {

        $query = $this->createQuery();
        $query->matching($query->in('sys_file_uid', $fileUids));
        $query->setLimit($limit);
        $query->setOrderings(
            [
                'downloads' => QueryInterface::ORDER_DESCENDING,
            ]
        );
        return $query->execute();
    }
}
