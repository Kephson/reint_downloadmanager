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
use Psr\Log\LoggerInterface;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\Exception\AspectNotFoundException;
use TYPO3\CMS\Core\Context\LanguageAspect;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Database\Query\Restriction\FrontendRestrictionContainer;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Resource\Collection\AbstractFileCollection;
use TYPO3\CMS\Core\Resource\Exception\FileDoesNotExistException;
use TYPO3\CMS\Core\Resource\Exception\ResourceDoesNotExistException;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\FileCollectionRepository;
use TYPO3\CMS\Core\Resource\FileInterface;
use TYPO3\CMS\Core\Resource\FileReference;
use TYPO3\CMS\Core\Schema\LanguageMarker;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Finds and loads the file collections which are configured in a content element.
 */
final readonly class CollectionLoader
{
    private const TABLE = 'sys_file_collection';

    public function __construct(
        private ConnectionPool $connectionPool,
        private Context $context,
        private FileCollectionRepository $fileCollectionRepository,
        private PageRepository $pageRepository,
        private LoggerInterface $logger,
        private FileSorter $fileSorter,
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
        $selectedUids = GeneralUtility::intExplode(',', (string)($settings['lbpid'] ?? ''), true);
        $translatedUids = $this->getTranslatedUids($selectedUids);
        foreach ($selectedUids as $uid) {
            $uid = $translatedUids[$uid] ?? $uid;
            $uids[$uid] = $uid;
        }

        foreach (GeneralUtility::intExplode(',', (string)($settings['dfolder'] ?? ''), true) as $pageId) {
            foreach ($this->getCollectionRowsOfPage($pageId) as $row) {
                /* show only the translated collection and not the one in default language, too */
                $uid = (int)($row['_LOCALIZED_UID'] ?? $row['uid']);
                $uids[$uid] = $uid;
            }
        }

        return array_values($uids);
    }

    /**
     * loads the collections including their sorted files and the frontend description,
     * unavailable collections (deleted, hidden) are skipped
     *
     * @param int[] $uids
     * @param string $locale used to sort the files by title, e.g. "de-DE"
     * @return list<AbstractFileCollection>
     * @throws Exception
     */
    public function loadCollections(array $uids, string $locale = ''): array
    {
        /* these fields are not loaded by the core, fetch them for all collections at once */
        $additionalFields = $this->getAdditionalFields($uids);
        $collections = [];
        foreach ($uids as $uid) {
            $collection = $this->loadCollection($uid);
            if ($collection === null) {
                continue;
            }
            $fields = $additionalFields[(int)$collection->getIdentifier()] ?? [];
            $collection->setDescription((string)($fields['description_frontend'] ?? ''));
            $this->fileSorter->sort($collection, (string)($fields['files_sorting'] ?? ''), $locale);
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
        return $this->findFile($collectionUids, $fileUid) !== null;
    }

    /**
     * @param int[] $collectionUids
     * @param int $fileUid uid of the sys_file record
     * @return FileInterface|null the file reference of static collections, it may have its own title
     */
    public function findFile(array $collectionUids, int $fileUid): ?FileInterface
    {
        if ($fileUid <= 0) {
            return null;
        }
        foreach ($this->iterateFiles($collectionUids) as $collectionFileUid => $file) {
            if ($collectionFileUid === $fileUid) {
                return $file;
            }
        }

        return null;
    }

    /**
     * uids of all files (sys_file) of the collections
     *
     * @param int[] $collectionUids
     * @return list<int>
     */
    public function getFileUids(array $collectionUids): array
    {
        $fileUids = [];
        foreach ($this->iterateFiles($collectionUids) as $fileUid => $file) {
            $fileUids[$fileUid] = $fileUid;
        }

        return array_values($fileUids);
    }

    /**
     * @param int[] $collectionUids
     * @return \Generator<int, FileInterface> files by sys_file uid, the same file may be in several collections
     */
    private function iterateFiles(array $collectionUids): \Generator
    {
        foreach ($collectionUids as $collectionUid) {
            foreach ($this->loadCollection($collectionUid) ?? [] as $fileObject) {
                if ($fileObject instanceof FileReference) {
                    yield (int)$fileObject->getOriginalFile()->getUid() => $fileObject;
                } elseif ($fileObject instanceof File) {
                    yield (int)$fileObject->getUid() => $fileObject;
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
        try {
            $collection->loadContents();
        } catch (FileDoesNotExistException $e) {
            /* e.g. a category is still assigned to the metadata of a removed file, show the files loaded so far */
            $this->logger->warning(
                'The files of the file collection {uid} could not be loaded completely: {message}',
                ['uid' => $uid, 'message' => $e->getMessage()]
            );
        }

        return $collection;
    }

    /**
     * Translations of single collections. Collections which are selected in another language than
     * the default one are not translated.
     *
     * @param int[] $uids
     * @return array<int, int> uid of the translation by uid of the collection
     * @throws Exception|AspectNotFoundException
     */
    private function getTranslatedUids(array $uids): array
    {
        if ($uids === [] || $this->getLanguageAspect()->getId() === LanguageMarker::DEFAULT_LANGUAGE) {
            return [];
        }
        $queryBuilder = $this->createQueryBuilder();
        $queryBuilder->where(
            $queryBuilder->expr()->in('uid', $queryBuilder->createNamedParameter($uids, Connection::PARAM_INT_ARRAY))
        );

        $translatedUids = [];
        foreach ($this->fetchTranslatedRows($queryBuilder) as $row) {
            if (isset($row['_LOCALIZED_UID'])) {
                $translatedUids[(int)$row['uid']] = (int)$row['_LOCALIZED_UID'];
            }
        }

        return $translatedUids;
    }

    /**
     * collections of a page, translated to the current language
     *
     * @return list<array<string, mixed>>
     * @throws Exception|AspectNotFoundException
     */
    private function getCollectionRowsOfPage(int $pageId): array
    {
        $queryBuilder = $this->createQueryBuilder();
        $queryBuilder
            ->where(
                $queryBuilder->expr()->eq('pid', $queryBuilder->createNamedParameter($pageId, Connection::PARAM_INT)),
                /* default language, all languages and collections which only exist in the current language */
                $queryBuilder->expr()->eq('l10n_parent', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
                $queryBuilder->expr()->in(
                    'sys_language_uid',
                    $queryBuilder->createNamedParameter(
                        array_unique([
                            LanguageMarker::ALL_LANGUAGES,
                            LanguageMarker::DEFAULT_LANGUAGE,
                            $this->getLanguageAspect()->getId(),
                        ]),
                        Connection::PARAM_INT_ARRAY
                    )
                )
            )
            ->orderBy('sorting');

        return $this->fetchTranslatedRows($queryBuilder);
    }

    private function createQueryBuilder(): QueryBuilder
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $queryBuilder->setRestrictions(GeneralUtility::makeInstance(FrontendRestrictionContainer::class, $this->context));
        $queryBuilder->select('uid', 'pid', 'sys_language_uid', 'l10n_parent')->from(self::TABLE);

        return $queryBuilder;
    }

    /**
     * "_LOCALIZED_UID" is set if there is a translation (also of a fallback language). Collections without
     * translation are always kept, even if the site language is configured with "strict" fallback.
     *
     * @return list<array<string, mixed>>
     * @throws Exception|AspectNotFoundException
     */
    private function fetchTranslatedRows(QueryBuilder $queryBuilder): array
    {
        $currentLanguage = $this->getLanguageAspect();
        $languageAspect = new LanguageAspect(
            $currentLanguage->getId(),
            $currentLanguage->getId(),
            LanguageAspect::OVERLAYS_MIXED,
            $currentLanguage->getFallbackChain()
        );

        $translatedRows = [];
        foreach ($queryBuilder->executeQuery()->fetchAllAssociative() as $row) {
            $translatedRow = $this->pageRepository->getLanguageOverlay(self::TABLE, $row, $languageAspect);
            if ($translatedRow !== null) {
                $translatedRows[] = $translatedRow;
            }
        }

        return $translatedRows;
    }

    /**
     * @throws AspectNotFoundException
     */
    private function getLanguageAspect(): LanguageAspect
    {
        /** @var LanguageAspect $languageAspect */
        $languageAspect = $this->context->getAspect('language');

        return $languageAspect;
    }

    /**
     * @param int[] $uids
     * @return array<int, array<string, mixed>> fields of this extension by collection uid
     * @throws Exception
     */
    private function getAdditionalFields(array $uids): array
    {
        if ($uids === []) {
            return [];
        }
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $rows = $queryBuilder
            ->select('uid', 'description_frontend', 'files_sorting')
            ->from(self::TABLE)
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
