<?php

/*
 * This file is part of the TYPO3 extension "reint_downloadmanager".
 *
 * (c) 2017-2026 Ephraim Härer, RENOLIT SE
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace RENOLIT\ReintDownloadmanager\Tests\Functional\Event;

use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use RENOLIT\ReintDownloadmanager\Event\BeforeFileDownloadEvent;
use RENOLIT\ReintDownloadmanager\Tests\Functional\AbstractDownloadManagerTestCase;
use RENOLIT\ReintDownloadmanager\Tests\Functional\Fixtures\DownloadEventListener;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;

final class DownloadEventsTest extends AbstractDownloadManagerTestCase
{
    protected array $testExtensionsToLoad = [
        'renolit/reint-downloadmanager',
        __DIR__ . '/../Fixtures/Extensions/test_events',
    ];

    protected function tearDown(): void
    {
        DownloadEventListener::$beforeDownload = null;
        DownloadEventListener::$countedFiles = [];
        parent::tearDown();
    }

    #[Test]
    public function eventsContainFileAndSettings(): void
    {
        $data = [];
        DownloadEventListener::$beforeDownload = static function (BeforeFileDownloadEvent $event) use (&$data): void {
            $data = [
                $event->getFile()->getUid(),
                $event->getSettings()['dfolder'],
                $event->getRequest()->getAttribute('site')?->getIdentifier(),
            ];
        };

        self::assertTrue($this->download(self::FILE_ALPHA)->hasHeader('Content-Disposition'));
        self::assertSame([self::FILE_ALPHA, '2', 'main'], $data);
        self::assertSame([self::FILE_ALPHA], DownloadEventListener::$countedFiles);
        self::assertSame([self::FILE_ALPHA => 1], $this->getCounters());
    }

    #[Test]
    public function repeatedDownloadIsNotCounted(): void
    {
        $response = $this->download(self::FILE_ALPHA);
        self::assertSame(1, preg_match('/^fe_typo_user=([^;]+)/', $response->getHeaderLine('Set-Cookie'), $matches));
        $this->download(self::FILE_ALPHA, ['fe_typo_user' => urldecode($matches[1])]);

        self::assertSame([self::FILE_ALPHA], DownloadEventListener::$countedFiles);
    }

    #[Test]
    public function downloadCanBeDenied(): void
    {
        DownloadEventListener::$beforeDownload = static fn(BeforeFileDownloadEvent $event) => $event->denyDownload();

        $response = $this->download(self::FILE_ALPHA);
        self::assertFalse($response->hasHeader('Content-Disposition'));
        self::assertStringContainsString('You have no access to download this file.', (string)$response->getBody());
        self::assertSame([], DownloadEventListener::$countedFiles);
        self::assertSame([], $this->getCounters());
    }

    #[Test]
    public function downloadCanBeDeniedWithOwnMessage(): void
    {
        DownloadEventListener::$beforeDownload = static fn(BeforeFileDownloadEvent $event) => $event->denyDownload('Only <b>today</b>');

        $response = $this->download(self::FILE_ALPHA);
        self::assertStringContainsString('Only &lt;b&gt;today&lt;/b&gt;', (string)$response->getBody());
        self::assertStringNotContainsString('You have no access', (string)$response->getBody());
    }

    #[Test]
    public function countingCanBePrevented(): void
    {
        DownloadEventListener::$beforeDownload = static fn(BeforeFileDownloadEvent $event) => $event->preventCounting();

        self::assertTrue($this->download(self::FILE_ALPHA)->hasHeader('Content-Disposition'));
        self::assertSame([], DownloadEventListener::$countedFiles);
        self::assertSame([], $this->getCounters());
    }

    #[Test]
    public function eventsAreNotDispatchedForForbiddenFiles(): void
    {
        $called = false;
        DownloadEventListener::$beforeDownload = static function () use (&$called): void {
            $called = true;
        };

        $this->download(self::FILE_FORBIDDEN_TYPE);
        self::assertFalse($called);
        self::assertSame([], DownloadEventListener::$countedFiles);
    }

    /**
     * @param array<string, string> $cookies
     */
    private function download(int $fileUid, array $cookies = []): ResponseInterface
    {
        $body = (string)$this->executeFrontendSubRequest(new InternalRequest('https://website.local/list'))->getBody();
        self::assertSame(1, preg_match('/href="([^"]+downloaduid%5D=' . $fileUid . '&amp;[^"]+)"/', $body, $matches));

        return $this->executeFrontendSubRequest(
            (new InternalRequest('https://website.local' . htmlspecialchars_decode($matches[1])))->withCookieParams($cookies)
        );
    }
}
