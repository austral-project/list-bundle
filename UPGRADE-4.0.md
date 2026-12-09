# Upgrade from 3.1 to 4.0

## Requirements

- PHP 8.4 minimum
- Symfony 7.4
- Doctrine ORM 3

## Update the dependencies

```diff
- "austral/list-bundle": "^3.1"
+ "austral/list-bundle": "^4.0"
```

All `austral/*` packages must be upgraded to `^4.0` at the same time.

## Breaking changes

list-bundle 4.0 only describes a list and builds its view contract. It no longer loads the items, and it no
longer knows sections, titles, filters or modules: admin-bundle handles them (see its UPGRADE-4.0).

### The list mapper is created by a factory

The service `austral.list.mapper` (shared, with a state) is removed.

Before:

```php
$listMapper = $container->get('austral.list.mapper');
```

After:

```php
$listMapper = $container->get('austral.list.mapper_factory')->create('articles', ['translation_domain' => 'austral'], function (ListMapper $mapper): void {
    // columns and actions
});
$view = $container->get('austral.list.view_builder')->build($listMapper, $items, $pagination);
```

### Columns

| 3.1 | 4.0 |
|---|---|
| `Column\Value($fieldname, $entitled, $options)` | `new ValueColumn($name, ['label' => $entitled] + $options)` |
| `Column\Date($fieldname, $entitled, $format)` | `new DateColumn($name, ['label' => $entitled, 'date_format' => $format])` |
| `Column\Image($fieldname, $entitled, $options, $defaultTemplate)` | `new ImageColumn($name, ['default_template' => $defaultTemplate, 'getter' => fn ($item) => $imageUrl])`: the value is the URL of the image |
| `Column\Template($fieldname, $entitled, $templateName)` | `new TemplateColumn($name, ['label' => $entitled, 'template' => $templateName])`, the template gets `item` (was `object`) |
| `Column\Choices($fieldname, $entitled, $choices, $path, $isGranted)` | `new ChoicesColumn($name, ['choices' => $choices, 'url' => fn ($item, $value) => ..., 'granted' => $isGranted])` |
| `Column\SwitchValue($fieldname, $entitled, $heads, $tails, $path, $isGranted)` | `new SwitchColumn($name, ['off_value' => $heads, 'on_value' => $tails, 'url' => fn ($item, $value) => ..., 'granted' => $isGranted])` |
| `Column\Languages` | Removed from list-bundle (admin-bundle) |
| `addColumn($column, $size, $align)` | `add($column)` with the options `size` and `align` |
| option `language` | `translate_value` |
| option `translateParameters` | `label_parameters` |
| option `templatePath` | `template` |
| option `id` | Removed: the cell id is `{list}-{column}-{key}` |
| `getter` closure bound to the column (`$this`) | `getter` called with the item, not bound |
| `withLanguage()`, `getValue()`, `setValue()`, `attrString()` | Removed: a column holds no value, the theme renders the attributes |

Choices: the key `entitled` of a choice is renamed `label`; `styles` is renamed `style`.

Align: `ListMapper::COL_ALIGN_RIGHT` (`col--align-right`) becomes `'align' => 'right'` (still rendered as the
class `col--align-right`). The constants `ListMapper::SIZE_*` are removed: give the class (`'size' => 'col--6'`).

SwitchColumn: `heads` / `tails` become `off_value` / `on_value`, the option `viewEntitled` becomes
`show_label`, `switch-options` becomes the options `title`, `summary`, `pictos`, `button_colors` and
`background_colors` with the keys `on` / `off` (were `enabled` / `disabled`). The colors are given to the
theme as the CSS variables of the toggle of design-bundle, as `SwitchField` of form-bundle: `button_colors` sets
`--form-toggle-indicator-color` (`off`) and `--form-toggle-indicator-color-checked` (`on`), `background_colors`
`--form-toggle-background-color[-checked]` (were `--switch-button-color-enabled`, `--switch-fond-color-disabled`...).

### URLs are closures

Paths with placeholders (`__id__`, `__fieldname__`, `__value__`, `__language__`...) replaced from the getters of
the object are removed, with the `"NONE"` fallback.

Before:

```php
new Column\SwitchValue('isEnabled', null, 0, 1, $module->generateUrl('change'), $module->isGranted('edit'));
```

After:

```php
new SwitchColumn('isEnabled', [
    'url' => fn (Page $page, int $value): string => $module->generateUrl('change', ['id' => $page->getId(), 'fieldname' => 'isEnabled', 'value' => $value]),
    'granted' => $module->isGranted('edit'),
]);
```

