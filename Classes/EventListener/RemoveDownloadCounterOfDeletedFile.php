<?php

declare(strict_types=1);

namespace RENOLIT\ReintDownloadmanager\EventListener;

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
