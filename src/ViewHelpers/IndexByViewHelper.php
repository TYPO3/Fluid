<?php

declare(strict_types=1);

/*
 * This file belongs to the package "TYPO3 Fluid".
 * See LICENSE.txt that was shipped with this package.
 */

namespace TYPO3Fluid\Fluid\ViewHelpers;

use TYPO3Fluid\Fluid\Core\Variables\StandardVariableProvider;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;
use TYPO3Fluid\Fluid\Core\ViewHelper\InvalidArgumentValueException;

/**
 * The IndexByViewHelper returns the items of an array with the values of a
 * property as keys. The items can be arrays or objects. Properties are
 * accessed the same way as variables in templates, so getter methods and
 * nested property paths like ``author.uid`` are supported.
 *
 * If an item doesn't have the property, it is added with the next numeric
 * key. If several items have the same key, the last one wins.
 *
 * This ViewHelper mimicks PHP's :php:`array_column()` function with ``null``
 * as column key.
 *
 * Examples
 * ========
 *
 * Given ``users = [['uid' => 3, 'name' => 'Anna'], ['uid' => 7, 'name' => 'Ben']]``.
 *
 * Key the items by a property
 * ---------------------------
 *
 * ::
 *
 *    <f:indexBy value="{users}" property="uid" />
 *
 * .. code-block:: php
 *
 *    [
 *        3 => ['uid' => 3, 'name' => 'Anna'],
 *        7 => ['uid' => 7, 'name' => 'Ben'],
 *    ]
 *
 *
 * Use a property of a related object
 * ----------------------------------
 *
 * Given two news records with the titles "First" and "Second", whose
 * ``category`` objects have the uids 3 and 7:
 *
 * ::
 *
 *    <f:for each="{news -> f:indexBy(property: 'category.uid')}" as="item" key="categoryUid">
 *        {categoryUid}: {item.title}
 *    </f:for>
 *
 * .. code-block:: text
 *
 *    3: First
 *    7: Second
 *
 *
 * Access an item by its key
 * -------------------------
 *
 * ::
 *
 *    <f:variable name="usersByUid" value="{users -> f:indexBy(property: 'uid')}" />
 *    {usersByUid.7.name}
 *
 * .. code-block:: text
 *
 *    Ben
 *
 * @api
 * @see https://docs.typo3.org/permalink/fluid:typo3fluid-fluid-indexby
 */
final class IndexByViewHelper extends AbstractViewHelper
{
    public function initializeArguments(): void
    {
        $this->registerArgument('value', 'array', 'The array of arrays or objects to index');
        $this->registerArgument('property', 'string', 'Name or path of the property whose values are used as keys, e.g. "uid" or "author.uid"', true);
    }

    /**
     * @return array The items with the values of the property as keys
     */
    public function render(): array
    {
        $value = $this->arguments['value'] ?? $this->renderChildren();
        if ($value === null || !is_iterable($value)) {
            $givenType = get_debug_type($value);
            throw new InvalidArgumentValueException(
                'The argument "value" was registered with type "array", but is of type "'
                . $givenType . '" in view helper "' . static::class . '".',
                1797592240,
            );
        }
        $property = $this->arguments['property'];
        $result = [];
        foreach ($value as $item) {
            if (!is_array($item) && !is_object($item)) {
                throw new InvalidArgumentValueException(
                    'All items of the argument "value" must be arrays or objects, but one is of type "'
                    . get_debug_type($item) . '" in view helper "' . static::class . '".',
                    1797592241,
                );
            }
            $itemProvider = new StandardVariableProvider();
            $itemProvider->setSource($item);
            $key = $itemProvider->getByPath($property);
            if ($key === null) {
                $result[] = $item;
                continue;
            }
            if ($key instanceof \Stringable) {
                $key = (string)$key;
            }
            if (!is_int($key) && !is_string($key)) {
                throw new InvalidArgumentValueException(
                    'The values of the property "' . $property . '" must be integers or strings to be used as keys, but one is of type "'
                    . get_debug_type($key) . '" in view helper "' . static::class . '".',
                    1797592242,
                );
            }
            $result[$key] = $item;
        }
        return $result;
    }
}