### Actions

| 3.1 | 4.0 |
|---|---|
| `Column\Action($keyname, $entitled, $path, $picto, $options)` | `new Action($name, ['label' => $entitled, 'url' => ..., 'picto' => $picto] + $options)` (`Austral\Contracts\Action\Action`) |
| `Column\Actions` | `ActionGroup`, with `add()` |
| `ListMapper::addColumnAction($action)` | `addRowAction($action, $position)` |
| `ListMapper::addAction($action, $position)` | `addAction($action, $position)` (numeric sort) |
| option `data-url` | `data_url` |
| option `keyboard-shortcut` | `keyboard_shortcut` |
| option `translateDomain` | `translation_domain` |
| option `translateParameters` | `label_parameters` |
| row action `edit`: the row becomes a link | `ListMapper::setRowUrl(fn ($item) => ...)` |
| row action `delete`: `data-remove-element` added | `'attr' => fn ($item) => ['data-remove-element' => '#...']` |

The keynames `edit` and `delete` have no special behaviour anymore.

`Action` and `ActionGroup` are in austral/contracts (`Austral\Contracts\Action\`), required by list-bundle.

#### From an earlier 4.x-dev: `Austral\ListBundle\Action` moved to austral/contracts

`Austral\ListBundle\Action\Action` and `Austral\ListBundle\Action\ActionGroup` are removed, without alias: they are
`Austral\Contracts\Action\Action` and `Austral\Contracts\Action\ActionGroup`, with the same options and the same
view.

```diff
- use Austral\ListBundle\Action\Action;
- use Austral\ListBundle\Action\ActionGroup;
+ use Austral\Contracts\Action\Action;
+ use Austral\Contracts\Action\ActionGroup;
```

From the root of the project (PHP files of `src/` and `tests/`):

```bash
grep -rl --include='*.php' 'Austral\\ListBundle\\Action\\' src tests | xargs -r sed -i 's/Austral\\ListBundle\\Action\\/Austral\\Contracts\\Action\\/g'
```

A class name written in a string with doubled backslashes (`"Austral\\ListBundle\\Action\\Action"` in YAML or in
PHP) is not changed by this command: change it by hand.

> **Warning:** list-bundle, admin-bundle, email-bundle and log-bundle change together: admin-bundle, email-bundle and
> log-bundle import `Austral\Contracts\Action\Action`. With this list-bundle and an admin-bundle, email-bundle or
> log-bundle of before the move, PHP stops with `Class "Austral\ListBundle\Action\Action" not found` when a list of
> the admin is built. The packages are published in this order: contracts; list-bundle, form-bundle and
> design-bundle; admin-bundle; email-bundle and log-bundle. Update all the `austral/*` packages together.

### Sections, titles, data and filters

Removed from list-bundle: `Section`, `Row`, `MapperElement`, `ListMapper::getSection()`, `setTitle()`,
`setSubTitle()`, `setMapperType()`, `setMaxResult()`, `setNumPage()`, `buildDataHydrate()`, `childrenRow()`,
`setSortableOptions()`, `DataHydrate*`, `ListEvent` (`austral.event.list.filter`), `ListSubscriber`,
`FilterInterface`, `FilterMapperInterface`, `ModuleInterface`.

| 3.1 | 4.0 |
|---|---|
| `setMapperType('list')` | `setLayout(ListMapper::LAYOUT_LIST)` |
| `childrenRow(fn ($item) => ...)` | `children(fn ($item) => ...)` |
| pagination of the section | `new Pagination($page, $perPage, $total, $url)` given to `ListViewBuilder::build()` |
| `getNbPages()` | `Pagination::getNbPages()`, at least 1 |
| sections, titles, queries, filters | admin-bundle |

### Templates

The view is no longer made of objects: `section.rows`, `row.columns`, `col.value`, `col.attrString`,
`row.object` become the arrays of the view contract (`list.rows`, `row.cells`, `cell.value`, `cell.attr`,
`row.item`), see the README. Attributes are escaped by the theme: do not print them with `|raw`.

The bundle has no template (no namespace `@AustralList`): render the view with the list theme of design-bundle,
`{{ include('@AustralDesign/list/austral-list.html.twig', {list: view}) }}` or `<twig:Austral:List list="{{ view }}"/>`;
a theme of the application extends `@AustralDesign/list/austral-list.html.twig` and overrides its blocks.
