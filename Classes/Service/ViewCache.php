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
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Cache\CacheDataCollectorInterface;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Cache\CacheTag;
use TYPO3\CMS\Core\Cache\Exception\NoSuchCacheGroupException;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\Exception\AspectNotFoundException;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Database\Query\Restriction\HiddenRestriction;

/**
 * Keeps the cached pages with the content elements up to date.
 */
final readonly class ViewCache
{
    /**
     * tag for changes of files outside of the DataHandler, see flush()
     */
    private const TAG = 'tx_reintdownloadmanager';

    /**
     * The DataHandler flushes a tag with the name of the table when a record is saved. The table is used
     * instead of single records, because new collections and new translations have to be shown, too.
     */
    private const TABLES = [
        'sys_file_collection',
        'sys_file_metadata',
        /* titles of files in static collections, images of the detail view */
        'sys_file_reference',
        'sys_category',
        'tx_reintdownloadmanager_domain_model_download',
    ];

    public function __construct(
        private CacheManager $cacheManager,
        private ConnectionPool $connectionPool,
        private Context $context,
    ) {}

    /**
     * The page also expires at the next start or end date of a file collection.
     *
     * @param int $lifetime maximum lifetime of the cached page in seconds, 0 for no limit
     * @throws Exception|AspectNotFoundException
     */
    public function tagPage(ServerRequestInterface $request, int $lifetime = 0): void
    {
        $collector = $request->getAttribute('frontend.cache.collector');
        if (!$collector instanceof CacheDataCollectorInterface) {
            return;
        }
        $collector->addCacheTags(...array_map(
            static fn(string $tag): CacheTag => new CacheTag($tag),
            [self::TAG, ...self::TABLES]
        ));
        if ($lifetime > 0) {
            $collector->restrictMaximumLifetime($lifetime);
        }
        $secondsUntilNextDate = $this->getSecondsUntilNextCollectionDate();
        if ($secondsUntilNextDate !== null) {
            $collector->restrictMaximumLifetime($secondsUntilNextDate);
        }
    }

    /**
     * @throws NoSuchCacheGroupException
     */
    public function flush(): void
    {
        $this->cacheManager->flushCachesInGroupByTags('pages', [self::TAG]);
    }

    /**
     * All collections are considered and not only the ones of the content element: a page which is
     * rendered once more does not matter, but a missed date would.
     *
     * @return int|null null if there is no start or end date in the future
     * @throws Exception|AspectNotFoundException
     */
    private function getSecondsUntilNextCollectionDate(): ?int
    {
        /* TYPO3 compares the dates with the current time, rounded down to a full minute */
        $accessTime = (int)$this->context->getPropertyFromAspect('date', 'accessTime');
        $dates = [];
        foreach (['starttime', 'endtime'] as $field) {
            $queryBuilder = $this->connectionPool->getQueryBuilderForTable('sys_file_collection');
            $queryBuilder->getRestrictions()->removeAll()->add(new DeletedRestriction())->add(new HiddenRestriction());
            $dates[] = (int)$queryBuilder
                ->selectLiteral($queryBuilder->expr()->min($field))
                ->from('sys_file_collection')
                ->where(
                    $queryBuilder->expr()->gt($field, $queryBuilder->createNamedParameter($accessTime, Connection::PARAM_INT))
                )
                ->executeQuery()
                ->fetchOne();
        }
        $dates = array_filter($dates);
        if ($dates === []) {
            return null;
        }

        /* the date is reached with the next full minute */
        return (int)ceil(min($dates) / 60) * 60 - (int)$this->context->getPropertyFromAspect('date', 'timestamp');
    }
}
