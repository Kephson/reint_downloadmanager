<?php

/*
 * This file is part of the TYPO3 extension "reint_downloadmanager".
 *
 * (c) 2017-2026 Ephraim Härer, RENOLIT SE
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace RENOLIT\ReintDownloadmanager\Domain\Repository;

use RENOLIT\ReintDownloadmanager\Domain\Model\Download;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Extbase\Persistence\Exception\InvalidQueryException;
use TYPO3\CMS\Extbase\Persistence\QueryInterface;
use TYPO3\CMS\Extbase\Persistence\QueryResultInterface;
use TYPO3\CMS\Extbase\Persistence\Repository;

/**
 * The repository for download statistics
 *
 * @extends Repository<Download>
 */
class DownloadRepository extends Repository
{
    private const TABLE = 'tx_reintdownloadmanager_domain_model_download';

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly Context $context,
    ) {
        parent::__construct();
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
     * @param int $uid uid of the sys_file record
     */
    public function getOneBySysFileUid(int $uid): ?Download
    {
        $query = $this->createQuery();
        $query->getQuerySettings()->setIgnoreEnableFields(true);
        $query->matching(
            $query->equals('sys_file_uid', $uid)
        );
        /* always the same record if there are several ones, see DownloadCleanupService::mergeDuplicates() */
        $query->setOrderings(['uid' => QueryInterface::ORDER_ASCENDING]);
        return $query->execute()->getFirst();
    }

    /**
     * pages where the counter records are stored
     *
     * @return int[]
     */
    public function getStoragePageIds(): array
    {
        return array_map(intval(...), $this->createQuery()->getQuerySettings()->getStoragePageIds());
    }

    /**
     * find the top ten downloads ordered by the counter,
     * the records are searched in the storage pid of the plugin, where they are also created
     *
     * @param int[] $fileUids only consider these files, must not be empty
     * @return QueryResultInterface<int, Download>
     * @throws InvalidQueryException
     */
    public function findTopDownloadList(array $fileUids, int $limit = 10): QueryResultInterface
    {
        $query = $this->createQuery();
        $query->matching($query->in('sys_file_uid', $fileUids));
        $query->setLimit($limit);
        $query->setOrderings(
            [
                'downloads' => QueryInterface::ORDER_DESCENDING,
                /* defined order of files with the same number of downloads */
                'uid' => QueryInterface::ORDER_ASCENDING,
            ]
        );
        return $query->execute();
    }
}
