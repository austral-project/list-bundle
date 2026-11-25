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

use Austral\ListBundle\Column\Column;
use Austral\ListBundle\Column\DateColumn;
use Austral\ListBundle\Column\ImageColumn;
use Austral\ListBundle\Column\TemplateColumn;
use Austral\ListBundle\Column\ValueColumn;
use Austral\ListBundle\Tests\Fixtures\Article;
use Austral\ListBundle\Tests\Fixtures\ArticleStatus;
use PHPUnit\Framework\TestCase;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;
use Symfony\Component\OptionsResolver\Exception\UndefinedOptionsException;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

final class ColumnTest extends TestCase
{
  private PropertyAccessorInterface $accessor;

  protected function setUp(): void
  {
    $this->accessor = PropertyAccess::createPropertyAccessor();
  }

  public function testDefaults(): void
  {
    $column = new ValueColumn('title');

    self::assertSame('title', $column->getName());
    self::assertSame('value', $column->getWidget());
    self::assertSame('fields.title.entitled', $column->getOption('label'));
    self::assertTrue($column->isVisible());
    self::assertNull($column->getOption('align'));
  }

  public function testTheValueIsReadFromThePropertyPath(): void
  {
    $article = new Article(1, 'Hello');

    self::assertSame('Hello', new ValueColumn('title')->resolveValue($article, $this->accessor));
    self::assertSame('Hello', new ValueColumn('name', ['property_path' => 'title'])->resolveValue($article, $this->accessor));
  }

  public function testAnUnreadablePropertyGivesNull(): void
  {
    self::assertNull(new ValueColumn('unknown')->resolveValue(new Article(1), $this->accessor));
  }

  public function testArrayItems(): void
  {
    self::assertSame('Hello', new ValueColumn('title')->resolveValue(['title' => 'Hello'], $this->accessor));
    self::assertNull(new ValueColumn('unknown')->resolveValue(['title' => 'Hello'], $this->accessor));
    self::assertSame('b', new ValueColumn('x', ['property_path' => '[a][b]'])->resolveValue(['a' => ['b' => 'b']], $this->accessor));
  }

  public function testTheGetterAndTheFormat(): void
  {
    $column = new ValueColumn('title', [
      'getter' => static fn (Article $article): string => strtoupper($article->title),
      'format' => static fn (string $value, Article $article): string => "{$value}#{$article->id}",
    ]);

    self::assertSame('HELLO#3', $column->resolveValue(new Article(3, 'hello'), $this->accessor));
  }

  public function testAnEnumIsDisplayedByItsValue(): void
  {
    $column = new ValueColumn('status');

    self::assertSame('published', $column->viewValue(ArticleStatus::Published));
    self::assertSame('a', $column->viewValue('a'));
    self::assertNull($column->viewValue(null));
  }

  public function testTheAttributes(): void
  {
    self::assertSame(['data-a' => 'b'], new ValueColumn('title', ['attr' => ['data-a' => 'b']])->resolveAttr(new Article(1)));
    $column = new ValueColumn('title', ['attr' => static fn (Article $article): array => ['data-id' => $article->id]]);
    self::assertSame(['data-id' => 7], $column->resolveAttr(new Article(7)));
  }

  public function testAStringIsNeverCalledAsAFunction(): void
  {
    $this->expectException(InvalidOptionsException::class);
    new ValueColumn('title', ['attr' => 'trim']);
  }

  public function testTheAlignIsChecked(): void
  {
    self::assertSame(Column::ALIGN_RIGHT, new ValueColumn('a', ['align' => 'right'])->getOption('align'));
    $this->expectException(InvalidOptionsException::class);
    new ValueColumn('a', ['align' => 'col--align-right']);
  }

  public function testTheLabelCannotBeTrue(): void
  {
    self::assertFalse(new ValueColumn('a', ['label' => false])->getOption('label'));
    $this->expectException(InvalidOptionsException::class);
    new ValueColumn('a', ['label' => true]);
  }

  public function testAnUnknownOptionIsAnError(): void
  {
    $this->expectException(UndefinedOptionsException::class);
    new ValueColumn('a', ['language' => true]);
  }

  public function testGetOptionOfAnUnknownOption(): void
  {
    $this->expectException(\InvalidArgumentException::class);
    new ValueColumn('a')->getOption('unknown');
  }

  public function testDateColumn(): void
  {
    $date = new \DateTimeImmutable('2026-11-25 14:30:00', new \DateTimeZone('UTC'));
    $column = new DateColumn('createdAt', ['date_format' => 'd/m/Y']);

    self::assertSame('date', $column->getWidget());
    self::assertSame('25/11/2026', $column->viewValue($date));
    self::assertSame(['datetime' => '2026-11-25T14:30:00+00:00'], $column->buildVars(new Article(1), $date, 'id'));
    self::assertSame('2026-11-25', new DateColumn('createdAt')->viewValue($date));
    self::assertNull($column->viewValue(null));
    self::assertSame(['datetime' => null], $column->buildVars(new Article(1), null, 'id'));
  }

  public function testImageColumn(): void
  {
    $column = new ImageColumn('image', [
      'alt' => static fn (Article $article): string => $article->title,
      'width' => 200,
      'default_template' => 'no-image.html.twig',
    ]);

    self::assertSame('image', $column->getWidget());
    self::assertSame(
      ['src' => '/a.jpg', 'alt' => 'Hello', 'width' => 200, 'height' => null, 'default_template' => 'no-image.html.twig'],
      $column->buildVars(new Article(1, 'Hello'), '/a.jpg', 'id')
    );
    self::assertNull($column->buildVars(new Article(1), '', 'id')['src']);
    self::assertSame('', new ImageColumn('image')->buildVars(new Article(1), null, 'id')['alt']);
  }

  public function testTemplateColumn(): void
  {
    $column = new TemplateColumn('title', ['template' => 'title.html.twig', 'template_vars' => ['level' => 2]]);

    self::assertSame('template', $column->getWidget());
    self::assertSame('title.html.twig', $column->getOption('template'));
    self::assertSame(['level' => 2], $column->getOption('template_vars'));
  }

  public function testTemplateColumnRequiresATemplate(): void
  {
    $this->expectException(MissingOptionsException::class);
    new TemplateColumn('title');
  }
}
