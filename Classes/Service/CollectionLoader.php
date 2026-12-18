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
use Generator;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Resource\Collection\AbstractFileCollection;
use TYPO3\CMS\Core\Resource\Exception\ResourceDoesNotExistException;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\FileCollectionRepository;
use TYPO3\CMS\Core\Resource\FileReference;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Finds and loads the file collections which are configured in a content element.
 */
final class CollectionLoader
{
    private const TABLE = 'sys_file_collection';

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly Context $context,
        private readonly FileCollectionRepository $fileCollectionRepository,
    ) {}

    /**
     * uids of the single collections ("lbpid") followed by the collections of the pages/folders ("dfolder")
     *
     * @param array<string, mixed> $settings plugin settings
     * @return int[]
     * @throws Exception
     */
    public function getConfiguredCollectionUids(array $settings): array
    {
        $uids = [];
        foreach (GeneralUtility::intExplode(',', (string)($settings['lbpid'] ?? ''), true) as $uid) {
            $uids[$uid] = $uid;
        }

        foreach (GeneralUtility::intExplode(',', (string)($settings['dfolder'] ?? ''), true) as $pageId) {
            foreach ($this->getCollectionRowsOfPage($pageId) as $row) {
                $uid = (int)$row['uid'];
                if (isset($uids[$uid])) {
                    continue;
                }
                /* show only the translated collection and not its parent in default language, too */
                unset($uids[(int)$row['l10n_parent']]);
                $uids[$uid] = $uid;
            }
        }

        return array_values($uids);
    }

    /**
     * loads the collections including their files and the frontend description,
     * unavailable collections (deleted, hidden) are skipped
     *
     * @param int[] $uids
     * @return list<AbstractFileCollection>
     * @throws Exception
     */
    public function loadCollections(array $uids): array
    {
        /* the frontend description is not loaded by the core, fetch it for all collections at once */
        $descriptions = $this->getFrontendDescriptions($uids);
        $collections = [];
        foreach ($uids as $uid) {
            $collection = $this->loadCollection($uid);
            if ($collection === null) {
                continue;
            }
            $collection->setDescription($descriptions[(int)$collection->getIdentifier()] ?? '');
            $collections[] = $collection;
        }

        return $collections;
    }

    /**
     * checks if a file is part of one of the collections,
     * collections are loaded one by one and the check stops at the first match
     *
     * @param int[] $collectionUids
     * @param int $fileUid uid of the sys_file record
     */
    public function isFileInCollections(array $collectionUids, int $fileUid): bool
    {
        if ($fileUid <= 0) {
            return false;
        }
        foreach ($this->iterateFileUids($collectionUids) as $collectionFileUid) {
            if ($collectionFileUid === $fileUid) {
                return true;
            }
        }

        return false;
    }

    /**
     * uids of all files (sys_file) of the collections
     *
     * @param int[] $collectionUids
     * @return list<int>
     */
    public function getFileUids(array $collectionUids): array
    {
        return array_values(array_unique(iterator_to_array($this->iterateFileUids($collectionUids), false)));
    }

    /**
     * @param int[] $collectionUids
     * @return Generator<int>
     */
    private function iterateFileUids(array $collectionUids): Generator
    {
        foreach ($collectionUids as $collectionUid) {
            foreach ($this->loadCollection($collectionUid) ?? [] as $fileObject) {
                if ($fileObject instanceof FileReference) {
                    yield (int)$fileObject->getOriginalFile()->getUid();
                } elseif ($fileObject instanceof File) {
                    yield (int)$fileObject->getUid();
                }
            }
        }
    }

    /**
     * @return AbstractFileCollection|null null for deleted, hidden or otherwise unavailable collections
     */
    private function loadCollection(int $uid): ?AbstractFileCollection
    {
        if ($uid <= 0) {
            return null;
        }
        try {
            $collection = $this->fileCollectionRepository->findByUid($uid);
        } catch (ResourceDoesNotExistException) {
            return null;
        }
        if (!$collection instanceof AbstractFileCollection) {
            return null;
        }
        $collection->loadContents();

        return $collection;
    }

    /**
     * collections of a page in default language and in the current language
     *
     * @return list<array<string, mixed>>
     * @throws Exception
     */
    private function getCollectionRowsOfPage(int $pageId): array
    {
        $languageId = (int)$this->context->getPropertyFromAspect('language', 'id');
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);

        return $queryBuilder
            ->select('uid', 'l10n_parent')
            ->from(self::TABLE)
            ->where(
                $queryBuilder->expr()->eq('pid', $queryBuilder->createNamedParameter($pageId, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('hidden', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('deleted', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
                $queryBuilder->expr()->in(
                    'sys_language_uid',
                    $queryBuilder->createNamedParameter(array_unique([0, $languageId]), Connection::PARAM_INT_ARRAY)
                )
            )
            ->orderBy('sorting')
            ->executeQuery()
            ->fetchAllAssociative();
    }

    /**
     * @param int[] $uids
     * @return array<int, string> description by collection uid
     * @throws Exception
     */
    private function getFrontendDescriptions(array $uids): array
    {
        if ($uids === []) {
            return [];
        }
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $rows = $queryBuilder
            ->select('uid', 'description_frontend')
            ->from(self::TABLE)
            ->where(
                $queryBuilder->expr()->in(
                    'uid',
                    $queryBuilder->createNamedParameter($uids, Connection::PARAM_INT_ARRAY)
                )
            )
            ->executeQuery()
            ->fetchAllAssociative();

        $descriptions = [];
        foreach ($rows as $row) {
            $descriptions[(int)$row['uid']] = (string)($row['description_frontend'] ?? '');
        }

        return $descriptions;
    }
}
