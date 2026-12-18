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

use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\FileInterface;
use TYPO3\CMS\Core\Resource\FileRepository;

/**
 * Image for the detail view of a file.
 */
final readonly class PreviewImageFinder
{
    private const FIELD = 'tx_reintdownloadmanager_image';

    public function __construct(
        private FileRepository $fileRepository,
    ) {}

    /**
     * Image of the file metadata, or the file itself if it is a public image. Images of other storages
     * are not shown, because they may be protected.
     */
    public function find(File $file): ?FileInterface
    {
        $metadataUid = (int)($file->getMetaData()->get()['uid'] ?? 0);
        if ($metadataUid > 0) {
            $references = $this->fileRepository->findByRelation('sys_file_metadata', self::FIELD, $metadataUid);
            foreach ($references as $reference) {
                return $reference;
            }
        }

        return $file->isImage() && $file->getStorage()->isPublic() ? $file : null;
    }
}
