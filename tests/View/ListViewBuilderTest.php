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

namespace Austral\ListBundle\Tests\View;

use Austral\ListBundle\Action\Action;
use Austral\ListBundle\Column\DateColumn;
use Austral\ListBundle\Column\SwitchColumn;
use Austral\ListBundle\Column\ValueColumn;
use Austral\ListBundle\Event\ListEvents;
use Austral\ListBundle\Event\RowBuildEvent;
use Austral\ListBundle\Mapper\ListMapper;
use Austral\ListBundle\Pagination\Pagination;
use Austral\ListBundle\Tests\Fixtures\Article;
use Austral\ListBundle\View\ListViewBuilder;
use PHPUnit\Framework\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcher;

final class ListViewBuilderTest extends TestCase
{
  private EventDispatcher $dispatcher;

  private ListViewBuilder $builder;

  protected function setUp(): void
  {
    $this->dispatcher = new EventDispatcher();
    $this->builder = new ListViewBuilder($this->dispatcher);
  }

  public function testTheList(): void
  {
    $mapper = new ListMapper('articles', ['translation_domain' => 'austral', 'attr' => ['data-a' => 'b'], 'body_attr' => ['data-sortable' => '']])
      ->add(new ValueColumn('title', ['size' => 'col--6', 'align' => 'left', 'header_class' => 'th', 'header_attr' => ['scope' => 'col'], 'label_parameters' => ['%n%' => 1]]))
      ->add(new ValueColumn('secret', ['visible' => false]))
      ->addAction(new Action('create', ['url' => '/create']), 10)
      ->addAction(new Action('truncate', ['granted' => false]));

    $view = $this->builder->build($mapper, []);

    self::assertSame('articles', $view['name']);
    self::assertSame('table', $view['layout']);
    self::assertSame('austral', $view['translation_domain']);
    self::assertSame(['data-a' => 'b'], $view['attr']);
    self::assertSame(['data-sortable' => ''], $view['body_attr'], 'The attributes of the element of the rows (tbody, ol).');
    self::assertSame('list.empty', $view['empty_message']);
    self::assertSame([[
      'name' => 'title',
      'widget' => 'value',
      'label' => 'fields.title.entitled',
      'label_parameters' => ['%n%' => 1],
      'size' => 'col--6',
      'align' => 'left',
      'class' => 'th',
      'attr' => ['scope' => 'col'],
    ]], $view['headers']);
    self::assertSame([], $view['rows']);
    self::assertSame(['create'], array_column($view['actions'], 'name'));
    self::assertFalse($view['has_row_actions']);
    self::assertNull($view['pagination']);
  }

  public function testTheRows(): void
  {
    $date = new \DateTimeImmutable('2026-11-25');
    $mapper = new ListMapper('articles', [
      'row_url' => static fn (Article $article): string => "/articles/{$article->id}",
      'row_attr' => static fn (Article $article): array => ['data-row-id' => $article->id],
      'row_class' => static fn (Article $article): ?string => $article->enabled ? 'is-enabled' : null,
    ])
      ->add(new ValueColumn('title', ['class' => 'strong', 'attr' => static fn (Article $article): array => ['title' => $article->title]]))
      ->add(new DateColumn('createdAt', ['date_format' => 'd/m/Y']))
      ->add(new ValueColumn('secret', ['visible' => false]));

    $view = $this->builder->build($mapper, [new Article(12, 'Hello', enabled: true, createdAt: $date)]);

    self::assertCount(1, $view['rows']);
    $row = $view['rows'][0];
    self::assertSame('12', $row['key']);
    self::assertSame('articles-row-12', $row['id']);
    self::assertInstanceOf(Article::class, $row['item']);
    self::assertSame(0, $row['depth']);
    self::assertSame('is-enabled', $row['class']);
    self::assertSame(['data-row-id' => 12], $row['attr']);
    self::assertSame('/articles/12', $row['url']);
    self::assertSame([], $row['actions']);
    self::assertSame([], $row['children']);
    self::assertSame(['title', 'createdAt'], array_column($row['cells'], 'name'));
    self::assertSame([
      'name' => 'title',
      'widget' => 'value',
      'id' => 'articles-title-12',
      'value' => 'Hello',
      'translate_value' => false,
      'class' => 'strong',
      'size' => null,
      'align' => null,
      'attr' => ['title' => 'Hello'],
      'template' => null,
      'template_vars' => [],
      'vars' => [],
    ], $row['cells'][0]);
    self::assertSame('25/11/2026', $row['cells'][1]['value']);
    self::assertSame($date->format(\DateTimeInterface::ATOM), $row['cells'][1]['vars']['datetime']);
  }

  public function testTheRowKey(): void
  {
    $mapper = new ListMapper('articles')->add(new ValueColumn('title'));

    $view = $this->builder->build($mapper, [['title' => 'a'], ['id' => 'x y', 'title' => 'b']]);
    self::assertSame(['0', 'x y'], array_column($view['rows'], 'key'));
    self::assertSame(['articles-row-0', 'articles-row-x_y'], array_column($view['rows'], 'id'));
    self::assertSame('articles-title-x_y', $view['rows'][1]['cells'][0]['id']);

    $mapper->setOptions(['row_key' => static fn (array $item): string => 'k'.$item['title']]);
    self::assertSame(['ka', 'kb'], array_column($this->builder->build($mapper, [['title' => 'a'], ['title' => 'b']])['rows'], 'key'));
  }

