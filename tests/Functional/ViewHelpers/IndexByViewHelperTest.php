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
use TYPO3Fluid\Fluid\Tests\Functional\Fixtures\Various\UserWithToString;
use TYPO3Fluid\Fluid\View\TemplateView;

final class IndexByViewHelperTest extends AbstractFunctionalTestCase
{
    public static function renderValidDataProvider(): \Generator
    {
        $users = [
            ['id' => 3, 'name' => 'Anna'],
            ['id' => 7, 'name' => 'Ben'],
        ];
        $usersById = [
            3 => ['id' => 3, 'name' => 'Anna'],
            7 => ['id' => 7, 'name' => 'Ben'],
        ];
        $annaObject = new UserWithoutToString('Anna');
        $benObject = new UserWithoutToString('Ben');
        $annaStringable = new UserWithToString('Anna');
        $benStringable = new UserWithToString('Ben');
        $category = static fn(int $uid): object => new class ($uid) {
            public function __construct(private readonly int $uid) {}

            public function getUid(): int
            {
                return $this->uid;
            }
        };
        $categoryNews = $category(3);
        $categoryEvents = $category(7);
        $firstObject = (object)['category' => $categoryNews, 'title' => 'First'];
        $secondObject = (object)['category' => $categoryEvents, 'title' => 'Second'];
        yield 'empty array' => [
            'arguments' => [
                'value' => [],
            ],
            'src' => '<f:indexBy value="{value}" property="id" />',
            'expectation' => [],
        ];
        yield 'empty array inline' => [
            'arguments' => [
                'value' => [],
            ],
            'src' => '{value -> f:indexBy(property: \'id\')}',
            'expectation' => [],
        ];
        yield 'array of arrays' => [
            'arguments' => [
                'value' => $users,
            ],
            'src' => '<f:indexBy value="{value}" property="id" />',
            'expectation' => $usersById,
        ];
        yield 'array of arrays inline' => [
            'arguments' => [
                'value' => $users,
            ],
            'src' => '{value -> f:indexBy(property: \'id\')}',
            'expectation' => $usersById,
        ];
        yield 'keys of the original array are replaced' => [
            'arguments' => [
                'value' => ['first' => ['id' => 3, 'name' => 'Anna'], 'second' => ['id' => 7, 'name' => 'Ben']],
            ],
            'src' => '<f:indexBy value="{value}" property="id" />',
            'expectation' => $usersById,
        ];
        yield 'string values' => [
            'arguments' => [
                'value' => [['code' => 'de', 'label' => 'German'], ['code' => 'en', 'label' => 'English']],
            ],
            'src' => '<f:indexBy value="{value}" property="code" />',
            'expectation' => ['de' => ['code' => 'de', 'label' => 'German'], 'en' => ['code' => 'en', 'label' => 'English']],
        ];
        yield 'objects with getters' => [
            'arguments' => [
                'value' => [$annaObject, $benObject],
            ],
            'src' => '<f:indexBy value="{value}" property="name" />',
            'expectation' => ['Anna' => $annaObject, 'Ben' => $benObject],
        ];
        yield 'stringable objects as keys' => [
            'arguments' => [
                'value' => [
                    ['author' => $annaStringable, 'title' => 'First'],
                    ['author' => $benStringable, 'title' => 'Second'],
                ],
            ],
            'src' => '<f:indexBy value="{value}" property="author" />',
            'expectation' => ['Anna' => ['author' => $annaStringable, 'title' => 'First'], 'Ben' => ['author' => $benStringable, 'title' => 'Second']],
        ];
        yield 'nested property path' => [
            'arguments' => [
                'value' => [['author' => ['id' => 3], 'title' => 'First'], ['author' => ['id' => 7], 'title' => 'Second']],
            ],
            'src' => '<f:indexBy value="{value}" property="author.id" />',
            'expectation' => [3 => ['author' => ['id' => 3], 'title' => 'First'], 7 => ['author' => ['id' => 7], 'title' => 'Second']],
        ];
        yield 'nested property path through an object with getters' => [
            'arguments' => [
                'value' => [['category' => $categoryNews, 'title' => 'First'], ['category' => $categoryEvents, 'title' => 'Second']],
            ],
            'src' => '<f:indexBy value="{value}" property="category.uid" />',
            'expectation' => [3 => ['category' => $categoryNews, 'title' => 'First'], 7 => ['category' => $categoryEvents, 'title' => 'Second']],
        ];
        yield 'nested property path through objects only' => [
            'arguments' => [
                'value' => [$firstObject, $secondObject],
            ],
            'src' => '{value -> f:indexBy(property: \'category.uid\')}',
            'expectation' => [3 => $firstObject, 7 => $secondObject],
        ];
        yield 'nested property path through objects in a loop' => [
            'arguments' => [
                'value' => [$firstObject, $secondObject],
            ],
            'src' => '<f:for each="{value -> f:indexBy(property: \'category.uid\')}" as="item" key="categoryUid">[{categoryUid}: {item.title}]</f:for>',
            'expectation' => '[3: First][7: Second]',
        ];
        yield 'missing values append items' => [
            'arguments' => [
                'value' => [['id' => 3, 'name' => 'Anna'], ['name' => 'Ben']],
            ],
            'src' => '<f:indexBy value="{value}" property="id" />',
            'expectation' => [3 => ['id' => 3, 'name' => 'Anna'], 4 => ['name' => 'Ben']],
        ];
        yield 'duplicate values use last item' => [
            'arguments' => [
                'value' => [['id' => 3, 'name' => 'Anna'], ['id' => 3, 'name' => 'Ben']],
            ],
            'src' => '<f:indexBy value="{value}" property="id" />',
            'expectation' => [3 => ['id' => 3, 'name' => 'Ben']],
        ];
        yield 'array with inline array' => [
            'arguments' => [],
            'src' => '<f:indexBy value="{0: {id: 3, name: \'Anna\'}, 1: {id: 7, name: \'Ben\'}}" property="id" />',
            'expectation' => $usersById,
        ];
        yield 'value as tag content' => [
            'arguments' => [
                'value' => $users,
            ],
            'src' => '<f:indexBy property="id">{value}</f:indexBy>',
            'expectation' => $usersById,
        ];
        yield 'value inline as iterable' => [
            'arguments' => [
                'value' => new IterableExample($users),
            ],
            'src' => '{value -> f:indexBy(property: \'id\')}',
            'expectation' => $usersById,
        ];
        yield 'value inline and argument' => [
            'arguments' => [
                'valueInline' => [['id' => 1, 'name' => 'Chris']],
                'valueArgument' => $users,
            ],
            'src' => '{valueInline -> f:indexBy(value: valueArgument, property: \'id\')}',
            'expectation' => $usersById,
        ];
        yield 'access an item by its key' => [
            'arguments' => [
                'value' => $users,
            ],
            'src' => '<f:variable name="usersById" value="{value -> f:indexBy(property: \'id\')}" />{usersById.7.name}',
            'expectation' => 'Ben',
        ];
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

    #[Test]
    public function renderKeepsAllItemsOfIteratorsWithRepeatedKeys(): void
    {
        $valueFactory = static function (): \Generator {
            yield from [['id' => 3, 'name' => 'Anna'], ['id' => 7, 'name' => 'Ben']];
            yield from [['id' => 9, 'name' => 'Chris']];
        };
        $expectation = [
            3 => ['id' => 3, 'name' => 'Anna'],
            7 => ['id' => 7, 'name' => 'Ben'],
            9 => ['id' => 9, 'name' => 'Chris'],
        ];
        $src = '{repeatedKeys -> f:indexBy(property: \'id\')}';

        $view = new TemplateView();
        $view->getRenderingContext()->setCache(self::$cache);
        $view->getRenderingContext()->getTemplatePaths()->setTemplateSource($src);
        $view->assign('repeatedKeys', $valueFactory());
        self::assertSame($expectation, $view->render());

        $view = new TemplateView();
        $view->getRenderingContext()->setCache(self::$cache);
        $view->getRenderingContext()->getTemplatePaths()->setTemplateSource($src);
        $view->assign('repeatedKeys', $valueFactory());
        self::assertSame($expectation, $view->render());
    }

    public static function renderInvalidDataProvider(): \Generator
    {
        yield 'invalid string content' => [
            'arguments' => [],
            'src' => '<f:indexBy property="id">SOME TEXT</f:indexBy>',
            'exceptionCode' => 1797592240,
        ];
        yield 'invalid string attribute' => [
            'arguments' => [],
            'src' => '<f:indexBy value="string" property="id" />',
            'exceptionCode' => 1256475113,
        ];
        yield 'invalid string inline' => [
            'arguments' => [
                'value' => 'string',
            ],
            'src' => '{value -> f:indexBy(property: \'id\')}',
            'exceptionCode' => 1797592240,
        ];
        yield 'invalid integer attribute' => [
            'arguments' => [
                'value' => 123,
            ],
            'src' => '<f:indexBy value="{value}" property="id" />',
            'exceptionCode' => 1256475113,
        ];
        yield 'undefined value' => [
            'arguments' => [],
            'src' => '<f:indexBy value="{undefinedVariable}" property="id" />',
            'exceptionCode' => 1797592240,
        ];
        yield 'arrayaccess inline' => [
            'arguments' => [
                'value' => new ArrayAccessExample(['foo' => 'bar']),
            ],
            'src' => '{value -> f:indexBy(property: \'id\')}',
            'exceptionCode' => 1797592240,
        ];
        yield 'scalar items' => [
            'arguments' => [
                'value' => [['id' => 3], 'Ben'],
            ],
            'src' => '<f:indexBy value="{value}" property="id" />',
            'exceptionCode' => 1797592241,
        ];
        yield 'array values as keys' => [
            'arguments' => [
                'value' => [['id' => [3], 'name' => 'Anna']],
            ],
            'src' => '<f:indexBy value="{value}" property="id" />',
            'exceptionCode' => 1797592242,
        ];
        yield 'float values as keys' => [
            'arguments' => [
                'value' => [['id' => 3.5, 'name' => 'Anna']],
            ],
            'src' => '<f:indexBy value="{value}" property="id" />',
            'exceptionCode' => 1797592242,
        ];
        yield 'non-stringable objects as keys' => [
            'arguments' => [
                'value' => [['author' => new UserWithoutToString('Anna'), 'title' => 'First']],
            ],
            'src' => '<f:indexBy value="{value}" property="author" />',
            'exceptionCode' => 1797592242,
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
