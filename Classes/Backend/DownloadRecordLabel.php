<?php

declare(strict_types=1);

namespace RENOLIT\ReintDownloadmanager\Backend;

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
 * Backend record title of a download counter: "<file name> [<sys_file uid>] (<downloads>)"
 * instead of the bare file uid.
 *
 * Configured as TCA ctrl "label_userFunc" of tx_reintdownloadmanager_domain_model_download.
 */
class DownloadRecordLabel
{
    /**
     * file names per sys_file uid, the backend list calls this for every row
     *
     * @var array<int, string>
     */
    private array $fileNames = [];

    public function __construct(
        private readonly ConnectionPool $connectionPool,
    ) {}

    /**
     * @param array{table: string, row: array<string, mixed>, title: string} $parameters
     */
    public function getTitle(array &$parameters): void
    {
        $row = $parameters['row'];
        $fileUid = (int)($row['sys_file_uid'] ?? 0);
        $downloads = (int)($row['downloads'] ?? 0);

        $fileName = $fileUid > 0 ? $this->getFileName($fileUid) : '';
        if ($fileName === '') {
            $fileName = '?';
        }

        $parameters['title'] = sprintf('%s [%d] (%d)', $fileName, $fileUid, $downloads);
    }

    /**
     * @throws Exception
     */
    private function getFileName(int $fileUid): string
    {
        if (!isset($this->fileNames[$fileUid])) {
            $queryBuilder = $this->connectionPool->getQueryBuilderForTable('sys_file');
            $queryBuilder->getRestrictions()->removeAll();
            $fileName = $queryBuilder
                ->select('name')
                ->from('sys_file')
                ->where(
                    $queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($fileUid, Connection::PARAM_INT))
                )
                ->setMaxResults(1)
                ->executeQuery()
                ->fetchOne();
            $this->fileNames[$fileUid] = is_string($fileName) ? $fileName : '';
        }

        return $this->fileNames[$fileUid];
    }
}
