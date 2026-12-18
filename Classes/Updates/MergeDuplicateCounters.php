<?php

/*
 * This file is part of the TYPO3 extension "reint_downloadmanager".
 *
 * (c) 2017-2026 Ephraim Härer, RENOLIT SE
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace RENOLIT\ReintDownloadmanager\Updates;

use Doctrine\DBAL\Exception;
use RENOLIT\ReintDownloadmanager\Service\DownloadCleanupService;
use TYPO3\CMS\Core\Attribute\UpgradeWizard;
use TYPO3\CMS\Core\Upgrades\DatabaseUpdatedPrerequisite;
use TYPO3\CMS\Core\Upgrades\UpgradeWizardInterface;

/**
 * Only offered if there are duplicates, the same is done by the command reintdownloadmanager:cleanup.
 */
#[UpgradeWizard('renolitReintDownloadmanagerMergeDuplicateCounters')]
final readonly class MergeDuplicateCounters implements UpgradeWizardInterface
{
    public function __construct(
        private DownloadCleanupService $downloadCleanupService,
    ) {}

    public function getTitle(): string
    {
        return 'Download manager: merge duplicate download counters';
    }

    public function getDescription(): string
    {
        return 'Simultaneous first downloads of a file could create several counters, so the file was shown several times'
            . ' in the top downloads. This wizard adds their numbers and keeps one counter per file.';
    }

    /**
     * @throws Exception
     */
    public function executeUpdate(): bool
    {
        $this->downloadCleanupService->mergeDuplicates();

        return true;
    }

    /**
     */
    public function updateNecessary(): bool
    {
        return $this->downloadCleanupService->hasDuplicates();
    }

    /**
     * @return string[]
     */
    public function getPrerequisites(): array
    {
        return [DatabaseUpdatedPrerequisite::class];
    }
}
