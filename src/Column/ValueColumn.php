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

namespace Austral\ListBundle\Column;

/**
 * Austral Value Column.
 *
 * Displays the value as text. With the translate_value option, the value is a translation key.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class ValueColumn extends Column
{
  protected string $widget = 'value';
}
