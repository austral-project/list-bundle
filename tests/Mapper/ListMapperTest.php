<?php

/*
 * This file is part of the Austral List Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Austral\ListBundle\Tests\Column;

namespace Austral\ListBundle\Tests\Mapper;

use Austral\ListBundle\Action\Action;
use Austral\ListBundle\Column\ValueColumn;
use Austral\ListBundle\Mapper\ListMapper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Exception\UndefinedOptionsException;

final class ListMapperTest extends TestCase
{
  public function testTheDefaults(): void
  {
    $mapper = new ListMapper('articles');

    self::assertSame('articles', $mapper->getName());
    self::assertSame(ListMapper::LAYOUT_TABLE, $mapper->getLayout());
    self::assertSame('list.empty', $mapper->getOption('empty_message'));
    self::assertSame(10, $mapper->getOption('max_depth'));
    self::assertSame([], $mapper->getOption('body_attr'));
    self::assertNull($mapper->getOption('children'));
    self::assertSame([], $mapper->getColumns());
    self::assertSame([], $mapper->getActions());
    self::assertSame([], $mapper->getRowActions());
  }

  /**
   * @return iterable<string, array{string}>
   */
  public static function invalidNames(): iterable
  {
    yield 'empty' => [''];
    yield 'digit first' => ['1list'];
    yield 'space' => ['my list'];
    yield 'dot' => ['list.page'];
  }

  #[DataProvider('invalidNames')]
  public function testTheNameIsADomIdPrefix(string $name): void
  {
    $this->expectException(\InvalidArgumentException::class);
    new ListMapper($name);
  }

  public function testTheColumns(): void
  {
    $title = new ValueColumn('title');
    $hidden = new ValueColumn('secret', ['visible' => false]);
    $mapper = new ListMapper('articles')->add($title)->add($hidden)->add(new ValueColumn('author'));

    self::assertTrue($mapper->has('title'));
    self::assertSame($title, $mapper->get('title'));
    self::assertSame(['title', 'secret', 'author'], array_keys($mapper->getColumns()));
    self::assertSame(['title', 'author'], array_keys($mapper->getVisibleColumns()));
    $mapper->remove('title');
    self::assertFalse($mapper->has('title'));
    self::assertSame(['secret', 'author'], array_keys($mapper->getColumns()));
  }

  public function testAColumnIsAddedOnce(): void
  {
    $this->expectException(\LogicException::class);
    $this->expectExceptionMessage('The list "articles" already has a column "title".');
    new ListMapper('articles')->add(new ValueColumn('title'))->add(new ValueColumn('title'));
  }

  public function testGetAnUnknownColumn(): void
  {
    $this->expectException(\InvalidArgumentException::class);
    new ListMapper('articles')->get('title');
  }

  public function testTheActionsAreSortedByPosition(): void
  {
    $mapper = new ListMapper('articles')
      ->addAction(new Action('create'), 40)
      ->addAction(new Action('download'), 10)
      ->addAction(new Action('truncate'), 30)
      ->addAction(new Action('import'), 2)
      ->addAction(new Action('export'), 10);

    self::assertSame(['import', 'download', 'export', 'truncate', 'create'], array_map(static fn (Action $action): string => $action->getName(), $mapper->getActions()));
  }

  public function testAnActionWithTheSameNameIsReplaced(): void
  {
    $create = new Action('create', ['url' => '/new']);
    $mapper = new ListMapper('articles')->addAction(new Action('create'), 1)->addAction(new Action('download'), 5)->addAction($create, 10);

    self::assertTrue($mapper->hasAction('create'));
    self::assertSame([$create], \array_slice($mapper->getActions(), 1));
    $mapper->removeAction('create');
    self::assertFalse($mapper->hasAction('create'));
  }

  public function testTheRowActions(): void
  {
    $mapper = new ListMapper('articles')
      ->addRowAction(new Action('delete'), 20)
      ->addRowAction(new Action('edit'), 10)
      ->addRowAction(new Action('duplicate'));

    self::assertSame(['duplicate', 'edit', 'delete'], array_map(static fn (Action $action): string => $action->getName(), $mapper->getRowActions()));
    self::assertTrue($mapper->hasRowAction('edit'));
    $mapper->removeRowAction('edit');
    self::assertFalse($mapper->hasRowAction('edit'));
  }

  public function testTheLayout(): void
  {
    self::assertSame(ListMapper::LAYOUT_LIST, new ListMapper('pages')->setLayout(ListMapper::LAYOUT_LIST)->getLayout());
    self::assertSame(ListMapper::LAYOUT_LIST, new ListMapper('pages', ['layout' => 'list'])->getLayout());
    $this->expectException(InvalidOptionsException::class);
    new ListMapper('pages')->setLayout('div');
  }

  public function testChildrenAndRowUrl(): void
  {
    $children = static fn (object $page): array => [];
    $url = static fn (object $page): string => '/edit';
    $mapper = new ListMapper('pages')->children($children, 3)->setRowUrl($url);

    self::assertSame($children, $mapper->getOption('children'));
    self::assertSame(3, $mapper->getOption('max_depth'));
    self::assertSame($url, $mapper->getOption('row_url'));
    self::assertSame(3, $mapper->children($children)->getOption('max_depth'));
  }

  public function testSetOptionsIsValidated(): void
  {
    $mapper = new ListMapper('pages')->setOptions(['translation_domain' => 'austral', 'empty_message' => false]);

    self::assertSame('austral', $mapper->getOption('translation_domain'));
    self::assertFalse($mapper->getOption('empty_message'));
    $this->expectException(UndefinedOptionsException::class);
    $mapper->setOptions(['mapper_type' => 'list']);
  }

  public function testTheMaxDepthIsPositive(): void
  {
    $this->expectException(InvalidOptionsException::class);
    new ListMapper('pages', ['max_depth' => -1]);
  }

  public function testTheEmptyMessageCannotBeTrue(): void
  {
    $this->expectException(InvalidOptionsException::class);
    new ListMapper('pages', ['empty_message' => true]);
  }

  public function testGetAnUnknownOption(): void
  {
    $this->expectException(\InvalidArgumentException::class);
    new ListMapper('pages')->getOption('title');
  }
}
