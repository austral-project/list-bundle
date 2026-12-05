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

namespace Austral\ListBundle\Tests\Column;

use Austral\ListBundle\Column\SwitchColumn;
use Austral\ListBundle\Tests\Fixtures\Article;
use PHPUnit\Framework\TestCase;
use Symfony\Component\OptionsResolver\Exception\UndefinedOptionsException;

final class SwitchColumnTest extends TestCase
{
  public function testTheDefaults(): void
  {
    $vars = new SwitchColumn('enabled')->buildVars(new Article(1), true, 'cell');

    self::assertTrue($vars['checked']);
    self::assertSame(1, $vars['on_value']);
    self::assertSame(0, $vars['off_value']);
    self::assertNull($vars['on_url']);
    self::assertNull($vars['off_url']);
    self::assertTrue($vars['granted']);
    self::assertFalse($vars['show_label']);
    self::assertSame('switch.value.1', $vars['on_label']);
    self::assertSame('switch.value.0', $vars['off_label']);
    self::assertNull($vars['style']);
    self::assertSame('cell', $vars['reload']);
    self::assertSame(['on' => null, 'off' => null], $vars['pictos']);
  }

  public function testCheckedOrNot(): void
  {
    $column = new SwitchColumn('enabled');

    self::assertTrue($column->buildVars(new Article(1), 1, 'c')['checked']);
    self::assertTrue($column->buildVars(new Article(1), '1', 'c')['checked']);
    self::assertFalse($column->buildVars(new Article(1), false, 'c')['checked']);
    self::assertFalse($column->buildVars(new Article(1), 0, 'c')['checked']);
    self::assertFalse($column->buildVars(new Article(1), null, 'c')['checked']);
  }

  public function testCustomValues(): void
  {
    $column = new SwitchColumn('status', ['on_value' => 'published', 'off_value' => 'draft']);

    self::assertTrue($column->buildVars(new Article(1), 'published', 'c')['checked']);
    self::assertFalse($column->buildVars(new Article(1), 'draft', 'c')['checked']);
    self::assertSame('switch.value.published', $column->getOption('on_label'));
  }

  public function testTheUrlOfEachValue(): void
  {
    $column = new SwitchColumn('enabled', [
      'url' => static fn (Article $article, int $value): string => "/articles/{$article->id}/enabled/{$value}",
    ]);

    $vars = $column->buildVars(new Article(5), true, 'c');

    self::assertSame('/articles/5/enabled/1', $vars['on_url']);
    self::assertSame('/articles/5/enabled/0', $vars['off_url']);
  }

  public function testNoUrlWhenNotGranted(): void
  {
    $vars = new SwitchColumn('enabled', ['url' => static fn (): string => '/change', 'granted' => false])->buildVars(new Article(5), true, 'c');

    self::assertFalse($vars['granted']);
    self::assertNull($vars['on_url']);
    self::assertNull($vars['off_url']);
  }

  public function testTheColors(): void
  {
    $column = new SwitchColumn('enabled', [
      'button_colors' => ['on' => '#0f0'],
      'background_colors' => ['off' => '#eee'],
    ]);

    self::assertSame('--form-toggle-indicator-color-checked: #0f0; --form-toggle-background-color: #eee;', $column->buildVars(new Article(1), true, 'c')['style']);
  }

  public function testAnUnknownColorKey(): void
  {
    $this->expectException(UndefinedOptionsException::class);
    new SwitchColumn('enabled', ['button_colors' => ['enabled' => '#0f0']]);
  }
}
