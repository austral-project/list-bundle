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

namespace Austral\ListBundle\Pagination;

/**
 * Austral Pagination.
 *
 * Page of a list: built from the requested page, the number of items per page and the total number of
 * items. A requested page out of range is brought back to the first or the last page; the offset is
 * computed from the corrected page, so count the items first, then fetch the page.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class Pagination
{
  private readonly int $page;

  private readonly int $nbPages;

  /**
   * @param int                          $page    Requested page, from 1
   * @param int                          $perPage Number of items per page, at least 1
   * @param int                          $total   Total number of items
   * @param (\Closure(int): string)|null $url     URL of a page, null for a pagination without links
   */
  public function __construct(int $page, private readonly int $perPage, private readonly int $total, private readonly ?\Closure $url = null)
  {
    if ($perPage < 1)
    {
      throw new \InvalidArgumentException(\sprintf('The number of items per page must be at least 1, %d given.', $perPage));
    }
    if ($total < 0)
    {
      throw new \InvalidArgumentException(\sprintf('The total number of items cannot be negative, %d given.', $total));
    }
    $this->nbPages = max(1, (int) ceil($total / $perPage));
    $this->page = min(max(1, $page), $this->nbPages);
  }

  /**
   * @return int
   */
  public function getPage(): int
  {
    return $this->page;
  }

  /**
   * @return int
   */
  public function getPerPage(): int
  {
    return $this->perPage;
  }

  /**
   * @return int
   */
  public function getTotal(): int
  {
    return $this->total;
  }

  /**
   * @return int At least 1, even without items
   */
  public function getNbPages(): int
  {
    return $this->nbPages;
  }

  /**
   * @return int Index of the first item of the page, from 0
   */
  public function getOffset(): int
  {
    return ($this->page - 1) * $this->perPage;
  }

  /**
   * @return bool
   */
  public function hasPrevious(): bool
  {
    return $this->page > 1;
  }

  /**
   * @return bool
   */
  public function hasNext(): bool
  {
    return $this->page < $this->nbPages;
  }

  /**
   * @param int $page
   *
   * @return string|null
   */
  public function url(int $page): ?string
  {
    return null !== $this->url ? ($this->url)($page) : null;
  }

  /**
   * View of the pagination for the theme.
   *
   * @return array<string, mixed>
   */
  public function buildView(): array
  {
    $pages = [];
    for ($page = 1; $page <= $this->nbPages; ++$page)
    {
      $pages[] = ['number' => $page, 'url' => $this->url($page), 'current' => $page === $this->page];
    }

    return [
      'page' => $this->page,
      'per_page' => $this->perPage,
      'total' => $this->total,
      'nb_pages' => $this->nbPages,
      'first_url' => $this->hasPrevious() ? $this->url(1) : null,
      'previous_url' => $this->hasPrevious() ? $this->url($this->page - 1) : null,
      'next_url' => $this->hasNext() ? $this->url($this->page + 1) : null,
      'last_url' => $this->hasNext() ? $this->url($this->nbPages) : null,
      'pages' => $pages,
    ];
  }
}
