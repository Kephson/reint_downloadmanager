<?php

/*
 * This file is part of the TYPO3 extension "reint_downloadmanager".
 *
 * (c) 2017-2026 Ephraim Härer, RENOLIT SE
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace RENOLIT\ReintDownloadmanager\Tests\Functional\Widgets;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use RENOLIT\ReintDownloadmanager\Tests\Functional\AbstractDownloadManagerTestCase;
use TYPO3\CMS\Backend\Routing\Route;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Dashboard\Factory\WidgetSettingsFactory;
use TYPO3\CMS\Dashboard\WidgetRegistry;
use TYPO3\CMS\Dashboard\Widgets\BarChartWidget;
use TYPO3\CMS\Dashboard\Widgets\WidgetContext;
use TYPO3\CMS\Dashboard\Widgets\WidgetRendererInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetResult;

final class DashboardWidgetsTest extends AbstractDownloadManagerTestCase
{
    private const DAY_TABLE = 'tx_reintdownloadmanager_download_day';

    protected function setUp(): void
    {
        $this->coreExtensionsToLoad[] = 'dashboard';
        parent::setUp();

        $GLOBALS['BE_USER'] = $this->setUpBackendUser(1);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->create('en');
    }

    #[Test]
    public function chartShowsAllDaysOfPeriod(): void
    {
        $this->addCounters();
        $widget = $this->get(WidgetRegistry::class)
            ->getAvailableWidget($this->getBackendRequest(), 'reintdownloadmanager_downloadsperday');
        self::assertInstanceOf(BarChartWidget::class, $widget);
        self::assertStringContainsString('<canvas', $widget->renderWidgetContent());

        $graphConfig = $widget->getEventData()['graphConfig'];
        self::assertSame(0, $graphConfig['options']['scales']['y']['ticks']['precision']);
        self::assertCount(30, $graphConfig['data']['labels']);
        self::assertSame(date('Y-m-d'), $graphConfig['data']['labels'][29]);
        self::assertSame('Downloads', $graphConfig['data']['datasets'][0]['label']);
        $data = $graphConfig['data']['datasets'][0]['data'];
        /* both files are added, also from other storage pages */
        self::assertSame([29 => 7, 19 => 5], array_filter(array_reverse($data, true)));
    }

    /**
     * @return array<string, array{array<string, int>, string, list<string>}>
     */
    public static function settingsDataProvider(): array
    {
        return [
            'default' => [[], 'Top downloads (Last 30 days)', ['alpha.txt 8', 'Übersicht 2024.txt 4']],
            'one week' => [['period' => 7], 'Top downloads (Last 7 days)', ['Übersicht 2024.txt 4', 'alpha.txt 3']],
            'all downloads' => [['period' => 0], 'Top downloads (All downloads)', ['Übersicht 2024.txt 60', 'alpha.txt 50']],
            'limit' => [['period' => 0, 'limit' => 1], 'Top downloads (All downloads)', ['Übersicht 2024.txt 60']],
            'invalid values' => [['period' => 5, 'limit' => -1], 'Top downloads (Last 30 days)', ['alpha.txt 8', 'Übersicht 2024.txt 4']],
        ];
    }

    /**
     * @param array<string, int> $settings
     * @param list<string> $expectedFiles
     */
    #[DataProvider('settingsDataProvider')]
    #[Test]
    public function topDownloadsDependOnSettings(array $settings, string $expectedLabel, array $expectedFiles): void
    {
        $this->addCounters();
        $result = $this->renderTopDownloads($settings);

        self::assertSame($expectedLabel, $result->label);
        preg_match_all('#<td class="col-title">\s*(.+?)\s*<div>.*?<td class="text-end">(\d+)</td>#s', $result->content, $matches, PREG_SET_ORDER);
        self::assertSame($expectedFiles, array_map(static fn(array $match): string => $match[1] . ' ' . $match[2], $matches));
    }

    #[Test]
    public function topDownloadsWithoutDownloadsShowMessage(): void
    {
        self::assertStringContainsString('No downloads in this period.', $this->renderTopDownloads([])->content);
    }

    /**
     * the counter of the second file is hidden and on another page
     */
    private function addCounters(): void
    {
        $connection = $this->getConnectionPool()->getConnectionForTable(self::COUNTER_TABLE);
        $connection->insert(self::COUNTER_TABLE, ['uid' => 1, 'pid' => 0, 'sys_file_uid' => self::FILE_ALPHA, 'downloads' => 50]);
        $connection->insert(self::COUNTER_TABLE, ['uid' => 2, 'pid' => 3, 'hidden' => 1, 'sys_file_uid' => self::FILE_UMLAUT, 'downloads' => 60]);
        foreach ([[1, 0, 3], [1, 10, 5], [1, 30, 40], [2, 0, 4]] as [$downloadUid, $daysAgo, $downloads]) {
            $connection->insert(self::DAY_TABLE, [
                'download' => $downloadUid,
                'day' => date('Y-m-d', strtotime('-' . $daysAgo . ' days')),
                'downloads' => $downloads,
            ]);
        }
    }

    /**
     * @param array<string, int> $settings
     */
    private function renderTopDownloads(array $settings): WidgetResult
    {
        $request = $this->getBackendRequest();
        $registry = $this->get(WidgetRegistry::class);
        $widget = $registry->getAvailableWidget($request, 'reintdownloadmanager_topdownloads');
        self::assertInstanceOf(WidgetRendererInterface::class, $widget);

        return $widget->renderWidget(new WidgetContext(
            'test',
            [],
            $registry->getAvailableWidgets()['reintdownloadmanager_topdownloads'],
            $this->get(WidgetSettingsFactory::class)->createSettings('test', $settings, $widget->getSettingsDefinitions()),
            $request
        ));
    }

    private function getBackendRequest(): ServerRequest
    {
        $request = new ServerRequest('https://website.local/typo3/');

        return $request
            ->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_BE)
            ->withAttribute('normalizedParams', NormalizedParams::createFromRequest($request))
            ->withAttribute('route', new Route('/dashboard', ['packageName' => 'typo3/cms-dashboard']));
    }
}
