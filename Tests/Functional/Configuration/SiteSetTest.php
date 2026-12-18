<?php

/*
 * This file is part of the TYPO3 extension "reint_downloadmanager".
 *
 * (c) 2017-2026 Ephraim Härer, RENOLIT SE
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace RENOLIT\ReintDownloadmanager\Tests\Functional\Configuration;

use PHPUnit\Framework\Attributes\Test;
use RENOLIT\ReintDownloadmanager\Tests\Functional\AbstractDownloadManagerTestCase;
use TYPO3\CMS\Core\EventDispatcher\NoopEventDispatcher;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Site\Set\SetRegistry;
use TYPO3\CMS\Core\TypoScript\AST\AstBuilder;
use TYPO3\CMS\Core\TypoScript\TypoScriptStringFactory;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;

final class SiteSetTest extends AbstractDownloadManagerTestCase
{
    private const SET = 'renolit/reint-downloadmanager';

    #[Test]
    public function setContainsAllConstantsWithTheSameDefaults(): void
    {
        $constants = $this->get(TypoScriptStringFactory::class)->parseFromString(
            (string)file_get_contents(__DIR__ . '/../../../Configuration/TypoScript/constants.typoscript'),
            new AstBuilder(new NoopEventDispatcher())
        )->flatten();
        $defaults = [];
        foreach ($this->get(SetRegistry::class)->getSet(self::SET)->settingsDefinitions ?? [] as $definition) {
            $defaults[$definition->key] = $definition->default;
        }

        self::assertNotSame([], $defaults);
        ksort($constants);
        ksort($defaults);
        self::assertSame(array_keys($constants), array_keys($defaults));
        foreach ($defaults as $key => $default) {
            /* typed values: false is 0, and the empty storage page is 0, too */
            self::assertEquals($default, is_string($default) ? $constants[$key] : ($constants[$key] ?: 0), $key);
        }
    }

    #[Test]
    public function setHasLabelsForAllSettings(): void
    {
        $set = $this->get(SetRegistry::class)->getSet(self::SET);
        self::assertNotNull($set);
        $labels = [$set->label];
        foreach ([...$set->settingsDefinitions, ...$set->categoryDefinitions] as $definition) {
            $labels[] = $definition->label;
        }
        foreach (['en', 'de'] as $language) {
            $languageService = $this->get(LanguageServiceFactory::class)->create($language);
            foreach ($labels as $label) {
                self::assertNotSame('', $languageService->sL($label), $label);
            }
        }
        self::assertSame('Zur Datei weiterleiten', $languageService->sL(
            'LLL:EXT:reint_downloadmanager/Configuration/Sets/DownloadManager/labels.xlf:settings.plugin.tx_reintdownloadmanager.settings.redirecttofile'
        ));
    }

    #[Test]
    public function contentElementsWorkWithSetOnly(): void
    {
        $this->writeSite('', []);

        $body = $this->getBody('/list');
        self::assertStringContainsString('Static EN', $body);
        self::assertStringNotContainsString('dm-file-', $body);
        self::assertStringNotContainsString('target="_blank"', $body);
        self::assertStringContainsString('dmjs.js', $this->getBody('/search'));
    }

    #[Test]
    public function siteSettingsAreUsed(): void
    {
        $this->writeSite('', [
            'plugin.tx_reintdownloadmanager.settings.fileinfo' => 'size',
            'plugin.tx_reintdownloadmanager.settings.redirecttofile' => true,
            'plugin.tx_reintdownloadmanager.settings.includedefaultjs' => false,
        ]);

        $body = $this->getBody('/list');
        self::assertStringContainsString('dm-file-size', $body);
        self::assertStringContainsString('target="_blank"', $body);
        self::assertStringNotContainsString('dmjs.js', $this->getBody('/search'));
    }

    #[Test]
    public function countersAreStoredOnConfiguredPage(): void
    {
        foreach ([0, 3] as $storagePid) {
            $this->writeSite('', ['plugin.tx_reintdownloadmanager.persistence.storagePid' => $storagePid]);
            preg_match('/href="([^"]+downloaduid%5D=' . self::FILE_ALPHA . '&amp;[^"]+)"/', $this->getBody('/list'), $matches);
            $this->executeFrontendSubRequest(
                new InternalRequest('https://website.local' . htmlspecialchars_decode($matches[1] ?? ''))
            );
            self::assertSame(1, $this->getConnectionPool()->getConnectionForTable(self::COUNTER_TABLE)
                ->count('uid', self::COUNTER_TABLE, ['pid' => $storagePid, 'sys_file_uid' => self::FILE_ALPHA]));
        }
    }

    private function getBody(string $path): string
    {
        $response = $this->executeFrontendSubRequest(new InternalRequest('https://website.local' . $path));
        self::assertSame(200, $response->getStatusCode());

        return (string)$response->getBody();
    }
}
