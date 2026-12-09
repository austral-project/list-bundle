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
 * Austral Template Column.
 *
 * Renders a Twig template with item, value, cell and the template_vars.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class TemplateColumn extends Column
{
  protected string $widget = 'template';

  /**
   * @param OptionsResolver $resolver
   *
   * @return void
   */
  protected function configureOptions(OptionsResolver $resolver): void
  {
    parent::configureOptions($resolver);
    $resolver->remove('template');
    $resolver->setRequired('template')
      ->setAllowedTypes('template', 'string');
  }
}
