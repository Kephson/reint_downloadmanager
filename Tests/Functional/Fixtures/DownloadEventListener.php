<?php

/*
 * This file is part of the TYPO3 extension "reint_downloadmanager".
 *
 * (c) 2017-2026 Ephraim Härer, RENOLIT SE
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace RENOLIT\ReintDownloadmanager\Tests\Functional\Fixtures;

use RENOLIT\ReintDownloadmanager\Event\AfterDownloadCountedEvent;
use RENOLIT\ReintDownloadmanager\Event\BeforeFileDownloadEvent;
use TYPO3\CMS\Core\Attribute\AsEventListener;

/**
 * Registered by the extension "test_events", controlled by the tests with static properties,
 * because each frontend request creates a new container.
 */
final class DownloadEventListener
{
    public static ?\Closure $beforeDownload = null;

    /**
     * @var int[] uids of the counted files
     */
    public static array $countedFiles = [];

    #[AsEventListener(identifier: 'test-events/before-file-download')]
    public function beforeFileDownload(BeforeFileDownloadEvent $event): void
    {
        if (self::$beforeDownload !== null) {
            (self::$beforeDownload)($event);
        }
    }

    #[AsEventListener(identifier: 'test-events/after-download-counted')]
    public function afterDownloadCounted(AfterDownloadCountedEvent $event): void
    {
        self::$countedFiles[] = $event->getFile()->getUid();
    }
}
