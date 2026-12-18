<?php

/*
 * This file is part of the TYPO3 extension "reint_downloadmanager".
 *
 * (c) 2017-2026 Ephraim Härer, RENOLIT SE
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace RENOLIT\ReintDownloadmanager\Event;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Resource\File;

/**
 * Dispatched after the counter of a file was increased and before the file is delivered.
 * Not dispatched if the visitor already downloaded the file in the same session.
 */
final readonly class AfterDownloadCountedEvent
{
    public function __construct(
        private File $file,
        private ServerRequestInterface $request,
    ) {}

    public function getFile(): File
    {
        return $this->file;
    }

    public function getRequest(): ServerRequestInterface
    {
        return $this->request;
    }
}
