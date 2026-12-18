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

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Cache\CacheDataCollectorInterface;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Cache\CacheTag;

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
        'sys_category',
        'tx_reintdownloadmanager_domain_model_download',
    ];

    public function __construct(
        private CacheManager $cacheManager,
    ) {}

    /**
     * @param int $lifetime maximum lifetime of the cached page in seconds, 0 for no limit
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
    }

    public function flush(): void
    {
        $this->cacheManager->flushCachesInGroupByTags('pages', [self::TAG]);
    }
}
