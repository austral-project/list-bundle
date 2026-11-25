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

namespace Austral\ListBundle\Tests\Pagination;

use Austral\ListBundle\Pagination\Pagination;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PaginationTest extends TestCase
{
  public function testAPage(): void
  {
    $pagination = new Pagination(2, 10, 35);

    self::assertSame(2, $pagination->getPage());
    self::assertSame(10, $pagination->getPerPage());
    self::assertSame(35, $pagination->getTotal());
    self::assertSame(4, $pagination->getNbPages());
    self::assertSame(10, $pagination->getOffset());
    self::assertTrue($pagination->hasPrevious());
    self::assertTrue($pagination->hasNext());
  }

  /**
   * @return iterable<string, array{int, int, int, int, int}>
   */
  public static function pages(): iterable
  {
    yield 'page 0' => [0, 10, 35, 1, 0];
    yield 'negative page' => [-3, 10, 35, 1, 0];
    yield 'after the last page' => [9, 10, 35, 4, 30];
    yield 'last page' => [4, 10, 35, 4, 30];
    yield 'exact pages' => [3, 10, 30, 3, 20];
    yield 'no item' => [2, 10, 0, 1, 0];
  }

  #[DataProvider('pages')]
  public function testTheRequestedPageIsBroughtBackInRange(int $requested, int $perPage, int $total, int $page, int $offset): void
  {
    $pagination = new Pagination($requested, $perPage, $total);

    self::assertSame($page, $pagination->getPage());
    self::assertSame($offset, $pagination->getOffset());
  }

  public function testNoItemIsOnePage(): void
  {
    $pagination = new Pagination(1, 10, 0);

    self::assertSame(1, $pagination->getNbPages());
    self::assertFalse($pagination->hasPrevious());
    self::assertFalse($pagination->hasNext());
  }

  public function testThePerPageIsAtLeastOne(): void
  {
    $this->expectException(\InvalidArgumentException::class);
    new Pagination(1, 0, 10);
  }

  public function testTheTotalIsPositive(): void
  {
    $this->expectException(\InvalidArgumentException::class);
    new Pagination(1, 10, -1);
  }

  public function testTheView(): void
  {
    $view = new Pagination(2, 10, 25, static fn (int $page): string => "?page={$page}")->buildView();

    self::assertSame([
      'page' => 2,
      'per_page' => 10,
      'total' => 25,
      'nb_pages' => 3,
      'first_url' => '?page=1',
      'previous_url' => '?page=1',
      'next_url' => '?page=3',
      'last_url' => '?page=3',
      'pages' => [
        ['number' => 1, 'url' => '?page=1', 'current' => false],
        ['number' => 2, 'url' => '?page=2', 'current' => true],
        ['number' => 3, 'url' => '?page=3', 'current' => false],
      ],
    ], $view);
  }

  public function testTheViewWithoutUrl(): void
  {
    $view = new Pagination(1, 10, 25)->buildView();

    self::assertNull($view['first_url']);
    self::assertNull($view['previous_url']);
    self::assertNull($view['next_url']);
    self::assertNull($view['pages'][1]['url']);
  }

  public function testTheViewOfTheFirstAndLastPages(): void
  {
    $url = static fn (int $page): string => "?page={$page}";

    $first = new Pagination(1, 10, 25, $url)->buildView();
    self::assertNull($first['first_url']);
    self::assertNull($first['previous_url']);
    self::assertSame('?page=2', $first['next_url']);

    $last = new Pagination(3, 10, 25, $url)->buildView();
    self::assertSame('?page=2', $last['previous_url']);
    self::assertNull($last['next_url']);
    self::assertNull($last['last_url']);
  }
}
