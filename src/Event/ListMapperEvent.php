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
 * Austral List Mapper Event.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class ListMapperEvent extends Event
{
  /**
   * @param ListMapper $mapper
   */
  public function __construct(private readonly ListMapper $mapper)
  {
  }

  /**
   * @return ListMapper
   */
  public function getMapper(): ListMapper
  {
    return $this->mapper;
  }
}
