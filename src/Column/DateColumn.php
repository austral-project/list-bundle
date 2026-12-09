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

use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Austral Date Column.
 *
 * Displays a date formatted with the date_format option. The theme also gets the date in ISO 8601
 * (cell.vars.datetime) for the datetime attribute of a <time> element.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class DateColumn extends Column
{
  protected string $widget = 'date';

  /**
   * @param OptionsResolver $resolver
   *
   * @return void
   */
  protected function configureOptions(OptionsResolver $resolver): void
  {
    parent::configureOptions($resolver);
    $resolver->setDefault('date_format', 'Y-m-d')
      ->setAllowedTypes('date_format', 'string');
  }

  /**
   * @param mixed $value
   *
   * @return mixed
   */
  public function viewValue(mixed $value): mixed
  {
    return $value instanceof \DateTimeInterface ? $value->format($this->options['date_format']) : parent::viewValue($value);
  }

  /**
   * @param object|array<array-key, mixed> $item
   * @param mixed                          $value
   * @param string                         $cellId
   *
   * @return array<string, mixed>
   */
  public function buildVars(object|array $item, mixed $value, string $cellId): array
  {
    return [
      'datetime' => $value instanceof \DateTimeInterface ? $value->format(\DateTimeInterface::ATOM) : null,
    ];
  }
}
