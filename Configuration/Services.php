<?php

/*
 * This file is part of the TYPO3 extension "reint_downloadmanager".
 *
 * (c) 2017-2026 Ephraim Härer, RENOLIT SE
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace RENOLIT\ReintDownloadmanager;

use RENOLIT\ReintDownloadmanager\Widgets\DownloadsPerDayDataProvider;
use RENOLIT\ReintDownloadmanager\Widgets\DownloadsPerDayWidget;
use RENOLIT\ReintDownloadmanager\Widgets\TopDownloadsWidget;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use TYPO3\CMS\Dashboard\WidgetRegistry;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

/*
 * Dashboard widgets, only if the optional extension "dashboard" is installed.
 * It is loaded before this extension, because it is suggested in composer.json and ext_emconf.php.
 */
return static function (ContainerConfigurator $configurator, ContainerBuilder $containerBuilder): void {
    if (!$containerBuilder->hasDefinition(WidgetRegistry::class)) {
        return;
    }

    $labels = 'LLL:EXT:reint_downloadmanager/Resources/Private/Language/locallang_be.xlf:';
    $services = $configurator->services()->defaults()->autowire()->autoconfigure()->private();

    $services->set(DownloadsPerDayDataProvider::class);
    $services->set('dashboard.widget.reintdownloadmanager.downloadsPerDay', DownloadsPerDayWidget::class)
        ->arg('$dataProvider', service(DownloadsPerDayDataProvider::class))
        ->arg('$options', ['refreshAvailable' => true])
        ->tag('dashboard.widget', [
            'identifier' => 'reintdownloadmanager_downloadsperday',
            'groupNames' => 'content',
            'title' => $labels . 'widget.downloadsPerDay.title',
            'description' => $labels . 'widget.downloadsPerDay.description',
            'iconIdentifier' => 'content-widget-chart-bar',
            'height' => 'medium',
            'width' => 'medium',
        ]);

    $services->set('dashboard.widget.reintdownloadmanager.topDownloads', TopDownloadsWidget::class)
        ->tag('dashboard.widget', [
            'identifier' => 'reintdownloadmanager_topdownloads',
            'groupNames' => 'content',
            'title' => $labels . 'widget.topDownloads.title',
            'description' => $labels . 'widget.topDownloads.description',
            'iconIdentifier' => 'content-widget-list',
            'height' => 'medium',
            'width' => 'medium',
        ]);
};