  public function testTheCellIdIsUsableInASelector(): void
  {
    $mapper = new ListMapper('articles')->add(new ValueColumn('author.name'));

    self::assertSame('articles-author_name-1', $this->builder->build($mapper, [new Article(1)])['rows'][0]['cells'][0]['id']);
  }

  public function testTheWidgetVarsGetTheCellId(): void
  {
    $mapper = new ListMapper('articles')->add(new SwitchColumn('enabled'));

    self::assertSame('articles-enabled-3', $this->builder->build($mapper, [new Article(3, enabled: true)])['rows'][0]['cells'][0]['vars']['reload']);
  }

  public function testTheRowActions(): void
  {
    $mapper = new ListMapper('articles')
      ->add(new ValueColumn('title'))
      ->addRowAction(new Action('delete', ['url' => static fn (Article $article): string => "/delete/{$article->id}", 'granted' => static fn (Article $article): bool => 1 !== $article->id]), 20)
      ->addRowAction(new Action('edit', ['url' => static fn (Article $article): string => "/edit/{$article->id}"]), 10);

    $view = $this->builder->build($mapper, [new Article(1), new Article(2)]);

    self::assertTrue($view['has_row_actions']);
    self::assertSame(['edit'], array_column($view['rows'][0]['actions'], 'name'));
    self::assertSame(['/edit/2', '/delete/2'], array_column($view['rows'][1]['actions'], 'url'));
  }

  public function testTheChildren(): void
  {
    $root = new Article(1, 'Root')
      ->addChild(new Article(2, 'Child')->addChild(new Article(3, 'Grandchild')))
      ->addChild(new Article(4, 'Child 2'));
    $mapper = new ListMapper('pages')->add(new ValueColumn('title'))->children(static fn (Article $article): array => $article->children);

    $rows = $this->builder->build($mapper, [$root])['rows'];

    self::assertCount(1, $rows);
    self::assertSame(['2', '4'], array_column($rows[0]['children'], 'key'));
    self::assertSame(1, $rows[0]['children'][0]['depth']);
    self::assertSame('Grandchild', $rows[0]['children'][0]['children'][0]['cells'][0]['value']);
    self::assertSame(2, $rows[0]['children'][0]['children'][0]['depth']);

    $mapper->children(static fn (Article $article): array => $article->children, 1);
    $rows = $this->builder->build($mapper, [$root])['rows'];
    self::assertCount(2, $rows[0]['children']);
    self::assertSame([], $rows[0]['children'][0]['children']);

    $mapper->setOptions(['max_depth' => 0]);
    self::assertSame([], $this->builder->build($mapper, [$root])['rows'][0]['children']);
  }

  public function testACycleOfChildrenStops(): void
  {
    $parent = new Article(1);
    $child = new Article(2);
    $parent->addChild($child);
    $child->addChild($parent);
    $mapper = new ListMapper('pages')->children(static fn (Article $article): array => $article->children);

    $rows = $this->builder->build($mapper, [$parent])['rows'];

    self::assertSame('2', $rows[0]['children'][0]['key']);
    self::assertSame([], $rows[0]['children'][0]['children']);
  }

  public function testChildrenWithoutIdHaveAKeyFromTheirParent(): void
  {
    $mapper = new ListMapper('pages')->children(static fn (array $item): array => $item['children'] ?? []);

    $rows = $this->builder->build($mapper, [['id' => 5, 'children' => [['name' => 'a'], ['name' => 'b']]]])['rows'];

    self::assertSame(['5-0', '5-1'], array_column($rows[0]['children'], 'key'));
  }

  public function testTheRowBuildEvent(): void
  {
    $depths = [];
    $this->dispatcher->addListener(ListEvents::ROW_BUILD, static function (RowBuildEvent $event) use (&$depths): void {
      $depths[] = $event->getDepth();
      self::assertSame('pages', $event->getMapper()->getName());
      self::assertInstanceOf(Article::class, $event->getItem());
      $row = $event->getRow();
      $row['class'] = 'from-listener';
      $event->setRow($row);
    });
    $mapper = new ListMapper('pages')->children(static fn (Article $article): array => $article->children);

    $rows = $this->builder->build($mapper, [new Article(1)->addChild(new Article(2))])['rows'];

    self::assertSame([1, 0], $depths);
    self::assertSame('from-listener', $rows[0]['class']);
    self::assertSame('from-listener', $rows[0]['children'][0]['class']);
  }

  public function testThePagination(): void
  {
    $view = $this->builder->build(new ListMapper('articles'), new \ArrayIterator([new Article(1)]), new Pagination(2, 1, 3));

    self::assertSame(2, $view['pagination']['page']);
    self::assertSame(3, $view['pagination']['nb_pages']);
    self::assertCount(1, $view['rows']);
  }

  public function testAnItemMustBeAnObjectOrAnArray(): void
  {
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('The items of a list must be objects or arrays, "string" given.');
    $this->builder->build(new ListMapper('articles'), ['a']);
  }

  public function testTheValues(): void
  {
    $mapper = new ListMapper('articles')
      ->add(new ValueColumn('title'))
      ->add(new DateColumn('createdAt', ['date_format' => 'Y']))
      ->add(new ValueColumn('secret', ['visible' => false]));

    self::assertSame(['title' => 'Hello', 'createdAt' => '2026'], $this->builder->values($mapper, new Article(1, 'Hello', createdAt: new \DateTimeImmutable('2026-01-01'))));
  }
}
