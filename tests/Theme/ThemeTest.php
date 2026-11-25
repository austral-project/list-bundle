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

namespace Austral\ListBundle\Tests\Theme;

use Austral\ListBundle\Action\Action;
use Austral\ListBundle\Action\ActionGroup;
use Austral\ListBundle\Column\ChoicesColumn;
use Austral\ListBundle\Column\DateColumn;
use Austral\ListBundle\Column\ImageColumn;
use Austral\ListBundle\Column\SwitchColumn;
use Austral\ListBundle\Column\TemplateColumn;
use Austral\ListBundle\Column\ValueColumn;
use Austral\ListBundle\Mapper\ListMapper;
use Austral\ListBundle\Pagination\Pagination;
use Austral\ListBundle\Tests\Fixtures\Article;
use Austral\ListBundle\Tests\Fixtures\ArticleStatus;
use Austral\ListBundle\View\ListViewBuilder;
use PHPUnit\Framework\TestCase;
use Symfony\Bridge\Twig\Extension\TranslationExtension;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

/**
 * The theme rendered with Twig: the view contract from end to end.
 */
final class ThemeTest extends TestCase
{
  public function testTheTableLayout(): void
  {
    $mapper = new ListMapper('articles', ['row_url' => static fn (Article $article): string => "/edit/{$article->id}"])
      ->add(new ValueColumn('title', ['size' => 'col--6', 'align' => 'right', 'class' => 'strong', 'header_attr' => ['scope' => 'col']]))
      ->add(new DateColumn('createdAt', ['date_format' => 'd/m/Y', 'label' => false]))
      ->addRowAction(new Action('edit', ['url' => static fn (Article $article): string => "/edit/{$article->id}", 'picto' => 'austral-picto-edit']))
      ->addAction(new Action('create', ['url' => '/create']));

    $xpath = $this->render($mapper, [new Article(1, 'Hello', createdAt: new \DateTimeImmutable('2026-11-25'))]);

    self::assertSame('austral-list austral-list--table', $this->attribute($xpath, '//div[@id="articles"]', 'class'));
    self::assertSame('/create', $this->attribute($xpath, '//div[@class="austral-list-toolbar"]//a', 'href'));
    self::assertSame('fields.title.entitled', $xpath->evaluate('string(//thead/tr/th[1])'));
    self::assertSame('austral-list-header austral-list-header--title col--6 col--align-right', $this->attribute($xpath, '//thead/tr/th[1]', 'class'));
    self::assertSame('col', $this->attribute($xpath, '//thead/tr/th[1]', 'scope'));
    self::assertSame('', $xpath->evaluate('string(//thead/tr/th[2])'));
    self::assertSame('austral-list-actions', $this->attribute($xpath, '//thead/tr/th[3]', 'class'));

    $row = '//tbody/tr[@id="articles-row-1"]';
    self::assertSame('austral-list-row austral-list-row--depth-0 has-link', $this->attribute($xpath, $row, 'class'));
    self::assertSame('/edit/1', $this->attribute($xpath, $row, 'data-url'));
    self::assertSame('austral-list-cell austral-list-cell--value col--6 col--align-right strong', $this->attribute($xpath, '//td[@id="articles-title-1"]', 'class'));
    self::assertSame('Hello', $xpath->evaluate('string(//td[@id="articles-title-1"])'));
    self::assertSame('25/11/2026', $xpath->evaluate('string(//td[@id="articles-createdAt-1"]/time)'));
    self::assertSame('/edit/1', $this->attribute($xpath, $row.'/td[@class="austral-list-actions"]//a', 'href'));
    self::assertSame('actions.edit', $xpath->evaluate('string('.$row.'/td[@class="austral-list-actions"]//a)'));
    self::assertSame(1, $xpath->query($row.'//a/span[@class="picto austral-picto-edit"][@aria-hidden="true"]')->length);
  }

