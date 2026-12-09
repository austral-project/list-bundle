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

/**
 * Austral List Events.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class ListEvents
{
  /**
   * ListMapperEvent: the mapper is created, before its configuration.
   */
  public const string CONFIGURE_BEFORE = 'austral.list.configure_before';

  /**
   * ListMapperEvent: the mapper is configured.
   */
  public const string CONFIGURE_AFTER = 'austral.list.configure_after';

  /**
   * RowBuildEvent: the view of a row is built, before it is added to the list view.
   */
  public const string ROW_BUILD = 'austral.list.row.build';

  private function __construct()
  {
  }
}
