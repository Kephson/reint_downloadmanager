<?php

/*
 * This file is part of the TYPO3 extension "reint_downloadmanager".
 *
 * (c) 2017-2026 Ephraim Härer, RENOLIT SE
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace RENOLIT\ReintDownloadmanager\EventListener;

use RENOLIT\ReintDownloadmanager\Service\ViewCache;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Resource\Event\AfterFileAddedEvent;
use TYPO3\CMS\Core\Resource\Event\AfterFileAddedToIndexEvent;
use TYPO3\CMS\Core\Resource\Event\AfterFileContentsSetEvent;
use TYPO3\CMS\Core\Resource\Event\AfterFileCopiedEvent;
use TYPO3\CMS\Core\Resource\Event\AfterFileCreatedEvent;
use TYPO3\CMS\Core\Resource\Event\AfterFileDeletedEvent;
use TYPO3\CMS\Core\Resource\Event\AfterFileMarkedAsMissingEvent;
use TYPO3\CMS\Core\Resource\Event\AfterFileMetaDataUpdatedEvent;
use TYPO3\CMS\Core\Resource\Event\AfterFileMovedEvent;
use TYPO3\CMS\Core\Resource\Event\AfterFileRemovedFromIndexEvent;
use TYPO3\CMS\Core\Resource\Event\AfterFileRenamedEvent;
use TYPO3\CMS\Core\Resource\Event\AfterFileReplacedEvent;
use TYPO3\CMS\Core\Resource\Event\AfterFileUpdatedInIndexEvent;
use TYPO3\CMS\Core\Resource\Event\AfterFolderCopiedEvent;
use TYPO3\CMS\Core\Resource\Event\AfterFolderDeletedEvent;
use TYPO3\CMS\Core\Resource\Event\AfterFolderMovedEvent;
use TYPO3\CMS\Core\Resource\Event\AfterFolderRenamedEvent;

/**
 * Clears the cache of the pages with the content elements when files are changed via FAL or by the file indexer.
 * Records (collections, metadata, categories) are handled by the DataHandler, see ViewCache.
 */
final readonly class FlushViewCacheOnFileChange
{
    public function __construct(
        private ViewCache $viewCache,
    ) {}

    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-file-added', event: AfterFileAddedEvent::class)]
    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-file-added-to-index', event: AfterFileAddedToIndexEvent::class)]
    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-file-contents-set', event: AfterFileContentsSetEvent::class)]
    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-file-copied', event: AfterFileCopiedEvent::class)]
    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-file-created', event: AfterFileCreatedEvent::class)]
    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-file-deleted', event: AfterFileDeletedEvent::class)]
    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-file-marked-as-missing', event: AfterFileMarkedAsMissingEvent::class)]
    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-file-meta-data-updated', event: AfterFileMetaDataUpdatedEvent::class)]
    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-file-moved', event: AfterFileMovedEvent::class)]
    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-file-removed-from-index', event: AfterFileRemovedFromIndexEvent::class)]
    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-file-renamed', event: AfterFileRenamedEvent::class)]
    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-file-replaced', event: AfterFileReplacedEvent::class)]
    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-file-updated-in-index', event: AfterFileUpdatedInIndexEvent::class)]
    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-folder-copied', event: AfterFolderCopiedEvent::class)]
    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-folder-deleted', event: AfterFolderDeletedEvent::class)]
    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-folder-moved', event: AfterFolderMovedEvent::class)]
    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-folder-renamed', event: AfterFolderRenamedEvent::class)]
    public function __invoke(object $event): void
    {
        $this->viewCache->flush();
    }
}
