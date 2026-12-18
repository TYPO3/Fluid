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
 * The ColumnOfViewHelper returns the value of a property for each item of an
 * array, with the keys of the array. The items can be arrays or objects.
 * Properties are accessed the same way as variables in templates, so getter
 * methods and nested property paths like ``author.name`` are supported. If an
 * item doesn't have the property, ``null`` is used as value.
 *
 * To use the values of another property as keys, combine it with
 * ``<f:indexBy>``.
 *
 * Iterators like generators can yield the same key more than once. Only the
 * last item per key is used, like with PHP's :php:`iterator_to_array()`
 * function.
 *
 * This ViewHelper is similar to PHP's :php:`array_column()` function, but it
 * keeps the keys of the array.
 *
 * Examples
 * ========
 *
 * Given ``users = [['uid' => 3, 'name' => 'Anna'], ['uid' => 7, 'name' => 'Ben']]``.
 *
 * Values of a property
 * --------------------
 *
 * ::
 *
 *    <f:columnOf value="{users}" property="name" />
 *
 * .. code-block:: php
 *
 *    ['Anna', 'Ben']
 *
 *
 * Use another property as keys
 * ----------------------------
 *
 * ::
 *
 *    {users -> f:indexBy(property: 'uid') -> f:columnOf(property: 'name')}
 *
 * .. code-block:: php
 *
 *    [3 => 'Anna', 7 => 'Ben']
 *
 *
 * Output the values as a list
 * ---------------------------
 *
 * ::
 *
 *    {users -> f:columnOf(property: 'name') -> f:join(separator: ', ')}
 *
 * .. code-block:: text
 *
 *    Anna, Ben
 *
 * @api
 * @see https://docs.typo3.org/permalink/fluid:typo3fluid-fluid-columnof
 */
final class ColumnOfViewHelper extends AbstractViewHelper
{
    public function initializeArguments(): void
    {
        $this->registerArgument('value', 'array', 'The array of arrays or objects to get the property values from');
        $this->registerArgument('property', 'string', 'Name or path of the property whose values are returned, e.g. "title" or "author.name"', true);
    }

    /**
     * @return array The values of the property, with the keys of the array
     */
    public function render(): array
    {
        $value = $this->arguments['value'] ?? $this->renderChildren();
        if ($value === null || !is_iterable($value)) {
            $givenType = get_debug_type($value);
            throw new InvalidArgumentValueException(
                'The argument "value" was registered with type "array", but is of type "'
                . $givenType . '" in view helper "' . static::class . '".',
                1792005200,
            );
        }
        $property = $this->arguments['property'];
        $result = [];
        foreach ($value as $key => $item) {
            if (!is_array($item) && !is_object($item)) {
                throw new InvalidArgumentValueException(
                    'All items of the argument "value" must be arrays or objects, but one is of type "'
                    . get_debug_type($item) . '" in view helper "' . static::class . '".',
                    1792005201,
                );
            }
            $itemProvider = new StandardVariableProvider();
            $itemProvider->setSource($item);
            $result[$key] = $itemProvider->getByPath($property);
        }
        return $result;
    }
}
