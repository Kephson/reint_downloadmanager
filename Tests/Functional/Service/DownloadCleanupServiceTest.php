<?php

/*
 * This file is part of the TYPO3 extension "reint_downloadmanager".
 *
 * (c) 2017-2026 Ephraim Härer, RENOLIT SE
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace RENOLIT\ReintDownloadmanager\Tests\Functional\Service;

use PHPUnit\Framework\Attributes\Test;
use RENOLIT\ReintDownloadmanager\Command\CleanupDownloadsCommand;
use RENOLIT\ReintDownloadmanager\Tests\Functional\AbstractDownloadManagerTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use TYPO3\CMS\Core\Resource\ResourceFactory;

final class DownloadCleanupServiceTest extends AbstractDownloadManagerTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $connection = $this->getConnectionPool()->getConnectionForTable(self::COUNTER_TABLE);
        foreach ([self::FILE_ALPHA, self::FILE_FOLDER_BETA, 777] as $fileUid) {
            $connection->insert(self::COUNTER_TABLE, ['pid' => 0, 'sys_file_uid' => $fileUid, 'downloads' => 1]);
        }
    }

    #[Test]
    public function commandRemovesOnlyOrphanedCounters(): void
    {
        $tester = new CommandTester($this->get(CleanupDownloadsCommand::class));

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertSame([self::FILE_ALPHA => 1, self::FILE_FOLDER_BETA => 1], $this->getCounters());
    }

    #[Test]
    public function deletingFileRemovesItsCounter(): void
    {
        $this->get(ResourceFactory::class)->getFileObject(self::FILE_ALPHA)->delete();

        self::assertSame([self::FILE_FOLDER_BETA => 1, 777 => 1], $this->getCounters());
    }
}
