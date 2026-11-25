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

namespace Austral\ListBundle\Tests\Fixtures;

final class Article
{
  /**
   * @var list<Article>
   */
  public array $children = [];

  public function __construct(
    public int|string $id,
    public string $title = '',
    public ?ArticleStatus $status = null,
    public bool $enabled = false,
    public ?\DateTimeImmutable $createdAt = null,
    public ?string $image = null,
  ) {
  }

  public function addChild(Article $child): self
  {
    $this->children[] = $child;

    return $this;
  }
}
