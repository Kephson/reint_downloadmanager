<?php

/*
 * This file is part of the TYPO3 extension "reint_downloadmanager".
 *
 * (c) 2017-2026 Ephraim Härer, RENOLIT SE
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
 * {r:disp(obj:'{obj}',prop:'{prop}')}
 * </code>
 * <output>
 * This will include the file provided by {settings} in the header
 * </output>
 *
 * @package TYPO3
 * @subpackage reint_downloadmanager
 *
 * @deprecated since 6.1, will be removed in 7.0. Use the Fluid syntax {array.{key}} instead.
 */
class SimpleDisplayViewHelper extends AbstractViewHelper implements ViewHelperNodeInitializedEventInterface
{

    /**
     * initialize arguments
     * https://docs.typo3.org/typo3cms/ExtbaseFluidBook/9.5/8-Fluid/8-developing-a-custom-viewhelper.html
     */
    public function initializeArguments(): void
    {
        parent::initializeArguments();
        $this->registerArgument('obj', 'mixed', 'Object or array', false);
        $this->registerArgument('prop', 'string', 'Property or key', false);
    }

    /**
     * Output and object element with property or
     * an array element with the given key
     *
     * @return mixed
     */
    public function render(): mixed
    {
        $obj = $this->arguments['obj'];
        $prop = $this->arguments['prop'];
        if (is_object($obj)) {
            return $obj->$prop;
        } elseif (is_array($obj)) {
            if (array_key_exists($prop, $obj)) {
                return $obj[$prop];
            }
        }
        return null;
    }

    /**
     * called once when the template is parsed, not on every rendering
     */
    public static function nodeInitializedEvent(ViewHelperNode $node, array $arguments, ParsingState $parsingState): void
    {
        trigger_error(
            '<r:simpleDisplay> of EXT:reint_downloadmanager is deprecated since 6.1 and will be removed in 7.0. Use the Fluid syntax {array.{key}} instead.',
            E_USER_DEPRECATED
        );
    }
}
