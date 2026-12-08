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

namespace Austral\ListBundle\Tests\Action;

use Austral\ListBundle\Action\Action;
use Austral\ListBundle\Action\ActionGroup;
use Austral\ListBundle\Tests\Fixtures\Article;
use PHPUnit\Framework\TestCase;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;

final class ActionTest extends TestCase
{
  public function testTheView(): void
  {
    $view = new Action('create', ['url' => '/create', 'picto' => 'austral-picto-plus', 'class' => 'primary'])->buildView();

    self::assertSame([
      'name' => 'create',
      'widget' => 'action',
      'label' => 'actions.create',
      'label_parameters' => [],
      'translation_domain' => null,
      'url' => '/create',
      'tag' => 'a',
      'picto' => 'austral-picto-plus',
      'class' => 'primary',
      'theme' => null,
      'color' => null,
      'is_internal' => true,
      'target' => null,
      'attr' => [],
      'actions' => [],
    ], $view);
  }

  public function testTheThemeAndTheColorOfTheButton(): void
  {
    $view = new Action('export', ['url' => '/export', 'theme' => 'outline', 'color' => 'tertiary'])->buildView();

    self::assertSame('outline', $view['theme'] ?? null);
    self::assertSame('tertiary', $view['color'] ?? null);
  }

  public function testAnExternalLinkInANewTab(): void
  {
    $view = new Action('website', ['url' => 'https://austral.dev', 'is_internal' => false, 'target' => '_blank'])->buildView();

    self::assertFalse($view['is_internal'] ?? null);
    self::assertSame('_blank', $view['target'] ?? null);
  }

  public function testIsInternalIsABoolean(): void
  {
    $this->expectException(InvalidOptionsException::class);
    new Action('website', ['is_internal' => 'no']);
  }

  public function testTheThemeIsAString(): void
  {
    $this->expectException(InvalidOptionsException::class);
    new Action('export', ['theme' => true]);
  }

  public function testTheUrlAndTheAttributesOfAnItem(): void
  {
    $action = new Action('delete', [
      'url' => static fn (Article $article): string => "/articles/{$article->id}/delete",
      'attr' => static fn (Article $article): array => ['data-remove-element' => "#row-{$article->id}"],
    ]);

    $view = $action->buildView(new Article(9));

    self::assertSame('/articles/9/delete', $view['url']);
    self::assertSame(['data-remove-element' => '#row-9'], $view['attr']);
  }

  public function testDataUrlRendersAButton(): void
  {
    $view = new Action('refresh', ['url' => '/refresh', 'data_url' => true, 'keyboard_shortcut' => 'r', 'attr' => ['data-a' => 'b']])->buildView();

    self::assertSame('button', $view['tag']);
    self::assertSame(['data-a' => 'b', 'data-url' => '/refresh', 'data-keyboard-shortcut' => 'r'], $view['attr']);
  }

  public function testWithoutUrl(): void
  {
    self::assertSame('button', new Action('noop')->buildView()['tag']);
  }

  public function testNotGranted(): void
  {
    $action = new Action('edit', ['granted' => static fn (?Article $article): bool => null !== $article && $article->id > 1]);

    self::assertNull($action->buildView());
    self::assertNull($action->buildView(new Article(1)));
    self::assertNotNull($action->buildView(new Article(2)));
    self::assertNull(new Action('edit', ['granted' => false])->buildView());
  }

  public function testAStringIsNeverCalledAsAFunction(): void
  {
    self::assertSame('date', new Action('a', ['url' => 'date'])->buildView()['url']);
    $this->expectException(InvalidOptionsException::class);
    new Action('a', ['granted' => 'is_object']);
  }

  public function testAGroup(): void
  {
    $group = new ActionGroup('more', ['picto' => 'dots'])
      ->add(new Action('edit', ['url' => '/edit']))
      ->add(new Action('delete', ['url' => '/delete', 'granted' => false]));

    self::assertSame(['edit', 'delete'], array_keys($group->getActions()));
    $view = $group->buildView(new Article(1));
    self::assertSame('group', $view['widget']);
    self::assertSame('button', $view['tag']);
    self::assertSame(['edit'], array_column($view['actions'], 'name'));
  }

  public function testAnEmptyGroupIsHidden(): void
  {
    self::assertNull(new ActionGroup('more')->add(new Action('delete', ['granted' => false]))->buildView());
    self::assertNull(new ActionGroup('more', ['granted' => false])->add(new Action('edit'))->buildView());
    self::assertNotNull(new ActionGroup('more', ['url' => '/more'])->buildView());
  }
}
