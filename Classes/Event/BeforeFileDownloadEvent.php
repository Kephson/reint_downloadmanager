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

use Psr\EventDispatcher\StoppableEventInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Resource\File;

/**
 * Dispatched after all checks of the extension and before the download is counted and delivered.
 * Listeners can deny the download or prevent that it is counted.
 */
final class BeforeFileDownloadEvent implements StoppableEventInterface
{
    private bool $denied = false;
    private string $message = '';
    private bool $counted = true;

    /**
     * @param array<string, mixed> $settings settings of the content element
     */
    public function __construct(
        private readonly File $file,
        private readonly ServerRequestInterface $request,
        private readonly array $settings,
    ) {}

    public function getFile(): File
    {
        return $this->file;
    }

    public function getRequest(): ServerRequestInterface
    {
        return $this->request;
    }

    /**
     * @return array<string, mixed>
     */
    public function getSettings(): array
    {
        return $this->settings;
    }

    /**
     * The file is neither counted nor delivered, and no other listener is called.
     *
     * @param string $message translated text for the visitor, empty for the default message
     */
    public function denyDownload(string $message = ''): void
    {
        $this->denied = true;
        $this->message = $message;
    }

    public function isDenied(): bool
    {
        return $this->denied;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    /**
     * The file is delivered, but the download is not counted, e.g. for bots.
     */
    public function preventCounting(): void
    {
        $this->counted = false;
    }

    public function isCounted(): bool
    {
        return $this->counted;
    }

    public function isPropagationStopped(): bool
    {
        return $this->denied;
    }
}
