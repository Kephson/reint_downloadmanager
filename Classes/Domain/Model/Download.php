<?php

/*
 * This file is part of the TYPO3 extension "reint_downloadmanager".
 *
 * (c) 2017-2026 Ephraim Härer, RENOLIT SE
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace RENOLIT\ReintDownloadmanager\Domain\Model;

use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

/**
 * Manages the downloads.
 */
class Download extends AbstractEntity
{
    protected int $sysFileUid = 0;

    protected int $downloads = 0;

    public function getSysFileUid(): int
    {
        return $this->sysFileUid;
    }

    public function setSysFileUid(int $sysFileUid): void
    {
        $this->sysFileUid = $sysFileUid;
    }

    public function getDownloads(): int
    {
        return $this->downloads;
    }

    public function setDownloads(int $downloads): void
    {
        $this->downloads = $downloads;
    }
}
