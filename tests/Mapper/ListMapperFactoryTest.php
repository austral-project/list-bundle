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

namespace Austral\ListBundle\Tests\Mapper;

use Austral\ListBundle\Column\ValueColumn;
use Austral\ListBundle\Event\ListEvents;
use Austral\ListBundle\Event\ListMapperEvent;
use Austral\ListBundle\Mapper\ListMapper;
use Austral\ListBundle\Mapper\ListMapperFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcher;

final class ListMapperFactoryTest extends TestCase
{
  public function testTheEventsSurroundTheConfiguration(): void
  {
    $calls = [];
    $dispatcher = new EventDispatcher();
    $dispatcher->addListener(ListEvents::CONFIGURE_BEFORE, static function (ListMapperEvent $event) use (&$calls): void {
      $calls[] = 'before:'.implode(',', array_keys($event->getMapper()->getColumns()));
      $event->getMapper()->add(new ValueColumn('id'));
    });
    $dispatcher->addListener(ListEvents::CONFIGURE_AFTER, static function (ListMapperEvent $event) use (&$calls): void {
      $calls[] = 'after:'.implode(',', array_keys($event->getMapper()->getColumns()));
    });

    $mapper = new ListMapperFactory($dispatcher)->create('articles', ['layout' => 'list'], static function (ListMapper $mapper) use (&$calls): void {
      $calls[] = 'configure';
      $mapper->add(new ValueColumn('title'));
    });

    self::assertSame(['before:', 'configure', 'after:id,title'], $calls);
    self::assertSame('articles', $mapper->getName());
    self::assertSame('list', $mapper->getLayout());
  }

  public function testWithoutConfigure(): void
  {
    $dispatched = [];
    $dispatcher = new EventDispatcher();
    foreach ([ListEvents::CONFIGURE_BEFORE, ListEvents::CONFIGURE_AFTER] as $eventName)
    {
      $dispatcher->addListener($eventName, static function () use (&$dispatched, $eventName): void {
        $dispatched[] = $eventName;
      });
    }

    $mapper = new ListMapperFactory($dispatcher)->create('articles');

    self::assertSame([ListEvents::CONFIGURE_BEFORE, ListEvents::CONFIGURE_AFTER], $dispatched);
    self::assertSame([], $mapper->getColumns());
  }
}
