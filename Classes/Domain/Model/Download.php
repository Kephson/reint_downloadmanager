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

    /**
     * sysFileUid
     *
     * @var int
     */
    protected int $sysFileUid = 0;

    /**
     * downloads
     *
     * @var int
     */
    protected int $downloads = 0;

    /**
     * Returns the sysFileUid
     *
     * @return int $sysFileUid
     */
    public function getSysFileUid(): int
    {
        return $this->sysFileUid;
    }

    /**
     * Sets the sysFileUid
     *
     * @param int $sysFileUid
     * @return void
     */
    public function setSysFileUid(int $sysFileUid): void
    {
        $this->sysFileUid = $sysFileUid;
    }

    /**
     * Returns the downloads
     *
     * @return int $downloads
     */
    public function getDownloads(): int
    {
        return $this->downloads;
    }

    /**
     * Sets the downloads
     *
     * @param int $downloads
     * @return void
     */
    public function setDownloads(int $downloads): void
    {
        $this->downloads = $downloads;
    }
}
