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
use TYPO3\CMS\Backend\View\BackendViewFactory;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Core\Settings\SettingDefinition;
use TYPO3\CMS\Dashboard\Widgets\WidgetContext;
use TYPO3\CMS\Dashboard\Widgets\WidgetRendererInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetResult;

/**
 * Files with the most downloads, period and number of files are settings of the widget
 */
final readonly class TopDownloadsWidget implements WidgetRendererInterface
{
    private const LABELS = 'LLL:EXT:reint_downloadmanager/Resources/Private/Language/locallang.xlf:';
    private const LABELS_BACKEND = 'LLL:EXT:reint_downloadmanager/Resources/Private/Language/locallang_be.xlf:';
    private const PERIODS = [0, 7, 30, 90, 365];
    private const DEFAULT_PERIOD = 30;

    public function __construct(
        private BackendViewFactory $backendViewFactory,
        private DownloadStatistics $downloadStatistics,
    ) {}

    /**
     * @return SettingDefinition[]
     */
    public function getSettingsDefinitions(): array
    {
        $periods = [];
        foreach (self::PERIODS as $days) {
            $periods[$days] = self::LABELS . 'topdperiod.' . $days;
        }

        return [
            new SettingDefinition(
                key: 'period',
                type: 'int',
                default: self::DEFAULT_PERIOD,
                label: self::LABELS . 'topdperiod',
                description: self::LABELS . 'topdperiod.hint',
                enum: $periods,
            ),
            new SettingDefinition(
                key: 'limit',
                type: 'int',
                default: 10,
                label: self::LABELS_BACKEND . 'widget.topDownloads.limit',
                options: ['min' => 1, 'max' => 100],
            ),
        ];
    }

    /**
     * @throws Exception
     */
    public function renderWidget(WidgetContext $context): WidgetResult
    {
        $period = (int)$context->settings->get('period');
        if (!in_array($period, self::PERIODS, true)) {
            $period = self::DEFAULT_PERIOD;
        }
        $limit = max(1, min(100, (int)$context->settings->get('limit')));

        /* layouts of the dashboard, template of this extension */
        $view = $this->backendViewFactory->create($context->request, ['typo3/cms-dashboard', 'renolit/reint-downloadmanager']);
        $view->assign('files', $this->downloadStatistics->getTopFiles($limit, $period));

        $languageService = $this->getLanguageService();
        return new WidgetResult(
            content: $view->render('Widget/TopDownloads'),
            label: sprintf(
                '%s (%s)',
                $languageService->sL(self::LABELS_BACKEND . 'widget.topDownloads.title'),
                $languageService->sL(self::LABELS . 'topdperiod.' . $period)
            ),
            refreshable: true,
        );
    }

    private function getLanguageService(): LanguageService
    {
        return $GLOBALS['LANG'];
    }
}
