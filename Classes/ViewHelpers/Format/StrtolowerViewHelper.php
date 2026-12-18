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

use TYPO3Fluid\Fluid\Core\Parser\ParsingState;
use TYPO3Fluid\Fluid\Core\Parser\SyntaxTree\ViewHelperNode;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;
use TYPO3Fluid\Fluid\Core\ViewHelper\ViewHelperNodeInitializedEventInterface;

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
 *
 * @deprecated since 6.1, will be removed in 7.0. Use <f:format.case mode="lower"> instead.
 */
class StrtolowerViewHelper extends AbstractViewHelper implements ViewHelperNodeInitializedEventInterface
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

    /**
     * called once when the template is parsed, not on every rendering
     */
    public static function nodeInitializedEvent(ViewHelperNode $node, array $arguments, ParsingState $parsingState): void
    {
        trigger_error(
            '<r:format.strtolower> of EXT:reint_downloadmanager is deprecated since 6.1 and will be removed in 7.0. Use <f:format.case mode="lower"> instead.',
            E_USER_DEPRECATED
        );
    }
}
