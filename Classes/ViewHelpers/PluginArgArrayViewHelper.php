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
 * ViewHelper to wrap an array of arguments with the given key (plugin namespace)
 * # Example: Basic example
 * <code>
 * {r:pluginArgArray(pluginParam:'tx_ext_plugin',valueArray:'{key:value}')}
 * </code>
 * <output>
 * ['tx_ext_plugin' => ['key' => 'value']]
 * </output>
 *
 * @deprecated since 6.1, will be removed in 7.0. Use the argument "arguments" of <f:link.action> or a Fluid array instead.
 */
class PluginArgArrayViewHelper extends AbstractViewHelper implements ViewHelperNodeInitializedEventInterface
{
    public function initializeArguments(): void
    {
        parent::initializeArguments();
        $this->registerArgument('pluginParam', 'string', 'Plugin param as string', true);
        $this->registerArgument('valueArray', 'array', 'Array of values', true);
    }

    /**
     * @return array<string, array<mixed>>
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
