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

namespace Austral\ListBundle\Tests\Column;

namespace Austral\ListBundle\Tests\DependencyInjection;

use Austral\ListBundle\DependencyInjection\AustralListExtension;
use Austral\ListBundle\Mapper\ListMapperFactory;
use Austral\ListBundle\View\ListViewBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyAccessor;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

/**
 * The services are defined explicitly: a missing or misnamed argument only shows up when the container
 * is compiled or the service is created. This test loads the extension, compiles the container and
 * creates every service of the bundle.
 */
final class ContainerTest extends TestCase
{
  /**
   * Public aliases: the supported way to get a service from the container.
   */
  private const array PUBLIC_ALIASES = [
    'austral.list.mapper_factory' => ListMapperFactory::class,
    'austral.list.view_builder' => ListViewBuilder::class,
  ];

  /**
   * @return iterable<string, array{class-string}>
   */
  public static function serviceIds(): iterable
  {
    foreach (self::bundleServices() as $class)
    {
      yield $class => [$class];
    }
  }

  /**
   * @param class-string $class
   */
  #[DataProvider('serviceIds')]
  public function testEveryServiceCanBeCreated(string $class): void
  {
    self::assertInstanceOf($class, self::compiledContainer()->get($class));
  }

  public function testTheBundleDefinesNoOtherService(): void
  {
    $ids = [];
    foreach (self::loadExtension()->getDefinitions() as $id => $definition)
    {
      if (str_starts_with($id, 'Austral\\ListBundle\\'))
      {
        $ids[] = $id;
      }
    }
    sort($ids);

    $expected = self::bundleServices();
    sort($expected);

    self::assertSame($expected, $ids);
  }

  public function testOnlyTheDocumentedAliasesArePublic(): void
  {
    $container = self::loadExtension();

    foreach ($container->getDefinitions() as $id => $definition)
    {
      if (str_starts_with($id, 'Austral\\ListBundle\\'))
      {
        self::assertFalse($definition->isPublic(), \sprintf('The service "%s" must be private.', $id));
        self::assertFalse($definition->isAutowired(), \sprintf('The service "%s" must not be autowired.', $id));
        self::assertFalse($definition->isAutoconfigured(), \sprintf('The service "%s" must not be autoconfigured.', $id));
      }
    }

    $aliases = [];
    foreach ($container->getAliases() as $id => $alias)
    {
      if (str_starts_with($id, 'austral.list'))
      {
        $aliases[$id] = (string) $alias;
        self::assertTrue($alias->isPublic(), \sprintf('The alias "%s" must be public.', $id));
      }
    }
    ksort($aliases);

    self::assertSame(self::PUBLIC_ALIASES, $aliases);
  }

  public function testTheViewBuilderUsesThePropertyAccessorOfTheApplication(): void
  {
    $builder = self::compiledContainer()->get(ListViewBuilder::class);

    self::assertInstanceOf(PropertyAccessor::class, new \ReflectionProperty(ListViewBuilder::class, 'propertyAccessor')->getValue($builder));
    self::assertInstanceOf(EventDispatcher::class, new \ReflectionProperty(ListViewBuilder::class, 'dispatcher')->getValue($builder));
  }

  /**
   * The property accessor is optional: without it, the view builder creates one.
   */
  public function testWithoutPropertyAccessor(): void
  {
    $container = self::loadExtension(false);
    self::makePublic($container);
    $container->compile();

    $builder = $container->get(ListViewBuilder::class);
    self::assertInstanceOf(ListViewBuilder::class, $builder);
    self::assertInstanceOf(PropertyAccessorInterface::class, new \ReflectionProperty(ListViewBuilder::class, 'propertyAccessor')->getValue($builder));
  }

  /**
   * @return list<class-string>
   */
  private static function bundleServices(): array
  {
    return [
      ListMapperFactory::class,
      ListViewBuilder::class,
    ];
  }

  /**
   * The services that the bundle needs from the application are added as minimal definitions.
   *
   * @param bool $optional Also add the property accessor
   *
   * @return ContainerBuilder
   */
  private static function loadExtension(bool $optional = true): ContainerBuilder
  {
    $container = new ContainerBuilder();
    $container->setDefinition('event_dispatcher', new Definition(EventDispatcher::class));
    if ($optional)
    {
      $container->setDefinition('property_accessor', new Definition(PropertyAccessor::class)->setFactory([PropertyAccess::class, 'createPropertyAccessor']));
    }
    new AustralListExtension()->load([], $container);

    return $container;
  }

  /**
   * @return ContainerBuilder
   */
  private static function compiledContainer(): ContainerBuilder
  {
    $container = self::loadExtension();
    self::makePublic($container);
    $container->compile();

    return $container;
  }

  /**
   * @param ContainerBuilder $container
   *
   * @return void
   */
  private static function makePublic(ContainerBuilder $container): void
  {
    foreach ($container->getDefinitions() as $id => $definition)
    {
      if (str_starts_with($id, 'Austral\\ListBundle\\'))
      {
        $definition->setPublic(true);
      }
    }
  }
}
