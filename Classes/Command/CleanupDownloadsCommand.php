<?php

/*
 * This file is part of the TYPO3 extension "reint_downloadmanager".
 *
 * (c) 2017-2026 Ephraim Härer, RENOLIT SE
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace RENOLIT\ReintDownloadmanager\Command;

use Doctrine\DBAL\Exception;
use RENOLIT\ReintDownloadmanager\Service\DownloadCleanupService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Removes download counter records of files which do not exist anymore.
 * Can be run via CLI or as scheduler task "Execute console commands".
 */
#[AsCommand(
    name: 'reintdownloadmanager:cleanup',
    description: 'Removes download counter records of files which do not exist anymore.'
)]
final class CleanupDownloadsCommand extends Command
{
    public function __construct(
        private readonly DownloadCleanupService $downloadCleanupService,
    ) {
        parent::__construct();
    }

    /**
     * @throws Exception
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $removed = $this->downloadCleanupService->removeOrphanedEntries();
        (new SymfonyStyle($input, $output))->success(sprintf('Removed %d download counter record(s).', $removed));

        return Command::SUCCESS;
    }
}
