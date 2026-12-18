<?php

/*
 * This file is part of the TYPO3 extension "reint_downloadmanager".
 *
 * (c) 2017-2026 Ephraim Härer, RENOLIT SE
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace RENOLIT\ReintDownloadmanager\ViewHelpers\Format;

use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/**
 * Formats string with all alphabetic characters converted to lowercase.
 *
 * @see http://www.php.net/manual/en/function.strtolower.php
 * = Examples =
 * <code title="Defaults">
 * <r:format.strtolower>This is an example</r:format.number>
 * </code>
 * <output>
 * this is an example
 * </output>
 * @license http://www.gnu.org/licenses/lgpl.html GNU Lesser General Public License, version 3 or later
 * @api
 */
class StrtolowerViewHelper extends AbstractViewHelper
{

    /**
     * Format the string with strtolower()
     *
     * @return string The formatted string
     * @author Ephraim Härer <ephraim.haerer@renolit.com>
     * @api
     */
    public function render(): string
    {
        return strtolower((string)$this->renderChildren());
    }
}
