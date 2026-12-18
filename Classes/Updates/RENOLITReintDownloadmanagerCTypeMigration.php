<?php

/*
 * This file is part of the TYPO3 extension "reint_downloadmanager".
 *
 * (c) 2017-2026 Ephraim Härer, RENOLIT SE
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace RENOLIT\ReintDownloadmanager\Updates;

use TYPO3\CMS\Core\Attribute\UpgradeWizard;
use TYPO3\CMS\Core\Upgrades\AbstractListTypeToCTypeUpdate;

#[UpgradeWizard('renolitReintDownloadmanagerCTypeMigration')]
final class RENOLITReintDownloadmanagerCTypeMigration extends AbstractListTypeToCTypeUpdate
{
    public function getTitle(): string
    {
        return 'Download manager: migrate plugins to content elements';
    }

    public function getDescription(): string
    {
        return 'The plugins of the extension "reint_downloadmanager" (list, top downloads, file search) are content elements now.'
            . ' This wizard migrates existing records and the permissions of backend user groups.';
    }

    /**
     * This must return an array containing the "list_type" to "CType" mapping
     *
     *  Example:
     *
     *  [
     *      'pi_plugin1' => 'pi_plugin1',
     *      'pi_plugin2' => 'new_content_element',
     *  ]
     *
     * @return array<string, string>
     */
    protected function getListTypeToCTypeMapping(): array
    {
        return [
            'reintdownloadmanager_dmfilesearch' => 'reintdownloadmanager_dmfilesearch',
            'reintdownloadmanager_dmtopdownloads' => 'reintdownloadmanager_dmtopdownloads',
            'reintdownloadmanager_dmlist' => 'reintdownloadmanager_dmlist',
        ];
    }
}
