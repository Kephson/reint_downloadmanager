<?php

/*
 * This file is part of the TYPO3 extension "reint_downloadmanager".
 *
 * (c) 2017-2026 Ephraim Härer, RENOLIT SE
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace RENOLIT\ReintDownloadmanager\Service;

use Psr\Http\Message\ServerRequestInterface;
use RENOLIT\ReintDownloadmanager\Domain\Model\Download;
use RENOLIT\ReintDownloadmanager\Domain\Repository\DownloadRepository;
use TYPO3\CMS\Core\Locking\Exception;
use TYPO3\CMS\Core\Locking\LockFactory;
use TYPO3\CMS\Core\Locking\LockingStrategyInterface;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Persistence\Exception\IllegalObjectTypeException;
use TYPO3\CMS\Extbase\Persistence\PersistenceManagerInterface;
use TYPO3\CMS\Frontend\Authentication\FrontendUserAuthentication;

/**
 * Counts the downloads of files, every file only once per frontend user session.
 */
final readonly class DownloadCounter
{
    /**
     * key for the downloaded files in the frontend user session
     */
    private const SESSION_KEY = 'reint_downloadmanager';

    private const LOCK_KEY = 'reint_downloadmanager_create_counter';

    public function __construct(
        private DownloadRepository $downloadRepository,
        private PersistenceManagerInterface $persistenceManager,
        private DailyDownloads $dailyDownloads,
        private LockFactory $lockFactory,
    ) {}

    /**
     * @param int $fileUid uid of the sys_file record
     * @return bool false if the file was already counted in this session
     * @throws IllegalObjectTypeException
     */
    public function count(int $fileUid, ServerRequestInterface $request): bool
    {
        /* use the session of the current frontend user (anonymous or logged in) */
        $frontendUser = $request->getAttribute('frontend.user');
        if (!$frontendUser instanceof FrontendUserAuthentication) {
            $this->increment($fileUid);
            return true;
        }

        $downloadedUids = $this->getDownloadedUids($frontendUser);
        if (in_array($fileUid, $downloadedUids, true)) {
            return false;
        }
        $this->increment($fileUid);
        $downloadedUids[] = $fileUid;
        /* stores the session (and fixates an anonymous one) in the session backend */
        $frontendUser->setAndSaveSessionData(self::SESSION_KEY, ['downloads' => $downloadedUids]);

        return true;
    }

    /**
     * @return int[]
     */
    private function getDownloadedUids(FrontendUserAuthentication $frontendUser): array
    {
        $sessionData = $frontendUser->getSessionData(self::SESSION_KEY);
        $downloads = is_array($sessionData) ? ($sessionData['downloads'] ?? []) : [];
        /* sessions of older versions contain a comma separated list */
        if (!is_array($downloads)) {
            $downloads = explode(',', (string)$downloads);
        }

        return array_map(intval(...), $downloads);
    }

    /**
     * @throws IllegalObjectTypeException
     */
    private function increment(int $fileUid): void
    {
        if ($this->incrementExisting($fileUid)) {
            return;
        }

        /* only one request may create the record, simultaneous ones wait and find it afterwards */
        $lock = $this->acquireLock();
        try {
            if (!$this->incrementExisting($fileUid)) {
                $this->create($fileUid);
            }
        } finally {
            $lock?->release();
        }
    }

    /**
     * one lock for all files: records are only created once per file, and lock files are not removed by TYPO3
     */
    private function acquireLock(): ?LockingStrategyInterface
    {
        try {
            $lock = $this->lockFactory->createLocker(self::LOCK_KEY);
            $lock->acquire();

            return $lock;
        } catch (Exception) {
            /* the download is more important, duplicates are merged by the cleanup command */
            return null;
        }
    }

    /**
     * @phpstan-impure the record may be created by another request between two calls
     */
    private function incrementExisting(int $fileUid): bool
    {
        /* find the record via Extbase (storage pid), but increment it atomically */
        $download = $this->downloadRepository->getOneBySysFileUid($fileUid);
        if ($download !== null && $this->downloadRepository->incrementDownloads((int)$download->getUid())) {
            $this->dailyDownloads->count((int)$download->getUid());
            return true;
        }

        return false;
    }

    /**
     * @throws IllegalObjectTypeException
     */
    private function create(int $fileUid): void
    {
        $download = GeneralUtility::makeInstance(Download::class);
        $download->setSysFileUid($fileUid);
        $download->setDownloads(1);
        $this->downloadRepository->add($download);
        /* persist now, because the file response is propagated directly */
        $this->persistenceManager->persistAll();
        $this->dailyDownloads->count((int)$download->getUid());
    }
}
