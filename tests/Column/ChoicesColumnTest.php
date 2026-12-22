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

use Austral\ListBundle\Column\ChoicesColumn;
use Austral\ListBundle\Tests\Fixtures\Article;
use Austral\ListBundle\Tests\Fixtures\ArticleStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;

final class ChoicesColumnTest extends TestCase
{
  public function testTheChoicesAreNormalized(): void
  {
    $column = new ChoicesColumn('status', ['choices' => [
      'draft' => 'choices.status.draft',
      'published' => ['label' => 'choices.status.published', 'picto' => 'austral-picto-check', 'style' => '--color:green'],
    ]]);

    self::assertSame('choices', $column->getWidget());
    self::assertSame([
      'draft' => ['label' => 'choices.status.draft', 'picto' => null, 'class' => null, 'style' => null, 'status' => null, 'confirm' => false],
      'published' => ['label' => 'choices.status.published', 'picto' => 'austral-picto-check', 'class' => null, 'style' => '--color:green', 'status' => null, 'confirm' => false],
    ], $column->getOption('choices'));
  }

  public function testTheChoicesAreRequired(): void
  {
    $this->expectException(MissingOptionsException::class);
    new ChoicesColumn('status');
  }

  public function testAChoiceWithoutLabel(): void
  {
    $this->expectException(InvalidOptionsException::class);
    $this->expectExceptionMessage('The choice "draft" must be a label or an array with a "label" key.');
    new ChoicesColumn('status', ['choices' => ['draft' => ['picto' => 'x']]]);
  }

  public function testAChoiceWithAnUnknownKey(): void
  {
    $this->expectException(InvalidOptionsException::class);
    $this->expectExceptionMessage('Unknown keys "entitled" in the choice "draft"');
    new ChoicesColumn('status', ['choices' => ['draft' => ['label' => 'a', 'entitled' => 'b']]]);
  }

  public function testTheStatusAndTheConfirmationOfAChoice(): void
  {
    $column = new ChoicesColumn('status', [
      'choices' => [
        'draft' => ['label' => 'Draft', 'status' => 'warning'],
        'published' => ['label' => 'Published', 'status' => 'success'],
        'unpublished' => ['label' => 'Unpublished', 'status' => 'neutral', 'confirm' => true],
      ],
      'url' => static fn (Article $article, string $value): string => "/articles/{$article->id}/status/{$value}",
    ]);

    $vars = $column->buildVars(new Article(4), ArticleStatus::Draft, 'list-status-4');

    self::assertSame(['warning', 'success', 'neutral'], array_column($vars['choices'], 'status'));
    self::assertSame([false, false, true], array_column($vars['choices'], 'confirm'));
  }

  public function testAnUnknownStatusIsRefused(): void
  {
    $this->expectException(InvalidOptionsException::class);
    $this->expectExceptionMessage('The status of the choice "draft" must be null or one of "success", "warning", "error", "info", "neutral".');
    new ChoicesColumn('status', ['choices' => ['draft' => ['label' => 'Draft', 'status' => 'danger']]]);
  }

  public function testAConfirmationThatIsNotABooleanIsRefused(): void
  {
    $this->expectException(InvalidOptionsException::class);
    $this->expectExceptionMessage('The key "confirm" of the choice "draft" must be a boolean.');
    new ChoicesColumn('status', ['choices' => ['draft' => ['label' => 'Draft', 'confirm' => 'yes']]]);
  }

  public function testTheVarsWithAnUrl(): void
  {
    $column = new ChoicesColumn('status', [
      'choices' => ['draft' => 'Draft', 'published' => 'Published'],
      'url' => static fn (Article $article, string $value): string => "/articles/{$article->id}/status/{$value}",
    ]);

    $vars = $column->buildVars(new Article(4), ArticleStatus::Published, 'list-status-4');

    self::assertSame('published', $vars['current']);
    self::assertSame('Published', $vars['current_label']);
    self::assertTrue($vars['granted']);
    self::assertSame('list-status-4', $vars['reload']);
    self::assertSame([
      ['label' => 'Draft', 'picto' => null, 'class' => null, 'style' => null, 'status' => null, 'confirm' => false, 'value' => 'draft', 'current' => false, 'url' => '/articles/4/status/draft'],
      ['label' => 'Published', 'picto' => null, 'class' => null, 'style' => null, 'status' => null, 'confirm' => false, 'value' => 'published', 'current' => true, 'url' => '/articles/4/status/published'],
    ], $vars['choices']);
  }

  public function testNoUrlWhenNotGranted(): void
  {
    $column = new ChoicesColumn('status', [
      'choices' => ['draft' => 'Draft'],
      'url' => static fn (): string => '/change',
      'granted' => static fn (Article $article): bool => 1 === $article->id,
    ]);

    self::assertSame('/change', $column->buildVars(new Article(1), 'draft', 'id')['choices'][0]['url']);
    $vars = $column->buildVars(new Article(2), 'draft', 'id');
    self::assertFalse($vars['granted']);
    self::assertNull($vars['choices'][0]['url']);
  }

  public function testAnUnknownCurrentValue(): void
  {
    $vars = new ChoicesColumn('status', ['choices' => ['draft' => 'Draft']])->buildVars(new Article(1), 'archived', 'id');

    self::assertSame('archived', $vars['current']);
    self::assertNull($vars['current_label']);
    self::assertNull(new ChoicesColumn('status', ['choices' => ['draft' => 'Draft']])->buildVars(new Article(1), null, 'id')['current_label']);
  }

  public function testIntegerKeys(): void
  {
    $vars = new ChoicesColumn('level', ['choices' => [0 => 'Low', 1 => 'High']])->buildVars(new Article(1), true, 'id');

    self::assertSame('1', $vars['current']);
    self::assertSame('High', $vars['current_label']);
    self::assertSame(['0', '1'], array_column($vars['choices'], 'value'));
  }

  /**
   * @return iterable<string, array{mixed, ?string}>
   */
  public static function choiceKeys(): iterable
  {
    yield 'null' => [null, null];
    yield 'enum' => [ArticleStatus::Draft, 'draft'];
    yield 'true' => [true, '1'];
    yield 'false' => [false, '0'];
    yield 'int' => [3, '3'];
    yield 'string' => ['a', 'a'];
    yield 'array' => [['a'], null];
  }

  #[DataProvider('choiceKeys')]
  public function testChoiceKey(mixed $value, ?string $expected): void
  {
    self::assertSame($expected, ChoicesColumn::choiceKey($value));
  }
}
