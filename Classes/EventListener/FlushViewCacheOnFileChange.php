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

    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-file-\1dded', event: AfterFileAddedEvent::class)]
    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-file-\1dded-\1o-\1ndex', event: AfterFileAddedToIndexEvent::class)]
    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-file-\1ontents-\1et', event: AfterFileContentsSetEvent::class)]
    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-file-\1opied', event: AfterFileCopiedEvent::class)]
    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-file-\1reated', event: AfterFileCreatedEvent::class)]
    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-file-\1eleted', event: AfterFileDeletedEvent::class)]
    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-file-\1arked-\1s-\1issing', event: AfterFileMarkedAsMissingEvent::class)]
    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-file-\1eta-\1ata-\1pdated', event: AfterFileMetaDataUpdatedEvent::class)]
    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-file-\1oved', event: AfterFileMovedEvent::class)]
    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-file-\1emoved-\1rom-\1ndex', event: AfterFileRemovedFromIndexEvent::class)]
    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-file-\1enamed', event: AfterFileRenamedEvent::class)]
    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-file-\1eplaced', event: AfterFileReplacedEvent::class)]
    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-file-\1pdated-\1n-\1ndex', event: AfterFileUpdatedInIndexEvent::class)]
    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-folder-\1opied', event: AfterFolderCopiedEvent::class)]
    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-folder-\1eleted', event: AfterFolderDeletedEvent::class)]
    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-folder-\1oved', event: AfterFolderMovedEvent::class)]
    #[AsEventListener(identifier: 'reint-downloadmanager/flush-view-cache-folder-\1enamed', event: AfterFolderRenamedEvent::class)]
    public function __invoke(object $event): void
    {
        $this->viewCache->flush();
    }
}
