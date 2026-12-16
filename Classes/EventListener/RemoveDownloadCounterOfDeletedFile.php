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

use RENOLIT\ReintDownloadmanager\Service\DownloadCleanupService;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Resource\Event\AfterFileDeletedEvent;
use TYPO3\CMS\Core\Resource\File;

/**
 * Removes the download counter of a file as soon as it is deleted via FAL.
 */
#[AsEventListener(identifier: 'reint-downloadmanager/remove-download-counter-of-deleted-file')]
final class RemoveDownloadCounterOfDeletedFile
{
    public function __construct(
        private readonly DownloadCleanupService $downloadCleanupService,
    ) {}

    public function __invoke(AfterFileDeletedEvent $event): void
    {
        $file = $event->getFile();
        if ($file instanceof File) {
            $this->downloadCleanupService->removeEntriesForFile((int)$file->getUid());
        }
    }
}
