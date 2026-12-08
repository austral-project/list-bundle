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

namespace Austral\ListBundle\View;

use Austral\ListBundle\Action\Action;
use Austral\ListBundle\Column\Column;
use Austral\ListBundle\Event\ListEvents;
use Austral\ListBundle\Event\RowBuildEvent;
use Austral\ListBundle\Mapper\ListMapper;
use Austral\ListBundle\Pagination\Pagination;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Austral List View Builder.
 *
 * Builds the view contract of a list from its mapper and its items: plain arrays, rendered by the theme
 *
 * @AustralList/list/austral_list.html.twig. See the README for the keys.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class ListViewBuilder
{
  private readonly PropertyAccessorInterface $propertyAccessor;

  /**
   * @param EventDispatcherInterface       $dispatcher
   * @param PropertyAccessorInterface|null $propertyAccessor
   */
  public function __construct(private readonly EventDispatcherInterface $dispatcher, ?PropertyAccessorInterface $propertyAccessor = null)
  {
    $this->propertyAccessor = $propertyAccessor ?? PropertyAccess::createPropertyAccessor();
  }

  /**
   * @param ListMapper      $mapper
   * @param iterable<mixed> $items      Objects or arrays, already loaded (one page when paginated)
   * @param Pagination|null $pagination
   *
   * @return array<string, mixed>
   */
  public function build(ListMapper $mapper, iterable $items, ?Pagination $pagination = null): array
  {
    $columns = $mapper->getVisibleColumns();
    $rowActions = $mapper->getRowActions();
    $rows = [];
    $position = 0;
    foreach ($items as $item)
    {
      $rows[] = $this->row($mapper, $columns, $rowActions, self::item($item), 0, (string) $position++, []);
    }

    return [
      'name' => $mapper->getName(),
      'layout' => $mapper->getLayout(),
      'translation_domain' => $mapper->getOption('translation_domain'),
      'attr' => $mapper->getOption('attr'),
      'body_attr' => $mapper->getOption('body_attr'),
      'empty_message' => $mapper->getOption('empty_message'),
      'headers' => array_values(array_map(self::header(...), $columns)),
      'rows' => $rows,
      'actions' => self::actions($mapper->getActions(), null),
      'has_row_actions' => [] !== $rowActions,
      'pagination' => $pagination?->buildView(),
    ];
  }

  /**
   * Values of the visible columns for an item, by column name, as displayed (a date is formatted).
   * Used to export a list.
   *
   * @param ListMapper                     $mapper
   * @param object|array<array-key, mixed> $item
   *
   * @return array<string, mixed>
   */
  public function values(ListMapper $mapper, object|array $item): array
  {
    $values = [];
    foreach ($mapper->getVisibleColumns() as $name => $column)
    {
      $values[$name] = $column->viewValue($column->resolveValue($item, $this->propertyAccessor));
    }

    return $values;
  }

  /**
   * @param mixed $item
   *
   * @return object|array<array-key, mixed>
   */
  private static function item(mixed $item): object|array
  {
    if (!\is_object($item) && !\is_array($item))
    {
      throw new \InvalidArgumentException(\sprintf('The items of a list must be objects or arrays, "%s" given.', get_debug_type($item)));
    }

    return $item;
  }

  /**
   * @param ListMapper                     $mapper
   * @param array<string, Column>          $columns
   * @param list<Action>                   $rowActions
   * @param object|array<array-key, mixed> $item
   * @param int                            $depth
   * @param string                         $fallbackKey Key used when the item has no id
   * @param array<int, true>               $ancestors   Object ids of the parents, to stop on a cycle
   *
   * @return array<string, mixed>
   */
  private function row(ListMapper $mapper, array $columns, array $rowActions, object|array $item, int $depth, string $fallbackKey, array $ancestors): array
  {
    $key = $this->key($mapper, $item) ?? $fallbackKey;
    $domKey = self::domPart($key);
    $listName = $mapper->getName();

    $cells = [];
    foreach ($columns as $name => $column)
    {
      $cellId = "{$listName}-".self::domPart($name)."-{$domKey}";
      $value = $column->resolveValue($item, $this->propertyAccessor);
      $cells[] = [
        'name' => $name,
        'widget' => $column->getWidget(),
        'id' => $cellId,
        'value' => $column->viewValue($value),
        'translate_value' => $column->getOption('translate_value'),
        'class' => $column->getOption('class'),
        'size' => $column->getOption('size'),
        'align' => $column->getOption('align'),
        'attr' => $column->resolveAttr($item),
        'template' => $column->getOption('template'),
        'template_vars' => $column->getOption('template_vars'),
        'vars' => $column->buildVars($item, $value, $cellId),
      ];
    }

    $children = [];
    $childrenOption = $mapper->getOption('children');
    if (null !== $childrenOption && $depth < $mapper->getOption('max_depth'))
    {
      if (\is_object($item))
      {
        $ancestors[spl_object_id($item)] = true;
      }
      $position = 0;
      foreach ($childrenOption($item) ?? [] as $child)
      {
        $child = self::item($child);
        if (\is_object($child) && isset($ancestors[spl_object_id($child)]))
        {
          continue;
        }
        $children[] = $this->row($mapper, $columns, $rowActions, $child, $depth + 1, "{$key}-".$position++, $ancestors);
      }
    }

    $rowUrl = $mapper->getOption('row_url');
    $rowAttr = $mapper->getOption('row_attr');
    $rowClass = $mapper->getOption('row_class');
    $row = [
      'key' => $key,
      'id' => "{$listName}-row-{$domKey}",
      'item' => $item,
      'depth' => $depth,
      'class' => null !== $rowClass ? $rowClass($item) : null,
      'attr' => null !== $rowAttr ? $rowAttr($item) : [],
      'url' => null !== $rowUrl ? $rowUrl($item) : null,
      'cells' => $cells,
      'actions' => self::actions($rowActions, $item),
      'children' => $children,
    ];

    $event = new RowBuildEvent($mapper, $item, $row);
    $this->dispatcher->dispatch($event, ListEvents::ROW_BUILD);

    return $event->getRow();
  }

  /**
   * Part of a DOM id usable in a CSS selector: any other character than a letter, a digit, "_" or "-"
   * becomes "_".
   *
   * @param string $value
   *
   * @return string
   */
  private static function domPart(string $value): string
  {
    return (string) preg_replace('/[^A-Za-z0-9_-]/', '_', $value);
  }

  /**
   * @param ListMapper                     $mapper
   * @param object|array<array-key, mixed> $item
   *
   * @return string|null
   */
  private function key(ListMapper $mapper, object|array $item): ?string
  {
    if (null !== ($rowKey = $mapper->getOption('row_key')))
    {
      $key = $rowKey($item);
    }
    else
    {
      $path = \is_array($item) ? '[id]' : 'id';
      $key = $this->propertyAccessor->isReadable($item, $path) ? $this->propertyAccessor->getValue($item, $path) : null;
    }

    return \is_scalar($key) || $key instanceof \Stringable ? (string) $key : null;
  }

  /**
   * @param Column $column
   *
   * @return array<string, mixed>
   */
  private static function header(Column $column): array
  {
    return [
      'name' => $column->getName(),
      'widget' => $column->getWidget(),
      'label' => $column->getOption('label'),
      'label_parameters' => $column->getOption('label_parameters'),
      'size' => $column->getOption('size'),
      'align' => $column->getOption('align'),
      'class' => $column->getOption('header_class'),
      'attr' => $column->getOption('header_attr'),
    ];
  }

  /**
   * @param list<Action>                        $actions
   * @param object|array<array-key, mixed>|null $item
   *
   * @return list<array<string, mixed>>
   */
  private static function actions(array $actions, object|array|null $item): array
  {
    $views = [];
    foreach ($actions as $action)
    {
      if (null !== ($view = $action->buildView($item)))
      {
        $views[] = $view;
      }
    }

    return $views;
  }
}
