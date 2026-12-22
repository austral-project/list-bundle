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

use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Austral Choices Column.
 *
 * Displays the label of the current value among the choices and, when granted, a link per choice to change
 * the value. A choice is a label or ['label' => string, 'picto' => ?string, 'class' => ?string, 'style' => ?string,
 * 'status' => ?string, 'confirm' => bool]: status is the color of the choice (one of STATUSES, the statuses of
 * Austral:Status of design-bundle), confirm asks for a confirmation before the value is changed to this choice.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class ChoicesColumn extends Column
{
  /**
   * Statuses (colors) of a choice: those of Austral:Status of design-bundle.
   *
   * @var list<string>
   */
  public const array STATUSES = ['success', 'warning', 'error', 'info', 'neutral'];

  protected string $widget = 'choices';

  /**
   * @param OptionsResolver $resolver
   *
   * @return void
   */
  protected function configureOptions(OptionsResolver $resolver): void
  {
    parent::configureOptions($resolver);
    $resolver->setRequired('choices')
      ->setDefaults([
        'url' => null,
        'granted' => true,
      ])
      ->setAllowedTypes('choices', 'array')
      ->setAllowedTypes('url', ['null', 'callable'])
      ->setAllowedTypes('granted', ['bool', \Closure::class])
      ->setNormalizer('choices', function (Options $options, array $choices): array {
        $normalized = [];
        foreach ($choices as $value => $choice)
        {
          $normalized[(string) $value] = $this->normalizeChoice((string) $value, $choice);
        }

        return $normalized;
      });
  }

  /**
   * @param string $value
   * @param mixed  $choice
   *
   * @return array{label: string, picto: ?string, class: ?string, style: ?string, status: ?string, confirm: bool}
   */
  private function normalizeChoice(string $value, mixed $choice): array
  {
    if (\is_string($choice))
    {
      $choice = ['label' => $choice];
    }
    if (!\is_array($choice) || !\is_string($choice['label'] ?? null))
    {
      throw new InvalidOptionsException(\sprintf('The choice "%s" must be a label or an array with a "label" key.', $value));
    }
    $unknown = array_diff(array_keys($choice), ['label', 'picto', 'class', 'style', 'status', 'confirm']);
    if ($unknown)
    {
      throw new InvalidOptionsException(\sprintf('Unknown keys "%s" in the choice "%s": use label, picto, class, style, status or confirm.', implode('", "', $unknown), $value));
    }
    $status = $choice['status'] ?? null;
    if (null !== $status && !\in_array($status, self::STATUSES, true))
    {
      throw new InvalidOptionsException(\sprintf('The status of the choice "%s" must be null or one of "%s".', $value, implode('", "', self::STATUSES)));
    }
    if (!\is_bool($choice['confirm'] ?? false))
    {
      throw new InvalidOptionsException(\sprintf('The key "confirm" of the choice "%s" must be a boolean.', $value));
    }

    return [
      'label' => $choice['label'],
      'picto' => $choice['picto'] ?? null,
      'class' => $choice['class'] ?? null,
      'style' => $choice['style'] ?? null,
      'status' => $status,
      'confirm' => $choice['confirm'] ?? false,
    ];
  }

  /**
   * Key of a value among the choices: the backing value of an enum, 0 or 1 for a boolean.
   *
   * @param mixed $value
   *
   * @return string|null
   */
  public static function choiceKey(mixed $value): ?string
  {
    return match (true)
    {
      null === $value => null,
      $value instanceof \BackedEnum => (string) $value->value,
      \is_bool($value) => $value ? '1' : '0',
      \is_scalar($value), $value instanceof \Stringable => (string) $value,
      default => null,
    };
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
    $current = self::choiceKey($value);
    $choices = [];
    foreach ($this->options['choices'] as $choiceValue => $choice)
    {
      $choiceValue = (string) $choiceValue;
      $choices[] = $choice + [
        'value' => $choiceValue,
        'current' => $choiceValue === $current,
        'url' => $granted && null !== $this->options['url'] ? ($this->options['url'])($item, $choiceValue) : null,
      ];
    }

    return [
      'current' => $current,
      'current_label' => null !== $current ? ($this->options['choices'][$current]['label'] ?? null) : null,
      'granted' => $granted,
      'choices' => $choices,
      'reload' => $cellId,
    ];
  }
}