  public function testTheAttributesAreEscaped(): void
  {
    $mapper = new ListMapper('articles', ['row_attr' => static fn (Article $article): array => [
      'data-title' => $article->title,
      'data-json' => ['a' => 1],
      'hidden' => true,
      'data-none' => null,
      'data-off' => false,
    ]])->add(new ValueColumn('title', ['attr' => static fn (Article $article): array => ['title' => $article->title]]));

    $title = '"><script>alert(1)</script>';
    $html = $this->html($mapper, [new Article(1, $title)]);
    $xpath = $this->xpath($html);

    self::assertStringNotContainsString('<script>', $html);
    self::assertSame(0, $xpath->query('//script')->length);
    self::assertSame($title, $this->attribute($xpath, '//tr[@id="articles-row-1"]', 'data-title'));
    self::assertSame($title, $this->attribute($xpath, '//td[@id="articles-title-1"]', 'title'));
    self::assertSame($title, $xpath->evaluate('string(//td[@id="articles-title-1"])'));
    self::assertSame('{"a":1}', $this->attribute($xpath, '//tr[@id="articles-row-1"]', 'data-json'));
    self::assertSame(1, $xpath->query('//tr[@id="articles-row-1"][@hidden]')->length);
    self::assertSame(0, $xpath->query('//tr[@data-none or @data-off]')->length);
  }

  public function testTheListLayoutWithChildren(): void
  {
    $root = new Article(1, 'Home')->addChild(new Article(2, 'About')->addChild(new Article(3, 'Team')));
    $mapper = new ListMapper('pages', ['layout' => 'list'])
      ->add(new ValueColumn('title'))
      ->children(static fn (Article $article): array => $article->children)
      ->addRowAction(new Action('edit', ['url' => '/edit']));

    $xpath = $this->render($mapper, [$root]);

    self::assertSame(0, $xpath->query('//table')->length);
    self::assertSame('austral-list-row austral-list-row--depth-0 has-children', $this->attribute($xpath, '//ol[@class="austral-list-items"]/li', 'class'));
    self::assertSame('Home', $xpath->evaluate('string(//li[@id="pages-row-1"]/div/div[@id="pages-title-1"])'));
    self::assertSame('About', $xpath->evaluate('string(//li[@id="pages-row-1"]/ol[@class="austral-list-children"]/li[@id="pages-row-2"]/div/div[@id="pages-title-2"])'));
    self::assertSame('austral-list-row austral-list-row--depth-2', $this->attribute($xpath, '//li[@id="pages-row-2"]/ol/li[@id="pages-row-3"]', 'class'));
    self::assertSame(3, $xpath->query('//li/div[@class="austral-list-row-content"]/div[@class="austral-list-actions"]')->length);
  }

  public function testTheTableLayoutWithChildren(): void
  {
    $mapper = new ListMapper('pages')->add(new ValueColumn('title'))->children(static fn (Article $article): array => $article->children);

    $xpath = $this->render($mapper, [new Article(1, 'Home')->addChild(new Article(2, 'About'))]);

    self::assertSame(['pages-row-1', 'pages-row-2'], array_map(static fn (\DOMElement $tr): string => $tr->getAttribute('id'), iterator_to_array($xpath->query('//tbody/tr'))));
    self::assertSame('austral-list-row austral-list-row--depth-1', $this->attribute($xpath, '//tr[@id="pages-row-2"]', 'class'));
  }

  public function testTheEmptyMessage(): void
  {
    $xpath = $this->render(new ListMapper('articles')->add(new ValueColumn('title')), []);

    self::assertSame('list.empty', $xpath->evaluate('string(//p[@class="austral-list-empty"])'));
    self::assertSame(0, $xpath->query('//table')->length);
    self::assertSame(0, $this->render(new ListMapper('articles', ['empty_message' => false]), [])->query('//p')->length);
  }

