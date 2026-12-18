<?php

declare(strict_types=1);

/*
 * This file belongs to the package "TYPO3 Fluid".
 * See LICENSE.txt that was shipped with this package.
 */

namespace TYPO3Fluid\Fluid\Tests\Functional\ViewHelpers;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3Fluid\Fluid\Core\ViewHelper\InvalidArgumentValueException;
use TYPO3Fluid\Fluid\Tests\Functional\AbstractFunctionalTestCase;
use TYPO3Fluid\Fluid\Tests\Functional\Fixtures\Various\ArrayAccessExample;
use TYPO3Fluid\Fluid\Tests\Functional\Fixtures\Various\IterableExample;
use TYPO3Fluid\Fluid\Tests\Functional\Fixtures\Various\UserWithoutToString;
use TYPO3Fluid\Fluid\View\TemplateView;

final class ColumnOfViewHelperTest extends AbstractFunctionalTestCase
{
    public static function renderValidDataProvider(): \Generator
    {
        $users = [
            ['id' => 3, 'name' => 'Anna'],
            ['id' => 7, 'name' => 'Ben'],
        ];
        yield 'empty array' => [
            'arguments' => [
                'value' => [],
            ],
            'src' => '<f:columnOf value="{value}" property="name" />',
            'expectation' => [],
        ];
        yield 'empty array inline' => [
            'arguments' => [
                'value' => [],
            ],
            'src' => '{value -> f:columnOf(property: \'name\')}',
            'expectation' => [],
        ];
        yield 'array of arrays' => [
            'arguments' => [
                'value' => $users,
            ],
            'src' => '<f:columnOf value="{value}" property="name" />',
            'expectation' => ['Anna', 'Ben'],
        ];
        yield 'array of arrays inline' => [
            'arguments' => [
                'value' => $users,
            ],
            'src' => '{value -> f:columnOf(property: \'name\')}',
            'expectation' => ['Anna', 'Ben'],
        ];
        yield 'keys of the original array are preserved' => [
            'arguments' => [
                'value' => ['first' => ['name' => 'Anna'], 'second' => ['name' => 'Ben']],
            ],
            'src' => '<f:columnOf value="{value}" property="name" />',
            'expectation' => ['first' => 'Anna', 'second' => 'Ben'],
        ];
        yield 'combined with indexBy' => [
            'arguments' => [
                'value' => $users,
            ],
            'src' => '{value -> f:indexBy(property: \'id\') -> f:columnOf(property: \'name\')}',
            'expectation' => [3 => 'Anna', 7 => 'Ben'],
        ];
        yield 'combined with indexBy with string keys' => [
            'arguments' => [
                'value' => [['code' => 'de', 'label' => 'German'], ['code' => 'en', 'label' => 'English']],
            ],
            'src' => '<f:columnOf value="{value -> f:indexBy(property: \'code\')}" property="label" />',
            'expectation' => ['de' => 'German', 'en' => 'English'],
        ];
        yield 'combined with indexBy in a loop' => [
            'arguments' => [
                'value' => $users,
            ],
            'src' => '<f:for each="{value -> f:indexBy(property: \'id\') -> f:columnOf(property: \'name\')}" as="name" key="id">[{id}={name}]</f:for>',
            'expectation' => '[3=Anna][7=Ben]',
        ];
        yield 'objects with getters' => [
            'arguments' => [
                'value' => [new UserWithoutToString('Anna'), new UserWithoutToString('Ben')],
            ],
            'src' => '<f:columnOf value="{value}" property="name" />',
            'expectation' => ['Anna', 'Ben'],
        ];
        yield 'objects with is methods' => [
            'arguments' => [
                'value' => [new UserWithoutToString('Anna'), new UserWithoutToString('')],
            ],
            'src' => '<f:columnOf value="{value}" property="named" />',
            'expectation' => [true, false],
        ];
        yield 'objects with public properties' => [
            'arguments' => [
                'value' => [(object)['name' => 'Anna'], (object)['name' => 'Ben']],
            ],
            'src' => '<f:columnOf value="{value}" property="name" />',
            'expectation' => ['Anna', 'Ben'],
        ];
        yield 'nested property path' => [
            'arguments' => [
                'value' => [
                    ['author' => new UserWithoutToString('Anna')],
                    ['author' => ['name' => 'Ben']],
                ],
            ],
            'src' => '<f:columnOf value="{value}" property="author.name" />',
            'expectation' => ['Anna', 'Ben'],
        ];
        yield 'missing property results in null' => [
            'arguments' => [
                'value' => [['name' => 'Anna'], ['id' => 7]],
            ],
            'src' => '<f:columnOf value="{value}" property="name" />',
            'expectation' => ['Anna', null],
        ];
        yield 'property values are not modified' => [
            'arguments' => [
                'value' => [['data' => [1, 2]], ['data' => 3.5], ['data' => false]],
            ],
            'src' => '<f:columnOf value="{value}" property="data" />',
            'expectation' => [[1, 2], 3.5, false],
        ];
        yield 'array with inline array' => [
            'arguments' => [],
            'src' => '<f:columnOf value="{0: {name: \'Anna\'}, 1: {name: \'Ben\'}}" property="name" />',
            'expectation' => ['Anna', 'Ben'],
        ];
        yield 'value as tag content' => [
            'arguments' => [
                'value' => $users,
            ],
            'src' => '<f:columnOf property="name">{value}</f:columnOf>',
            'expectation' => ['Anna', 'Ben'],
        ];
        yield 'value inline as iterable' => [
            'arguments' => [
                'value' => new IterableExample($users),
            ],
            'src' => '{value -> f:columnOf(property: \'name\')}',
            'expectation' => ['Anna', 'Ben'],
        ];
        yield 'value inline and argument' => [
            'arguments' => [
                'valueInline' => [['name' => 'Anna']],
                'valueArgument' => [['name' => 'Ben']],
            ],
            'src' => '{valueInline -> f:columnOf(value: valueArgument, property: \'name\')}',
            'expectation' => ['Ben'],
        ];
        yield 'values joined' => [
            'arguments' => [
                'value' => $users,
            ],
            'src' => '{value -> f:columnOf(property: \'name\') -> f:join(separator: \', \')}',
            'expectation' => 'Anna, Ben',
        ];
    }

