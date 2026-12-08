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

namespace Austral\ListBundle\Mapper;

use Austral\ListBundle\Action\Action;
use Austral\ListBundle\Column\Column;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Austral List Mapper.
 *
 * Definition of a list: its columns, its actions and how its rows are built. The mapper holds no data:
 * the items are given to the ListViewBuilder.
 *
 * Options:
 *  - layout: table (<table>) or list (<ol>/<li>, children rendered as nested lists)
 *  - translation_domain: domain of the labels, null for the default domain
 *  - attr: attributes of the list element
 *  - body_attr: attributes of the element of the rows (<tbody>, or <ol> for the layout list), e.g. to make them sortable
 *  - empty_message: translation key displayed when there is no item, false for nothing
 *  - row_key: callable(item): string|int, the property "id" by default, the position otherwise
 *  - row_url: callable(item): ?string, makes the whole row a link (data-url)
 *  - row_attr: callable(item): array, attributes of the row
 *  - row_class: callable(item): ?string, class of the row
 *  - children: callable(item): iterable, children of the item, rendered as rows of the next depth
 *  - max_depth: depth of the children rendered, 0 for no children
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class ListMapper
{
  public const string LAYOUT_TABLE = 'table';
  public const string LAYOUT_LIST = 'list';

  /**
   * @var array<string, mixed>
   */
  private array $options;

  /**
   * @var array<string, Column>
   */
  private array $columns = [];

  /**
   * @var array<string, array{action: Action, position: int}>
   */
  private array $actions = [];

  /**
   * @var array<string, array{action: Action, position: int}>
   */
  private array $rowActions = [];

  /**
   * @param string               $name    Name of the list, prefix of the DOM ids
   * @param array<string, mixed> $options
   */
  public function __construct(private readonly string $name, array $options = [])
  {
    if (!preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', $name))
    {
      throw new \InvalidArgumentException(\sprintf('The list name "%s" must start with a letter and contain only letters, digits, "_" and "-": it prefixes the DOM ids.', $name));
    }
    $resolver = new OptionsResolver();
    self::configureOptions($resolver);
    $this->options = $resolver->resolve($options);
  }

  /**
   * @param OptionsResolver $resolver
   *
   * @return void
   */
  private static function configureOptions(OptionsResolver $resolver): void
  {
    $resolver->setDefaults([
      'layout' => self::LAYOUT_TABLE,
      'translation_domain' => null,
      'attr' => [],
      'body_attr' => [],
      'empty_message' => 'list.empty',
      'row_key' => null,
      'row_url' => null,
      'row_attr' => null,
      'row_class' => null,
      'children' => null,
      'max_depth' => 10,
    ]);
    $resolver->setAllowedValues('layout', [self::LAYOUT_TABLE, self::LAYOUT_LIST])
      ->setAllowedTypes('translation_domain', ['null', 'string'])
      ->setAllowedTypes('attr', 'array')
      ->setAllowedTypes('body_attr', 'array')
      ->setAllowedTypes('empty_message', ['string', 'bool'])
      ->setAllowedValues('empty_message', static fn (string|bool $value): bool => true !== $value)
      ->setAllowedTypes('row_key', ['null', 'callable'])
      ->setAllowedTypes('row_url', ['null', 'callable'])
      ->setAllowedTypes('row_attr', ['null', 'callable'])
      ->setAllowedTypes('row_class', ['null', 'callable'])
      ->setAllowedTypes('children', ['null', 'callable'])
      ->setAllowedTypes('max_depth', 'int')
      ->setAllowedValues('max_depth', static fn (int $value): bool => $value >= 0);
  }

  /**
   * @return string
   */
  public function getName(): string
  {
    return $this->name;
  }

  /**
   * @return array<string, mixed>
   */
  public function getOptions(): array
  {
    return $this->options;
  }

  /**
   * @param string $name
   *
   * @return mixed
   */
  public function getOption(string $name): mixed
  {
    if (!\array_key_exists($name, $this->options))
    {
      throw new \InvalidArgumentException(\sprintf('The list "%s" has no option "%s".', $this->name, $name));
    }

    return $this->options[$name];
  }

  /**
   * Changes options after the creation, validated as in the constructor.
   *
   * @param array<string, mixed> $options
   *
   * @return $this
   */
  public function setOptions(array $options): self
  {
    $resolver = new OptionsResolver();
    self::configureOptions($resolver);
    $this->options = $resolver->resolve(array_replace($this->options, $options));

    return $this;
  }

  /**
   * @param string $layout ListMapper::LAYOUT_TABLE or ListMapper::LAYOUT_LIST
   *
   * @return $this
   */
  public function setLayout(string $layout): self
  {
    return $this->setOptions(['layout' => $layout]);
  }

  /**
   * @return string
   */
  public function getLayout(): string
  {
    return $this->options['layout'];
  }

  /**
   * @param callable(mixed): iterable<mixed> $children
   * @param int|null                         $maxDepth
   *
   * @return $this
   */
  public function children(callable $children, ?int $maxDepth = null): self
  {
    return $this->setOptions(['children' => $children] + (null !== $maxDepth ? ['max_depth' => $maxDepth] : []));
  }

  /**
   * @param callable(mixed): ?string $rowUrl
   *
   * @return $this
   */
  public function setRowUrl(callable $rowUrl): self
  {
    return $this->setOptions(['row_url' => $rowUrl]);
  }

  /**
   * Adds a column at the end. A column with the same name is an error: remove it first to replace it.
   *
   * @param Column $column
   *
   * @return $this
   */
  public function add(Column $column): self
  {
    if (isset($this->columns[$column->getName()]))
    {
      throw new \LogicException(\sprintf('The list "%s" already has a column "%s".', $this->name, $column->getName()));
    }
    $this->columns[$column->getName()] = $column;

    return $this;
  }

  /**
   * @param string $name
   *
   * @return bool
   */
  public function has(string $name): bool
  {
    return isset($this->columns[$name]);
  }

  /**
   * @param string $name
   *
   * @return Column
   */
  public function get(string $name): Column
  {
    if (!isset($this->columns[$name]))
    {
      throw new \InvalidArgumentException(\sprintf('The list "%s" has no column "%s".', $this->name, $name));
    }

    return $this->columns[$name];
  }

  /**
   * @param string $name
   *
   * @return $this
   */
  public function remove(string $name): self
  {
    unset($this->columns[$name]);

    return $this;
  }

  /**
   * @return array<string, Column>
   */
  public function getColumns(): array
  {
    return $this->columns;
  }

  /**
   * @return array<string, Column>
   */
  public function getVisibleColumns(): array
  {
    return array_filter($this->columns, static fn (Column $column): bool => $column->isVisible());
  }

  /**
   * Adds a global action (create, download...). An action with the same name is replaced.
   *
   * @param Action $action
   * @param int    $position Smaller first; same position: order of addition
   *
   * @return $this
   */
  public function addAction(Action $action, int $position = 0): self
  {
    unset($this->actions[$action->getName()]);
    $this->actions[$action->getName()] = ['action' => $action, 'position' => $position];

    return $this;
  }

  /**
   * @param string $name
   *
   * @return bool
   */
  public function hasAction(string $name): bool
  {
    return isset($this->actions[$name]);
  }

  /**
   * @param string $name
   *
   * @return $this
   */
  public function removeAction(string $name): self
  {
    unset($this->actions[$name]);

    return $this;
  }

  /**
   * @return list<Action>
   */
  public function getActions(): array
  {
    return self::sorted($this->actions);
  }

  /**
   * Adds an action to every row (edit, delete...). An action with the same name is replaced.
   *
   * @param Action $action
   * @param int    $position Smaller first; same position: order of addition
   *
   * @return $this
   */
  public function addRowAction(Action $action, int $position = 0): self
  {
    unset($this->rowActions[$action->getName()]);
    $this->rowActions[$action->getName()] = ['action' => $action, 'position' => $position];

    return $this;
  }

  /**
   * @param string $name
   *
   * @return bool
   */
  public function hasRowAction(string $name): bool
  {
    return isset($this->rowActions[$name]);
  }

  /**
   * @param string $name
   *
   * @return $this
   */
  public function removeRowAction(string $name): self
  {
    unset($this->rowActions[$name]);

    return $this;
  }

  /**
   * @return list<Action>
   */
  public function getRowActions(): array
  {
    return self::sorted($this->rowActions);
  }

  /**
   * Sorted by position, then by order of addition (usort is stable).
   *
   * @param array<string, array{action: Action, position: int}> $actions
   *
   * @return list<Action>
   */
  private static function sorted(array $actions): array
  {
    $actions = array_values($actions);
    usort($actions, static fn (array $a, array $b): int => $a['position'] <=> $b['position']);

    return array_map(static fn (array $entry): Action => $entry['action'], $actions);
  }
}
