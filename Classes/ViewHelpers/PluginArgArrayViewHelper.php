<?php

/*
 * This file is part of the TYPO3 extension "reint_downloadmanager".
 *
 * (c) 2020-2026 Ephraim Härer, RENOLIT SE
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace RENOLIT\ReintDownloadmanager\ViewHelpers;

use TYPO3Fluid\Fluid\Core\Parser\ParsingState;
use TYPO3Fluid\Fluid\Core\Parser\SyntaxTree\ViewHelperNode;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;
use TYPO3Fluid\Fluid\Core\ViewHelper\ViewHelperNodeInitializedEventInterface;

/**
 * ViewHelper to output an object property or and array element with key
 * Based on: http://typo3.3.n7.nabble.com/Fluid-Variable-zusammbauen-array-key-td193.html
 * # Example: Basic example
 * <code>
 * {r:pluginArgArray(pluginParam:'{pluginParam}',valueArray:'{valueArray}')}
 * </code>
 * <output>
 * [pluginParam:'[key:value]']
 * </output>
 *
 * @package TYPO3
 * @subpackage reint_downloadmanager
 *
 * @deprecated since 6.1, will be removed in 7.0. Use the argument "arguments" of <f:link.action> or a Fluid array instead.
 */
class PluginArgArrayViewHelper extends AbstractViewHelper implements ViewHelperNodeInitializedEventInterface
{

    /**
     * initialize arguments
     * https://docs.typo3.org/typo3cms/ExtbaseFluidBook/9.5/8-Fluid/8-developing-a-custom-viewhelper.html
     */
    public function initializeArguments(): void
    {
        parent::initializeArguments();
        $this->registerArgument('pluginParam', 'string', 'Plugin param as string', true);
        $this->registerArgument('valueArray', 'array', 'Array of values', true);
    }

    /**
     * Output and object element with property or
     * an array element with the given key
     *
     * @return array
     */
    public function render(): array
    {
        $pluginParam = $this->arguments['pluginParam'];
        $valueArray = $this->arguments['valueArray'];
        return [
            $pluginParam => $valueArray,
        ];
    }

    /**
     * called once when the template is parsed, not on every rendering
     */
    public static function nodeInitializedEvent(ViewHelperNode $node, array $arguments, ParsingState $parsingState): void
    {
        trigger_error(
            '<r:pluginArgArray> of EXT:reint_downloadmanager is deprecated since 6.1 and will be removed in 7.0. Use the argument "arguments" of <f:link.action> or a Fluid array instead.',
            E_USER_DEPRECATED
        );
    }
}
