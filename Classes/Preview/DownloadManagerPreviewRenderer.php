<?php

declare(strict_types=1);

namespace RENOLIT\ReintDownloadmanager\Preview;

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

use TYPO3\CMS\Backend\Preview\StandardContentPreviewRenderer;
use TYPO3\CMS\Backend\View\BackendLayout\Grid\GridColumnItem;
use TYPO3\CMS\Core\Configuration\FlexForm\FlexFormTools;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\View\ViewFactoryData;
use TYPO3\CMS\Core\View\ViewFactoryInterface;

/**
 * Backend page module preview for the download manager content elements:
 * shows the selected file collections, the selected pages/folders and the
 * element specific settings.
 */
class DownloadManagerPreviewRenderer extends StandardContentPreviewRenderer
{
    private const TEMPLATE = 'EXT:reint_downloadmanager/Resources/Private/Templates/Preview/Content.html';

    /**
     * label keys (locallang.xlf) of the content elements
     */
    private const CONTENT_TYPE_LABELS = [
        'reintdownloadmanager_dmlist' => 'celem1_ce',
        'reintdownloadmanager_dmtopdownloads' => 'celem2_ce',
        'reintdownloadmanager_dmfilesearch' => 'celem3_ce',
    ];

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly FlexFormTools $flexFormTools,
        private readonly ViewFactoryInterface $viewFactory,
    ) {
        /* the parent constructor is not called on purpose, the parent initializes its dependencies lazily */
    }

    public function renderPageModulePreviewContent(GridColumnItem $item): string
    {
        $row = $item->getRow();
        $contentType = (string)($row['CType'] ?? '');
        $settings = $this->getFlexFormSettings($row['pi_flexform'] ?? '');

        $collectionUids = $this->getUidList((string)($settings['lbpid'] ?? ''));
        $pageUids = $this->getUidList((string)($settings['dfolder'] ?? ''));

        $view = $this->viewFactory->create(new ViewFactoryData(
            templatePathAndFilename: self::TEMPLATE,
            request: $item->getContext()->getCurrentRequest(),
        ));
        $view->assignMultiple([
            'contentType' => $contentType,
            'contentTypeLabel' => self::CONTENT_TYPE_LABELS[$contentType] ?? '',
            'collections' => $this->getCollections($collectionUids),
            'folders' => $this->getFolders($pageUids),
            'hasSource' => $collectionUids !== [] || $pageUids !== [],
            'settings' => $settings,
        ]);

        return $this->linkEditContent($view->render(), $item->getRecord());
    }

    /**
     * @return array<string, mixed>
     */
    private function getFlexFormSettings(mixed $flexForm): array
    {
        if (is_array($flexForm)) {
            /* already resolved by the record API */
            $data = $flexForm;
        } elseif (is_string($flexForm) && $flexForm !== '') {
            $data = $this->flexFormTools->convertFlexFormContentToArray($flexForm);
        } else {
            return [];
        }

        return is_array($data['settings'] ?? null) ? $data['settings'] : [];
    }

    /**
     * @return int[]
     */
    private function getUidList(string $list): array
    {
        $uids = [];
        foreach (explode(',', $list) as $value) {
            /* group fields may also be stored as "table_uid" */
            $uid = (int)preg_replace('/^[a-z_]+_(?=\d+$)/', '', trim($value));
            if ($uid > 0) {
                $uids[$uid] = $uid;
            }
        }

        return array_values($uids);
    }

    /**
     * selected collections in the configured order, including hidden and missing ones
     *
     * @param int[] $uids
     * @return array<int, array<string, mixed>>
     */
    private function getCollections(array $uids): array
    {
        if ($uids === []) {
            return [];
        }
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('sys_file_collection');
        $queryBuilder->getRestrictions()->removeAll()->add(new DeletedRestriction());
        $rows = $queryBuilder
            ->select('uid', 'title', 'type', 'hidden')
            ->from('sys_file_collection')
            ->where($queryBuilder->expr()->in(
                'uid',
                $queryBuilder->createNamedParameter($uids, Connection::PARAM_INT_ARRAY)
            ))
            ->executeQuery()
            ->fetchAllAssociative();

        $rowsByUid = [];
        foreach ($rows as $row) {
            $rowsByUid[(int)$row['uid']] = $row;
        }

        $collections = [];
        foreach ($uids as $uid) {
            $row = $rowsByUid[$uid] ?? null;
            $collections[] = [
                'uid' => $uid,
                'title' => (string)($row['title'] ?? ''),
                'type' => (string)($row['type'] ?? ''),
                'hidden' => (bool)($row['hidden'] ?? false),
                'missing' => $row === null,
            ];
        }

        return $collections;
    }

    /**
     * selected pages/folders in the configured order with the number of visible collections on them
     *
     * @param int[] $uids
     * @return array<int, array<string, mixed>>
     */
    private function getFolders(array $uids): array
    {
        if ($uids === []) {
            return [];
        }

        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('pages');
        $queryBuilder->getRestrictions()->removeAll()->add(new DeletedRestriction());
        $pageRows = $queryBuilder
            ->select('uid', 'title', 'hidden')
            ->from('pages')
            ->where($queryBuilder->expr()->in(
                'uid',
                $queryBuilder->createNamedParameter($uids, Connection::PARAM_INT_ARRAY)
            ))
            ->executeQuery()
            ->fetchAllAssociative();
        $pagesByUid = [];
        foreach ($pageRows as $pageRow) {
            $pagesByUid[(int)$pageRow['uid']] = $pageRow;
        }

        /* count the visible collections in default language per page */
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('sys_file_collection');
        $queryBuilder->getRestrictions()->removeAll()->add(new DeletedRestriction());
        $countRows = $queryBuilder
            ->select('pid')
            ->addSelectLiteral($queryBuilder->expr()->count('uid', 'collections'))
            ->from('sys_file_collection')
            ->where(
                $queryBuilder->expr()->in(
                    'pid',
                    $queryBuilder->createNamedParameter($uids, Connection::PARAM_INT_ARRAY)
                ),
                $queryBuilder->expr()->eq('hidden', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
                $queryBuilder->expr()->in(
                    'sys_language_uid',
                    $queryBuilder->createNamedParameter([-1, 0], Connection::PARAM_INT_ARRAY)
                )
            )
            ->groupBy('pid')
            ->executeQuery()
            ->fetchAllAssociative();
        $collectionCounts = [];
        foreach ($countRows as $countRow) {
            $collectionCounts[(int)$countRow['pid']] = (int)$countRow['collections'];
        }

        $folders = [];
        foreach ($uids as $uid) {
            $page = $pagesByUid[$uid] ?? null;
            $folders[] = [
                'uid' => $uid,
                'title' => (string)($page['title'] ?? ''),
                'hidden' => (bool)($page['hidden'] ?? false),
                'missing' => $page === null,
                'collectionCount' => $collectionCounts[$uid] ?? 0,
            ];
        }

        return $folders;
    }
}
