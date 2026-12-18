<?php

/*
 * This file is part of the TYPO3 extension "reint_downloadmanager".
 *
 * (c) 2017-2026 Ephraim Härer, RENOLIT SE
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace RENOLIT\ReintDownloadmanager\Widgets;

use Doctrine\DBAL\Exception;
use RENOLIT\ReintDownloadmanager\Service\DownloadStatistics;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Dashboard\WidgetApi;
use TYPO3\CMS\Dashboard\Widgets\ChartDataProviderInterface;

/**
 * Downloads of all files for each of the last 30 days
 */
final readonly class DownloadsPerDayDataProvider implements ChartDataProviderInterface
{
    private const DAYS = 30;

    public function __construct(
        private DownloadStatistics $downloadStatistics,
    ) {}

    /**
     * @return array{labels: list<string>, datasets: list<array<string, mixed>>}
     * @throws Exception
     */
    public function getChartData(): array
    {
        $downloads = $this->downloadStatistics->getDownloadsPerDay(self::DAYS);
        $dateFormat = (string)$GLOBALS['TYPO3_CONF_VARS']['SYS']['ddmmyy'];

        return [
            'labels' => array_map(
                static fn(string $day): string => (new \DateTimeImmutable($day))->format($dateFormat),
                array_keys($downloads)
            ),
            'datasets' => [
                [
                    'label' => $this->getLanguageService()->sL('reint_downloadmanager.be:widget.downloads'),
                    /* the default color with enough contrast in the light and the dark backend */
                    'backgroundColor' => WidgetApi::getDefaultChartColors()[3],
                    'data' => array_values($downloads),
                ],
            ],
        ];
    }

    private function getLanguageService(): LanguageService
    {
        return $GLOBALS['LANG'];
    }
}