    #[Test]
    public function renderUsesLastItemPerRepeatedKeyOfIterators(): void
    {
        $valueFactory = static function (): \Generator {
            yield from [['name' => 'Anna'], ['name' => 'Ben']];
            yield from [['name' => 'Chris']];
        };
        $src = '{repeatedKeysWithProperty -> f:columnOf(property: \'name\')}';

        $view = new TemplateView();
        $view->getRenderingContext()->setCache(self::$cache);
        $view->getRenderingContext()->getTemplatePaths()->setTemplateSource($src);
        $view->assign('repeatedKeysWithProperty', $valueFactory());
        self::assertSame([0 => 'Chris', 1 => 'Ben'], $view->render());

        $view = new TemplateView();
        $view->getRenderingContext()->setCache(self::$cache);
        $view->getRenderingContext()->getTemplatePaths()->setTemplateSource($src);
        $view->assign('repeatedKeysWithProperty', $valueFactory());
        self::assertSame([0 => 'Chris', 1 => 'Ben'], $view->render());
    }

    #[DataProvider('renderValidDataProvider')]
    #[Test]
    public function renderValid(array $arguments, string $src, array|string $expectation): void
    {
        $view = new TemplateView();
        $view->getRenderingContext()->setCache(self::$cache);
        $view->getRenderingContext()->getTemplatePaths()->setTemplateSource($src);
        $view->assignMultiple($arguments);
        self::assertSame($expectation, $view->render());

        $view = new TemplateView();
        $view->getRenderingContext()->setCache(self::$cache);
        $view->getRenderingContext()->getTemplatePaths()->setTemplateSource($src);
        $view->assignMultiple($arguments);
        self::assertSame($expectation, $view->render());
    }

    public static function renderInvalidDataProvider(): \Generator
    {
        yield 'invalid string content' => [
            'arguments' => [],
            'src' => '<f:columnOf property="name">SOME TEXT</f:columnOf>',
            'exceptionCode' => 1792005200,
        ];
        yield 'invalid string attribute' => [
            'arguments' => [],
            'src' => '<f:columnOf value="string" property="name" />',
            'exceptionCode' => 1256475113,
        ];
        yield 'invalid string inline' => [
            'arguments' => [
                'value' => 'string',
            ],
            'src' => '{value -> f:columnOf(property: \'name\')}',
            'exceptionCode' => 1792005200,
        ];
        yield 'invalid integer attribute' => [
            'arguments' => [
                'value' => 123,
            ],
            'src' => '<f:columnOf value="{value}" property="name" />',
            'exceptionCode' => 1256475113,
        ];
        yield 'undefined value' => [
            'arguments' => [],
            'src' => '<f:columnOf value="{undefinedVariable}" property="name" />',
            'exceptionCode' => 1792005200,
        ];
        yield 'arrayaccess inline' => [
            'arguments' => [
                'value' => new ArrayAccessExample(['foo' => 'bar']),
            ],
            'src' => '{value -> f:columnOf(property: \'name\')}',
            'exceptionCode' => 1792005200,
        ];
        yield 'scalar items' => [
            'arguments' => [
                'value' => [['name' => 'Anna'], 'Ben'],
            ],
            'src' => '<f:columnOf value="{value}" property="name" />',
            'exceptionCode' => 1792005201,
        ];
    }

    #[DataProvider('renderInvalidDataProvider')]
    #[Test]
    public function renderInvalid(array $arguments, string $src, int $exceptionCode): void
    {
        $this->expectException(InvalidArgumentValueException::class);
        $this->expectExceptionCode($exceptionCode);

        $view = new TemplateView();
        $view->getRenderingContext()->setCache(self::$cache);
        $view->getRenderingContext()->getTemplatePaths()->setTemplateSource($src);
        $view->assignMultiple($arguments);
        $view->render();

        $view = new TemplateView();
        $view->getRenderingContext()->setCache(self::$cache);
        $view->getRenderingContext()->getTemplatePaths()->setTemplateSource($src);
        $view->assignMultiple($arguments);
        $view->render();
    }
}
