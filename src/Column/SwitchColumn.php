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

use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Austral Switch Column.
 *
 * On / off value. When granted, the theme gets the URL that sets each value (url option, called with the
 * item and the value to set).
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class SwitchColumn extends Column
{
  protected string $widget = 'switch';

  /**
   * @param OptionsResolver $resolver
   *
   * @return void
   */
  protected function configureOptions(OptionsResolver $resolver): void
  {
    parent::configureOptions($resolver);
    $resolver->setDefaults([
      'on_value' => 1,
      'off_value' => 0,
      'url' => null,
      'granted' => true,
      'show_label' => false,
      'on_label' => static fn (Options $options): string => 'switch.value.'.ChoicesColumn::choiceKey($options['on_value']),
      'off_label' => static fn (Options $options): string => 'switch.value.'.ChoicesColumn::choiceKey($options['off_value']),
      'title' => null,
      'summary' => null,
      'pictos' => static function (OptionsResolver $pictos): void {
        $pictos->setDefaults(['on' => null, 'off' => null])
          ->setAllowedTypes('on', ['null', 'string'])
          ->setAllowedTypes('off', ['null', 'string']);
      },
      'button_colors' => static function (OptionsResolver $colors): void {
        $colors->setDefaults(['on' => null, 'off' => null])
          ->setAllowedTypes('on', ['null', 'string'])
          ->setAllowedTypes('off', ['null', 'string']);
      },
      'background_colors' => static function (OptionsResolver $colors): void {
        $colors->setDefaults(['on' => null, 'off' => null])
          ->setAllowedTypes('on', ['null', 'string'])
          ->setAllowedTypes('off', ['null', 'string']);
      },
    ]);
    $resolver->setAllowedTypes('on_value', ['bool', 'int', 'string'])
      ->setAllowedTypes('off_value', ['bool', 'int', 'string'])
      ->setAllowedTypes('url', ['null', 'callable'])
      ->setAllowedTypes('granted', ['bool', \Closure::class])
      ->setAllowedTypes('show_label', 'bool')
      ->setAllowedTypes('on_label', 'string')
      ->setAllowedTypes('off_label', 'string')
      ->setAllowedTypes('title', ['null', 'string'])
      ->setAllowedTypes('summary', ['null', 'string']);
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
    $granted = $this->options['granted'] instanceof \Closure ? (bool) ($this->options['granted'])($item) : $this->options['granted'];
    $url = $granted ? $this->options['url'] : null;
    $on = ChoicesColumn::choiceKey($this->options['on_value']);

    return [
      'checked' => null !== $value && ChoicesColumn::choiceKey($value) === $on,
      'on_value' => $this->options['on_value'],
      'off_value' => $this->options['off_value'],
      'on_url' => null !== $url ? $url($item, $this->options['on_value']) : null,
      'off_url' => null !== $url ? $url($item, $this->options['off_value']) : null,
      'granted' => $granted,
      'show_label' => $this->options['show_label'],
      'on_label' => $this->options['on_label'],
      'off_label' => $this->options['off_label'],
      'title' => $this->options['title'],
      'summary' => $this->options['summary'],
      'pictos' => $this->options['pictos'],
      'style' => $this->style(),
      'reload' => $cellId,
    ];
  }

  /**
   * CSS custom properties of the colors, for the style attribute: the variables of the theme of the toggle of
   * design-bundle (--form-toggle-*), as SwitchField of form-bundle. button_colors: the indicator; background_colors:
   * the background; "on" is the checked state (suffix -checked), "off" the other one.
   *
   * @return string|null
   */
  private function style(): ?string
  {
    $variables = [
      'button_colors' => ['on' => '--form-toggle-indicator-color-checked', 'off' => '--form-toggle-indicator-color'],
      'background_colors' => ['on' => '--form-toggle-background-color-checked', 'off' => '--form-toggle-background-color'],
    ];
    $styles = [];
    foreach ($variables as $option => $states)
    {
      foreach ($states as $state => $variable)
      {
        if ($color = $this->options[$option][$state])
        {
          $styles[] = "{$variable}: {$color};";
        }
      }
    }

    return $styles ? implode(' ', $styles) : null;
  }
}
