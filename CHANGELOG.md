# Changelog

All notable changes to this bundle are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html). All Austral bundles share the same major and minor version.

## [Unreleased]

The bundle is rewritten for 4.0: it describes a list and builds its view contract; loading the items, the
sections, the titles and the filters move to the code that uses the list (admin-bundle). See UPGRADE-4.0.

### Added

- `ListMapperFactory` (`austral.list.mapper_factory`): creates a list mapper between the events
  `ListEvents::CONFIGURE_BEFORE` and `ListEvents::CONFIGURE_AFTER`
- `ListViewBuilder` (`austral.list.view_builder`): builds the view contract of a list from its mapper, its
  items and an optional `Pagination`; `values()` gives the displayed values of an item for an export
- `RowBuildEvent` (`ListEvents::ROW_BUILD`) to change the view of a row
- `Pagination`: page, number of items per page and total, with the URL of each page
- `ListMapper` option `body_attr`: attributes of the element of the rows (`<tbody>`, `<ol>`), in the view
- `ListMapper` options `layout` (`table` or `list`), `row_key`, `row_url`, `row_attr`, `row_class`,
  `children`, `max_depth`, `empty_message`, `attr`
- Column options `property_path`, `format`, `header_class`, `header_attr`, `template`, `template_vars`,
  `visible`; `attr` accepts a closure of the item
- Action options `granted` and `attr` accept a closure of the item; `ActionGroup` is hidden when none of its
  actions is granted
- Action options `is_internal` (`true` by default: the link is loaded by the ReloadTrigger module of design-bundle;
  `false`: a normal link) and `target` (`_blank`...), given to the view
- Action options `theme` and `color` (`null` by default), given to the view: the style and the color of the
  button (`theme` / `color` of `Austral:Button` in the list theme of design-bundle, which chooses them when `null`)
- `ChoicesColumn`: keys `status` (the color of the choice: `success`, `warning`, `error`, `info` or `neutral`,
  `ChoicesColumn::STATUSES`, the statuses of `Austral:Status` of design-bundle; `null` by default) and `confirm`
  (`true`: a confirmation is asked before the value is changed to this choice; `false` by default) of a choice, given
  to the view with the other keys of the choice
- Tests (columns, actions, mapper, factory, pagination, view builder, container)

### Changed

- **BREAKING** `Action` and `ActionGroup` are moved to austral/contracts: `Austral\ListBundle\Action\Action` and
  `Austral\ListBundle\Action\ActionGroup` become `Austral\Contracts\Action\Action` and
  `Austral\Contracts\Action\ActionGroup`, without alias (same options, same view); `austral/contracts` is required
- **BREAKING** Every PHP file is in strict mode (`declare(strict_types=1)`): a scalar of the wrong type given to a method of the bundle (an `int` for a `string`, a numeric string for an `int`…) throws a `TypeError` instead of being converted
- The list mapper is no longer a shared service: create one per list with the factory
- Columns are renamed `ValueColumn`, `DateColumn`, `ImageColumn`, `TemplateColumn`, `ChoicesColumn`,
  `SwitchColumn`; they take `(name, options)` and hold no value
- `Actions` is renamed `ActionGroup`, the actions are in the `Austral\Contracts\Action` namespace
  (austral/contracts) and take `(name, options)`
- URLs are given by closures instead of paths with `__placeholder__`
- Actions are sorted numerically by position (`10` after `2`)
- `SwitchValue` `heads` / `tails` become `off_value` / `on_value`
- `SwitchColumn`: the colors are the CSS variables of the toggle of design-bundle, as `SwitchField` of form-bundle
  (`--form-toggle-indicator-color[-checked]`, `--form-toggle-background-color[-checked]`), no longer
  `--switch-button-color-*` / `--switch-fond-color-*`
- The items can be any object or array, `EntityInterface` is no longer required
- Explicit services: no autowiring, no autoconfiguration, private services and public aliases
- The sources are in `src/`
- Structure recommended by Symfony: `config/` at the root of the package (`AustralListBundle::getPath()`)

### Fixed

- Attributes are escaped by the theme (`attrString()` printed them raw: XSS)
- The sub-title of a section was replaced by the sub-title of the list (operator precedence)
- Actions with a position of 10 or more were sorted before the position 2 (string sort)
- The two actions of a switch had the same URL (`__value__` overwritten)
- `Column::addAttr()` had no effect
- Division by zero in the number of pages without a maximum of results
- The attributes of the headers were never rendered

### Removed

- The Twig templates of the bundle: list-bundle builds the view, the list theme is in design-bundle
  (`@AustralDesign/list/austral-list.html.twig`, component `Austral:List`)
- `DataHydrate`, `DataHydrateORM`, `DataHydrateInterface`, `ListEvent` (`austral.event.list.filter`) and
  `ListSubscriber`: the code that uses the list loads the items
- `Section`, `Row`, `MapperElement`, titles, sub-titles, `mapperType`, sortable options: moved to admin-bundle
- `FilterInterface`, `FilterMapperInterface`, `ModuleInterface`
- The `Languages` column: moved to admin-bundle
- The pagination type `scroll`, never implemented
- The constants `SIZE_*` and `COL_ALIGN_*` of `ListMapper`
- The dependencies on `austral/entity-bundle`, `austral/tools-bundle` and `symfony/routing`

## [3.1.0] - 2022-09-17

- Updated bundles version to 3.1

## [3.0.0] - 2021-02-10

- Created new repository and new branch in to Github
- Changed the project License to the MIT
- Writing and publish documentation
- Add to Packagist Service for installation with composer

## 2.x and 1.x

These versions were not open source and have no public documentation.

[Unreleased]: https://github.com/austral-project/list-bundle/compare/v3.1.2...4.x
[3.1.0]: https://github.com/austral-project/list-bundle/compare/v3.0.0...v3.1.0
[3.0.0]: https://github.com/austral-project/list-bundle/releases/tag/v3.0.0
