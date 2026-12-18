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
 * ViewHelper to output an object property or an array element by its key
 * # Example: Basic example
 * <code>
 * {r:simpleDisplay(obj:'{obj}',prop:'{prop}')}
 * </code>
 * <output>
 * value of $obj->prop or $obj['prop'], nothing if the array key does not exist
 * </output>
 *
 * @deprecated since 6.1, will be removed in 7.0. Use the Fluid syntax {array.{key}} instead.
 */
class SimpleDisplayViewHelper extends AbstractViewHelper implements ViewHelperNodeInitializedEventInterface
{
    public function initializeArguments(): void
    {
        parent::initializeArguments();
        $this->registerArgument('obj', 'mixed', 'Object or array', false);
        $this->registerArgument('prop', 'string', 'Property or key', false);
    }

    public function render(): mixed
    {
        $obj = $this->arguments['obj'];
        $prop = $this->arguments['prop'];
        if (is_object($obj)) {
            return $obj->$prop;
        }
        if (is_array($obj)) {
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
