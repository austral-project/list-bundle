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

namespace Austral\ListBundle\Event;

use Austral\ListBundle\Mapper\ListMapper;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * Austral Row Build Event.
 *
 * Gives the view of a row (see ListViewBuilder) to change it: class, attributes, cells, actions.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class RowBuildEvent extends Event
{
  /**
   * @param ListMapper                     $mapper
   * @param object|array<array-key, mixed> $item
   * @param array<string, mixed>           $row
   */
  public function __construct(
    private readonly ListMapper $mapper,
    private readonly object|array $item,
    private array $row,
  ) {
  }

  /**
   * @return ListMapper
   */
  public function getMapper(): ListMapper
  {
    return $this->mapper;
  }

  /**
   * @return object|array<array-key, mixed>
   */
  public function getItem(): object|array
  {
    return $this->item;
  }

  /**
   * @return int 0 for an item of the list, 1 for its children...
   */
  public function getDepth(): int
  {
    return $this->row['depth'];
  }

  /**
   * @return array<string, mixed>
   */
  public function getRow(): array
  {
    return $this->row;
  }

  /**
   * @param array<string, mixed> $row
   *
   * @return void
   */
  public function setRow(array $row): void
  {
    $this->row = $row;
  }
}