  public function testTheWidgets(): void
  {
    $mapper = new ListMapper('articles')
      ->add(new TemplateColumn('title', ['template' => 'title.html.twig', 'template_vars' => ['level' => 2]]))
      ->add(new ImageColumn('image', ['alt' => static fn (Article $article): string => $article->title, 'width' => 200, 'default_template' => 'no-image.html.twig']))
      ->add(new ChoicesColumn('status', [
        'choices' => ['draft' => 'Draft', 'published' => ['label' => 'Published', 'picto' => 'austral-picto-check']],
        'url' => static fn (Article $article, string $value): string => "/status/{$article->id}/{$value}",
      ]))
      ->add(new ChoicesColumn('readonly', ['property_path' => 'status', 'choices' => ['draft' => 'Draft', 'published' => 'Published']]))
      ->add(new SwitchColumn('enabled', ['url' => static fn (Article $article, int $value): string => "/enabled/{$article->id}/{$value}", 'button_colors' => ['on' => 'green']]))
      ->add(new SwitchColumn('locked', ['property_path' => 'enabled', 'granted' => false, 'show_label' => true]))
      ->add(new ValueColumn('label', ['getter' => static fn (): string => 'labels.key', 'translate_value' => true]));

    $xpath = $this->render($mapper, [
      new Article(1, 'With image', ArticleStatus::Published, true, image: '/a.jpg'),
      new Article(2, 'Without image', ArticleStatus::Draft, false),
    ]);

    self::assertSame('2', $this->attribute($xpath, '//td[@id="articles-title-1"]/strong[@class="title"]', 'data-level'));
    self::assertSame('With image', $xpath->evaluate('string(//td[@id="articles-title-1"]/strong)'));

    self::assertSame('/a.jpg', $this->attribute($xpath, '//td[@id="articles-image-1"]/img', 'src'));
    self::assertSame('With image', $this->attribute($xpath, '//td[@id="articles-image-1"]/img', 'alt'));
    self::assertSame('200', $this->attribute($xpath, '//td[@id="articles-image-1"]/img', 'width'));
    self::assertSame('Without image', $xpath->evaluate('string(//td[@id="articles-image-2"]/span[@class="no-image"])'));

    self::assertSame('/status/1/draft', $this->attribute($xpath, '//td[@id="articles-status-1"]//li[@class="austral-list-choice"]/a', 'href'));
    self::assertSame('Published', $xpath->evaluate('string(//td[@id="articles-status-1"]//li[@class="austral-list-choice is-current"]/span[@aria-current="true"])'));
    self::assertSame(1, $xpath->query('//td[@id="articles-status-1"]//span[@class="picto austral-picto-check"]')->length);
    self::assertSame('Draft', $xpath->evaluate('string(//td[@id="articles-readonly-2"])'));
    self::assertSame(0, $xpath->query('//td[@id="articles-readonly-2"]//a')->length);

    $switch = '//td[@id="articles-enabled-1"]/a';
    self::assertSame('/enabled/1/0', $this->attribute($xpath, $switch, 'href'));
    self::assertSame('austral-list-switch is-checked', $this->attribute($xpath, $switch, 'class'));
    self::assertSame('true', $this->attribute($xpath, $switch, 'aria-checked'));
    self::assertSame('--switch-button-color-enabled:green;', $this->attribute($xpath, $switch, 'style'));
    self::assertSame('switch.value.1', $xpath->evaluate('string('.$switch.'/span[@class="visually-hidden"])'));
    self::assertSame('/enabled/2/1', $this->attribute($xpath, '//td[@id="articles-enabled-2"]/a', 'href'));
    self::assertSame('false', $this->attribute($xpath, '//td[@id="articles-enabled-2"]/a', 'aria-checked'));

    self::assertSame('true', $this->attribute($xpath, '//td[@id="articles-locked-1"]/span[@role="switch"]', 'aria-disabled'));
    self::assertSame('switch.value.1', $xpath->evaluate('string(//td[@id="articles-locked-1"]/span)'));

    self::assertSame('labels.key', $xpath->evaluate('string(//td[@id="articles-label-1"])'));
  }

