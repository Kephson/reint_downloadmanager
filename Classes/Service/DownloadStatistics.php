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
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Download numbers of all files for the backend, independent of the storage page of the counters.
 * Hidden counters are included, they are only missing in the top downloads of the website.
 */
final readonly class DownloadStatistics
{
    private const COUNTER_TABLE = 'tx_reintdownloadmanager_domain_model_download';
    private const DAY_TABLE = 'tx_reintdownloadmanager_download_day';

    public function __construct(
        private ConnectionPool $connectionPool,
        private DailyDownloads $dailyDownloads,
    ) {}

    /**
     * @param int $days number of days including today
     * @return array<string, int> number of downloads by date (Y-m-d), also contains the days without downloads
     * @throws Exception
     */
    public function getDownloadsPerDay(int $days): array
    {
        $downloads = [];
        for ($day = $days; $day > 0; $day--) {
            $downloads[$this->dailyDownloads->getFirstDay($day)] = 0;
        }

        $queryBuilder = $this->getQueryBuilder();
        $result = $queryBuilder
            ->select('d.day')
            ->addSelectLiteral($queryBuilder->expr()->sum('d.downloads', 'number'))
            ->from(self::COUNTER_TABLE, 'c')
            ->join('c', self::DAY_TABLE, 'd', $queryBuilder->expr()->eq('d.download', $queryBuilder->quoteIdentifier('c.uid')))
            ->where($queryBuilder->expr()->gte('d.day', $queryBuilder->createNamedParameter($this->dailyDownloads->getFirstDay($days))))
            ->groupBy('d.day')
            ->executeQuery();
        while ($row = $result->fetchAssociative()) {
            if (isset($downloads[$row['day']])) {
                $downloads[$row['day']] = (int)$row['number'];
            }
        }

        return $downloads;
    }

    /**
     * @param int $days only count the downloads of the last days, 0 for all downloads
     * @return list<array{uid: int, name: string, identifier: string, downloads: int}>
     * @throws Exception
     */
    public function getTopFiles(int $limit, int $days = 0): array
    {
        $queryBuilder = $this->getQueryBuilder();
        $queryBuilder
            ->select('f.uid', 'f.name', 'f.identifier')
            ->addSelectLiteral($queryBuilder->expr()->sum($days > 0 ? 'd.downloads' : 'c.downloads', 'number'))
            ->from(self::COUNTER_TABLE, 'c')
            ->join('c', 'sys_file', 'f', $queryBuilder->expr()->eq('f.uid', $queryBuilder->quoteIdentifier('c.sys_file_uid')))
            ->groupBy('f.uid', 'f.name', 'f.identifier')
            ->orderBy('number', 'DESC')
            ->addOrderBy('f.uid', 'ASC')
            ->setMaxResults($limit);
        if ($days > 0) {
            $queryBuilder
                ->join('c', self::DAY_TABLE, 'd', $queryBuilder->expr()->eq('d.download', $queryBuilder->quoteIdentifier('c.uid')))
                ->where($queryBuilder->expr()->gte('d.day', $queryBuilder->createNamedParameter($this->dailyDownloads->getFirstDay($days))));
        }

        return array_map(
            static fn(array $row): array => [
                'uid' => (int)$row['uid'],
                'name' => (string)$row['name'],
                'identifier' => (string)$row['identifier'],
                'downloads' => (int)$row['number'],
            ],
            $queryBuilder->executeQuery()->fetchAllAssociative()
        );
    }

    private function getQueryBuilder(): QueryBuilder
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::COUNTER_TABLE);
        $queryBuilder->getRestrictions()->removeAll()->add(GeneralUtility::makeInstance(DeletedRestriction::class));

        return $queryBuilder;
    }
}
