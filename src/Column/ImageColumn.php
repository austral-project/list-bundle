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
 * Austral Image Column.
 *
 * The value is the URL of the image. Without a value, the default_template is rendered when given.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class ImageColumn extends Column
{
  protected string $widget = 'image';

  /**
   * @param OptionsResolver $resolver
   *
   * @return void
   */
  protected function configureOptions(OptionsResolver $resolver): void
  {
    parent::configureOptions($resolver);
    $resolver->setDefaults([
      'alt' => null,
      'width' => null,
      'height' => null,
      'default_template' => null,
    ]);
    $resolver->setAllowedTypes('alt', ['null', 'string', \Closure::class])
      ->setAllowedTypes('width', ['null', 'int'])
      ->setAllowedTypes('height', ['null', 'int'])
      ->setAllowedTypes('default_template', ['null', 'string']);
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
    $alt = $this->options['alt'];

    return [
      'src' => \is_string($value) && '' !== $value ? $value : null,
      'alt' => $alt instanceof \Closure ? $alt($item) : ($alt ?? ''),
      'width' => $this->options['width'],
      'height' => $this->options['height'],
      'default_template' => $this->options['default_template'],
    ];
  }
}
