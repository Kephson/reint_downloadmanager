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

/**
 * Detects bots and scripts by their user agent. Only finds the ones which identify themselves.
 */
final readonly class BotDetector
{
    /* "Cubot" is a brand of smartphones */
    private const PATTERN = '/(?<!cu)bot|crawl|spider|slurp|mediapartners|facebookexternalhit|headlesschrome|lighthouse'
        . '|^(curl|wget|python|go-http-client|java|libwww|apache-httpclient)\b/i';

    public function isBot(ServerRequestInterface $request): bool
    {
        return preg_match(self::PATTERN, $request->getHeaderLine('User-Agent')) === 1;
    }
}
