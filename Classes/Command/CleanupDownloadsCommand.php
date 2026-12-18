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
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Removes download counter records of files which do not exist anymore.
 * Can be run via CLI or as scheduler task "Execute console commands".
 */
#[AsCommand(
    name: 'reintdownloadmanager:cleanup',
    description: 'Removes download counter records of files which do not exist anymore and merges duplicate ones.'
)]
final class CleanupDownloadsCommand extends Command
{
    public function __construct(
        private readonly DownloadCleanupService $downloadCleanupService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption(
            'keep-days',
            null,
            InputOption::VALUE_REQUIRED,
            'Also remove the downloads per day which are older than this number of days, the total numbers are kept'
        );
    }

    /**
     * @throws Exception
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $keepDays = $input->getOption('keep-days');
        if ($keepDays !== null && (!ctype_digit((string)$keepDays) || (int)$keepDays === 0)) {
            $io->error('The option "keep-days" has to be a number greater than 0.');
            return Command::INVALID;
        }

        $removed = $this->downloadCleanupService->removeOrphanedEntries();
        $io->success(sprintf('Removed %d download counter record(s).', $removed));
        $merged = $this->downloadCleanupService->mergeDuplicates();
        if ($merged > 0) {
            $io->success(sprintf('Merged %d duplicate download counter record(s).', $merged));
        }
        if ($keepDays !== null) {
            $removed = $this->downloadCleanupService->removeDailyDownloadsOlderThan((int)$keepDays);
            $io->success(sprintf('Removed %d old record(s) of downloads per day.', $removed));
        }

        return Command::SUCCESS;
    }
}
