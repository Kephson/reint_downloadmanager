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

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use RENOLIT\ReintDownloadmanager\Service\CollectionLoader;
use RENOLIT\ReintDownloadmanager\Tests\Functional\AbstractDownloadManagerTestCase;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\LanguageAspect;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Http\ServerRequest;

final class CollectionLoaderTest extends AbstractDownloadManagerTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        /* hidden collections are only skipped in the frontend */
        $GLOBALS['TYPO3_REQUEST'] = (new ServerRequest('https://website.local/'))
            ->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_FE);
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['TYPO3_REQUEST']);
        parent::tearDown();
    }

    /**
     * @return array<string, array{array<string, string>, int, string, int[], int[]}>
     */
    public static function configuredCollectionsDataProvider(): array
    {
        $fallback = LanguageAspect::OVERLAYS_MIXED;
        $strict = LanguageAspect::OVERLAYS_ON_WITH_FLOATING;
        return [
            'nothing' => [[], 0, $fallback, [], []],
            'single collections keep their order' => [['lbpid' => '5,1'], 0, $fallback, [], [5, 1]],
            'folder in default language' => [['dfolder' => '2'], 0, $fallback, [], [2, 1, 6]],
            'collection before folder, no duplicates' => [['lbpid' => '1', 'dfolder' => '2,3'], 0, $fallback, [], [1, 2, 6, 5]],
            'translation replaces default language' => [['dfolder' => '2'], 1, $fallback, [0], [2, 4, 6, 7]],
            'untranslated collections are kept with strict fallback' => [['dfolder' => '2'], 1, $strict, [], [2, 4, 6, 7]],
            'single collections are translated' => [['lbpid' => '5,1'], 1, $fallback, [0], [5, 4]],
            'single collection of the fallback language' => [['lbpid' => '1'], 2, $fallback, [1, 0], [4]],
            'single translated collection is kept' => [['lbpid' => '4'], 0, $fallback, [], [4]],
            'single collection and its translation' => [['lbpid' => '1,4', 'dfolder' => '2'], 1, $fallback, [0], [4, 2, 6, 7]],
            'translation of the fallback language' => [['dfolder' => '2'], 2, $fallback, [1, 0], [2, 4, 6]],
        ];
    }

    /**
     * @param array<string, string> $settings
     * @param int[] $fallbackChain
     * @param int[] $expected
     */
    #[DataProvider('configuredCollectionsDataProvider')]
    #[Test]
    public function configuredCollectionsDependOnLanguage(
        array $settings,
        int $languageId,
        string $overlayType,
        array $fallbackChain,
        array $expected,
    ): void {
        $this->get(Context::class)->setAspect(
            'language',
            new LanguageAspect($languageId, $languageId, $overlayType, $fallbackChain)
        );

        self::assertSame($expected, $this->get(CollectionLoader::class)->getConfiguredCollectionUids($settings));
    }

    #[Test]
    public function unavailableCollectionsAreSkipped(): void
    {
        $collections = $this->get(CollectionLoader::class)->loadCollections([3, 99, 0, 1]);

        self::assertCount(1, $collections);
        self::assertSame('Static EN', $collections[0]->getTitle());
        self::assertSame('<p>Frontend description</p>', $collections[0]->getDescription());
    }

    #[Test]
    public function fileUidsAreUnique(): void
    {
        self::assertEqualsCanonicalizing(
            [self::FILE_FOLDER_BETA, self::FILE_FOLDER_GAMMA, self::FILE_PRIVATE],
            $this->get(CollectionLoader::class)->getFileUids([2, 6, 5])
        );
    }

    #[Test]
    public function fileIsOnlyFoundInGivenCollections(): void
    {
        $subject = $this->get(CollectionLoader::class);

        self::assertTrue($subject->isFileInCollections([1, 5], self::FILE_PRIVATE));
        self::assertTrue($subject->isFileInCollections([2], self::FILE_FOLDER_BETA));
        self::assertFalse($subject->isFileInCollections([1], self::FILE_PRIVATE));
        self::assertFalse($subject->isFileInCollections([3], self::FILE_IN_HIDDEN_COLLECTION));
        self::assertFalse($subject->isFileInCollections([1], 0));
    }
}