  public function testAnActionGroup(): void
  {
    $mapper = new ListMapper('articles')
      ->add(new ValueColumn('title'))
      ->addRowAction(new ActionGroup('more', ['picto' => 'austral-picto-dots'])
        ->add(new Action('duplicate', ['url' => '/duplicate', 'data_url' => true]))
        ->add(new Action('delete', ['url' => '/delete', 'attr' => ['class' => 'danger']])));

    $xpath = $this->render($mapper, [new Article(1)]);

    $group = '//td[@class="austral-list-actions"]/ul/li';
    self::assertSame('austral-list-action austral-list-action--more', $this->attribute($xpath, $group.'/button', 'class'));
    self::assertSame('/duplicate', $this->attribute($xpath, $group.'/ul/li[1]/button', 'data-url'));
    self::assertSame('austral-list-action austral-list-action--delete danger', $this->attribute($xpath, $group.'/ul/li[2]/a', 'class'));
  }

  public function testThePagination(): void
  {
    $mapper = new ListMapper('articles')->add(new ValueColumn('title'));
    $url = static fn (int $page): string => "?page={$page}";

    $xpath = $this->render($mapper, [new Article(1)], new Pagination(2, 1, 3, $url));

    self::assertSame('list.pagination.title', $this->attribute($xpath, '//nav[@class="austral-list-pagination"]', 'aria-label'));
    self::assertSame('?page=1', $this->attribute($xpath, '//nav//a[@rel="prev"]', 'href'));
    self::assertSame('?page=3', $this->attribute($xpath, '//nav//a[@rel="next"]', 'href'));
    self::assertSame('2', $xpath->evaluate('string(//nav//span[@aria-current="page"])'));
    self::assertSame(0, $this->render($mapper, [new Article(1)], new Pagination(1, 10, 3, $url))->query('//nav')->length);
  }

  /**
   * A theme extends the default theme and overrides only the blocks it changes.
   */
  public function testATheme(): void
  {
    $twig = $this->twig();
    $twig->setLoader(new \Twig\Loader\ChainLoader([
      new \Twig\Loader\ArrayLoader(['theme.html.twig' => "{% extends '@AustralList/list/austral_list.html.twig' %}{% block austral_list_cell_value %}<em>{{ cell.value }}</em>{% endblock %}"]),
      $twig->getLoader(),
    ]));
    $view = new ListViewBuilder(new EventDispatcher())->build(new ListMapper('articles')->add(new ValueColumn('title')), [new Article(1, 'Hello')]);

    $xpath = $this->xpath($twig->render('theme.html.twig', ['list' => $view]));

    self::assertSame('Hello', $xpath->evaluate('string(//td[@id="articles-title-1"]/em)'));
  }

  /**
   * @param iterable<mixed> $items
   */
  private function render(ListMapper $mapper, iterable $items, ?Pagination $pagination = null): \DOMXPath
  {
    return $this->xpath($this->html($mapper, $items, $pagination));
  }

  /**
   * @param iterable<mixed> $items
   */
  private function html(ListMapper $mapper, iterable $items, ?Pagination $pagination = null): string
  {
    $view = new ListViewBuilder(new EventDispatcher())->build($mapper, $items, $pagination);

    return $this->twig()->render('@AustralList/list/austral_list.html.twig', ['list' => $view]);
  }

  private function twig(): Environment
  {
    $loader = new FilesystemLoader(__DIR__.'/../Fixtures/templates');
    $loader->addPath(__DIR__.'/../../src/Resources/views', 'AustralList');
    $twig = new Environment($loader, ['strict_variables' => true]);
    $twig->addExtension(new TranslationExtension());

    return $twig;
  }

  private function xpath(string $html): \DOMXPath
  {
    $document = new \DOMDocument();
    $previous = libxml_use_internal_errors(true);
    $document->loadHTML('<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>'.$html.'</body></html>');
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    return new \DOMXPath($document);
  }

  private function attribute(\DOMXPath $xpath, string $query, string $name): string
  {
    $element = $xpath->query($query)->item(0);
    self::assertInstanceOf(\DOMElement::class, $element, "No element for {$query}");

    return $element->getAttribute($name);
  }
}
