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

use Austral\ListBundle\Event\ListEvents;
use Austral\ListBundle\Event\ListMapperEvent;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Austral List Mapper Factory.
 *
 * Creates a list mapper and dispatches ListEvents::CONFIGURE_BEFORE, then calls the configure callable,
 * then dispatches ListEvents::CONFIGURE_AFTER: listeners can add or change columns and actions before and
 * after the configuration of the list.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class ListMapperFactory
{
  /**
   * @param EventDispatcherInterface $dispatcher
   */
  public function __construct(private readonly EventDispatcherInterface $dispatcher)
  {
  }

  /**
   * @param string                            $name
   * @param array<string, mixed>              $options   Options of the ListMapper
   * @param (callable(ListMapper): void)|null $configure
   *
   * @return ListMapper
   */
  public function create(string $name, array $options = [], ?callable $configure = null): ListMapper
  {
    $mapper = new ListMapper($name, $options);
    $this->dispatcher->dispatch(new ListMapperEvent($mapper), ListEvents::CONFIGURE_BEFORE);
    if (null !== $configure)
    {
      $configure($mapper);
    }
    $this->dispatcher->dispatch(new ListMapperEvent($mapper), ListEvents::CONFIGURE_AFTER);

    return $mapper;
  }
}
