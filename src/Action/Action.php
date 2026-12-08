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

use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Austral Action.
 *
 * A link or a button of the list (global action, item null) or of a row (row action, item given). The url,
 * attr and granted options accept a callable called with the item.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class Action
{
  /**
   * @var array<string, mixed>
   */
  protected array $options;

  /**
   * @param string               $name
   * @param array<string, mixed> $options
   */
  public function __construct(protected readonly string $name, array $options = [])
  {
    $resolver = new OptionsResolver();
    $this->configureOptions($resolver);
    $this->options = $resolver->resolve($options);
  }

  /**
   * @param OptionsResolver $resolver
   *
   * @return void
   */
  protected function configureOptions(OptionsResolver $resolver): void
  {
    $resolver->setDefaults([
      'label' => "actions.{$this->name}",
      'label_parameters' => [],
      'translation_domain' => null,
      'url' => null,
      'picto' => null,
      'class' => null,
      'theme' => null,
      'color' => null,
      'is_internal' => true,
      'target' => null,
      'attr' => [],
      'granted' => true,
      'data_url' => false,
      'keyboard_shortcut' => null,
    ]);
    $resolver->setAllowedTypes('label', 'string')
      ->setAllowedTypes('label_parameters', 'array')
      ->setAllowedTypes('translation_domain', ['null', 'string'])
      ->setAllowedTypes('url', ['null', 'string', \Closure::class])
      ->setAllowedTypes('picto', ['null', 'string'])
      ->setAllowedTypes('class', ['null', 'string'])
      ->setAllowedTypes('theme', ['null', 'string'])
      ->setAllowedTypes('color', ['null', 'string'])
      ->setAllowedTypes('is_internal', 'bool')
      ->setAllowedTypes('target', ['null', 'string'])
      ->setAllowedTypes('attr', ['array', \Closure::class])
      ->setAllowedTypes('granted', ['bool', \Closure::class])
      ->setAllowedTypes('data_url', 'bool')
      ->setAllowedTypes('keyboard_shortcut', ['null', 'string']);
  }

  /**
   * @return string
   */
  public function getName(): string
  {
    return $this->name;
  }

  /**
   * @return array<string, mixed>
   */
  public function getOptions(): array
  {
    return $this->options;
  }

  /**
   * @param object|array<array-key, mixed>|null $item
   *
   * @return bool
   */
  public function isGranted(object|array|null $item = null): bool
  {
    $granted = $this->options['granted'];

    return $granted instanceof \Closure ? (bool) $granted($item) : $granted;
  }

  /**
   * View of the action for the theme, null when the action is not granted.
   *
   * @param object|array<array-key, mixed>|null $item
   *
   * @return array<string, mixed>|null
   */
  public function buildView(object|array|null $item = null): ?array
  {
    if (!$this->isGranted($item))
    {
      return null;
    }
    $url = $this->options['url'];
    $url = $url instanceof \Closure ? $url($item) : $url;
    $attr = $this->options['attr'];
    $attr = $attr instanceof \Closure ? $attr($item) : $attr;
    if ($this->options['data_url'] && null !== $url)
    {
      $attr['data-url'] = $url;
    }
    if (null !== $this->options['keyboard_shortcut'])
    {
      $attr['data-keyboard-shortcut'] = $this->options['keyboard_shortcut'];
    }

    return [
      'name' => $this->name,
      'widget' => 'action',
      'label' => $this->options['label'],
      'label_parameters' => $this->options['label_parameters'],
      'translation_domain' => $this->options['translation_domain'],
      'url' => $url,
      'tag' => null === $url || $this->options['data_url'] ? 'button' : 'a',
      'picto' => $this->options['picto'],
      'class' => $this->options['class'],
      'theme' => $this->options['theme'],
      'color' => $this->options['color'],
      'is_internal' => $this->options['is_internal'],
      'target' => $this->options['target'],
      'attr' => $attr,
      'actions' => [],
    ];
  }
}
