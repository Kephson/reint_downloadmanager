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
use RENOLIT\ReintDownloadmanager\Domain\Model\Download;
use RENOLIT\ReintDownloadmanager\Domain\Repository\DownloadRepository;
use RuntimeException;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\ResourceFactory;

/**
 * Loads the files with the most downloads.
 */
final class TopDownloadsLoader
{
    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly DownloadRepository $downloadRepository,
        private readonly ResourceFactory $resourceFactory,
    ) {}

    /**
     * @param int[]|null $fileUids only consider these files, null = all files
     * @return array<int, File> files by rank, starting with 1
     * @throws Exception
     */
    public function loadFiles(?array $fileUids, int $limit): array
    {
        if ($fileUids === []) {
            return [];
        }
        $downloads = $this->downloadRepository->findTopDownloadList($fileUids, $limit)->toArray();
        /* load all sys_file records of the list with one query instead of one per file */
        $fileRows = $this->getFileRows(array_map(
            static fn(Download $download): int => $download->getSysFileUid(),
            $downloads
        ));

        $files = [];
        foreach ($downloads as $download) {
            /* skip counter records of deleted files, they are removed by the event listener
             * RemoveDownloadCounterOfDeletedFile or the command reintdownloadmanager:cleanup */
            $fileRow = $fileRows[$download->getSysFileUid()] ?? null;
            if ($fileRow === null) {
                continue;
            }
            try {
                $file = $this->resourceFactory->getFileObject($download->getSysFileUid(), $fileRow);
            } catch (RuntimeException) {
                continue;
            }
            if (!$file->isMissing()) {
                $files[count($files) + 1] = $file;
            }
        }

        return $files;
    }

    /**
     * @param int[] $uids
     * @return array<int, array<string, mixed>> sys_file rows by uid
     * @throws Exception
     */
    private function getFileRows(array $uids): array
    {
        if ($uids === []) {
            return [];
        }
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('sys_file');
        $rows = $queryBuilder
            ->select('*')
            ->from('sys_file')
            ->where(
                $queryBuilder->expr()->in(
                    'uid',
                    $queryBuilder->createNamedParameter($uids, Connection::PARAM_INT_ARRAY)
                )
            )
            ->executeQuery()
            ->fetchAllAssociative();

        return array_column($rows, null, 'uid');
    }
}
