<?php

declare(strict_types=1);

namespace RENOLIT\ReintDownloadmanager\Command;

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
