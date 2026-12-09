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

namespace Austral\ListBundle\Action;

/**
 * Austral Action Group.
 *
 * Several actions behind one button (dropdown). The group is hidden when none of its actions is granted
 * and it has no URL of its own.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class ActionGroup extends Action
{
  /**
   * @var array<string, Action>
   */
  private array $actions = [];

  /**
   * @param Action $action
   *
   * @return $this
   */
  public function add(Action $action): static
  {
    $this->actions[$action->getName()] = $action;

    return $this;
  }

  /**
   * @return array<string, Action>
   */
  public function getActions(): array
  {
    return $this->actions;
  }

  /**
   * @param object|array<array-key, mixed>|null $item
   *
   * @return array<string, mixed>|null
   */
  public function buildView(object|array|null $item = null): ?array
  {
    if (null === ($view = parent::buildView($item)))
    {
      return null;
    }
    foreach ($this->actions as $action)
    {
      if (null !== ($child = $action->buildView($item)))
      {
        $view['actions'][] = $child;
      }
    }
    if (!$view['actions'] && null === $view['url'])
    {
      return null;
    }
    $view['widget'] = 'group';

    return $view;
  }
}
