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

use TYPO3\CMS\Dashboard\Widgets\BarChartWidget;

/**
 * Bar chart with an axis of whole numbers, there are no half downloads
 */
final class DownloadsPerDayWidget extends BarChartWidget
{
    /**
     * @return array<string, mixed>
     */
    public function getEventData(): array
    {
        return array_replace_recursive(parent::getEventData(), [
            'graphConfig' => ['options' => ['scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]]]],
        ]);
    }
}
