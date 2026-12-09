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
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

/**
 * Austral Column.
 *
 * Definition of a column: how to read the value of an item and how to present it. A column holds no value:
 * the same instance is used for every row.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
abstract class Column
{
  public const string ALIGN_LEFT = 'left';
  public const string ALIGN_CENTER = 'center';
  public const string ALIGN_RIGHT = 'right';

  /**
   * Name of the theme block rendering the cell: austral_list_cell_{widget}.
   *
   * @var string
   */
  protected string $widget = 'value';

  /**
   * @var array<string, mixed>
   */
  protected array $options;

  /**
   * @param string               $name    Name of the column, property path of the value by default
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
      'label' => "fields.{$this->name}.entitled",
      'label_parameters' => [],
      'property_path' => null,
      'getter' => null,
      'format' => null,
      'translate_value' => false,
      'size' => null,
      'align' => null,
      'class' => null,
      'attr' => [],
      'header_class' => null,
      'header_attr' => [],
      'template' => null,
      'template_vars' => [],
      'visible' => true,
    ]);
    $resolver->setAllowedTypes('label', ['string', 'bool', 'null'])
      ->setAllowedValues('label', static fn (string|bool|null $value): bool => true !== $value)
      ->setAllowedTypes('label_parameters', 'array')
      ->setAllowedTypes('property_path', ['null', 'string'])
      ->setAllowedTypes('getter', ['null', 'callable'])
      ->setAllowedTypes('format', ['null', 'callable'])
      ->setAllowedTypes('translate_value', 'bool')
      ->setAllowedTypes('size', ['null', 'string'])
      ->setAllowedTypes('align', ['null', 'string'])
      ->setAllowedValues('align', [null, self::ALIGN_LEFT, self::ALIGN_CENTER, self::ALIGN_RIGHT])
      ->setAllowedTypes('class', ['null', 'string'])
      ->setAllowedTypes('attr', ['array', \Closure::class])
      ->setAllowedTypes('header_class', ['null', 'string'])
      ->setAllowedTypes('header_attr', 'array')
      ->setAllowedTypes('template', ['null', 'string'])
      ->setAllowedTypes('template_vars', 'array')
      ->setAllowedTypes('visible', 'bool');
  }

  /**
   * @return string
   */
  public function getName(): string
  {
    return $this->name;
  }

  /**
   * @return string
   */
  public function getWidget(): string
  {
    return $this->widget;
  }

  /**
   * @return array<string, mixed>
   */
  public function getOptions(): array
  {
    return $this->options;
  }

  /**
   * @param string $name
   *
   * @return mixed
   */
  public function getOption(string $name): mixed
  {
    if (!\array_key_exists($name, $this->options))
    {
      throw new \InvalidArgumentException(\sprintf('The column "%s" has no option "%s".', $this->name, $name));
    }

    return $this->options[$name];
  }

  /**
   * @return bool
   */
  public function isVisible(): bool
  {
    return $this->options['visible'];
  }

  /**
   * Value of the item for this column: the getter when given, the property path otherwise (null when the
   * property cannot be read), then the format callable.
   *
   * @param object|array<array-key, mixed> $item
   * @param PropertyAccessorInterface      $propertyAccessor
   *
   * @return mixed
   */
  public function resolveValue(object|array $item, PropertyAccessorInterface $propertyAccessor): mixed
  {
    if (null !== $this->options['getter'])
    {
      $value = ($this->options['getter'])($item);
    }
    else
    {
      $path = $this->options['property_path'] ?? $this->name;
      if (\is_array($item) && !str_starts_with($path, '['))
      {
        $path = "[{$path}]";
      }
      $value = $propertyAccessor->isReadable($item, $path) ? $propertyAccessor->getValue($item, $path) : null;
    }
    if (null !== $this->options['format'])
    {
      $value = ($this->options['format'])($value, $item);
    }

    return $value;
  }

  /**
   * Attributes of the cell for the item.
   *
   * @param object|array<array-key, mixed> $item
   *
   * @return array<string, mixed>
   */
  public function resolveAttr(object|array $item): array
  {
    $attr = $this->options['attr'];

    return $attr instanceof \Closure ? $attr($item) : $attr;
  }

  /**
   * Variables of the widget, given to the theme as cell.vars.
   *
   * @param object|array<array-key, mixed> $item
   * @param mixed                          $value  Value resolved by resolveValue()
   * @param string                         $cellId DOM id of the cell, unique on the page
   *
   * @return array<string, mixed>
   */
  public function buildVars(object|array $item, mixed $value, string $cellId): array
  {
    return [];
  }

  /**
   * Value of the cell given to the theme: the resolved value, an enum as its backing value (its name
   * for a pure enum).
   *
   * @param mixed $value
   *
   * @return mixed
   */
  public function viewValue(mixed $value): mixed
  {
    return match (true)
    {
      $value instanceof \BackedEnum => $value->value,
      $value instanceof \UnitEnum => $value->name,
      default => $value,
    };
  }
}
