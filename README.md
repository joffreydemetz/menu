# JDZ Menu

A framework-agnostic PHP library for building, activating, and rendering hierarchical menu trees.

You feed it a flat (or nested) list of items; it assembles a tree of nodes, flags the active branch for the current route, and renders a template-ready nested array. Where the items *come from* (database, config file, hardcoded array) is entirely up to you — this package is intentionally **tree-only** and has no persistence layer.

## Features

- 🌳 **Tree builder** — turns a flat/nested item list into a parent/child `MenuNode` tree
- 🎯 **Active-state resolution** — marks the matching node and propagates `active` up its ancestors
- 🧩 **Template-ready output** — `toTemplate()` returns a plain nested array your view layer can loop over
- 🪝 **Pluggable callbacks** — customise active detection, titles, routes, per-component parsing
- 🎨 **Attribute hooks** — override link/container attribute formatting for your markup
- 🚫 **Class filtering** — include/ignore nodes by CSS class (e.g. hide `guest`/`logged` items)
- ✅ **Type-safe, zero coupling** — PHP 8.2+, depends only on `jdz/data`; no DB, no framework

## Installation

```bash
composer require jdz/menu
```

## Requirements

- PHP 8.2 or higher (tested on 8.2 to 8.6)
- [`jdz/data`](https://jdz.joffreydemetz.com/data) (pulled automatically — used by `MenuConfig`)

## How it works

`AbstractMenu` drives a three-stage pipeline:

```
prepareItems()  →  appendItems()  →  setActiveItems()  →  toTemplate()
   (your data)      (build tree)     (flag active)        (render array)
```

You extend `AbstractMenu` and implement `prepareItems()` to supply the items. Everything else (tree assembly, active resolution, rendering) is handled for you.

## Quick Start

```php
use JDZ\Menu\Tree\AbstractMenu;

/** Supplies its items from a plain array. */
final class ArrayMenu extends AbstractMenu
{
    public function __construct(private array $items) {}

    protected function prepareItems(): array
    {
        return $this->items;
    }
}

// Build the item list (see "The item contract" below for the required fields).
$item = fn (array $o) => (object) array_merge([
    'id' => 0, 'title' => '', 'link' => '', 'component' => '',
    'class' => '', 'icon' => '', 'target' => '', 'slug' => '',
    'modal' => '', 'params' => [], 'separator' => false, 'children' => [],
], $o);

$menu = new ArrayMenu([
    $item(['id' => 1, 'title' => 'Home', 'link' => '/']),
    $item(['id' => 2, 'title' => 'Blog', 'link' => '/blog/', 'children' => [
        $item(['id' => 3, 'title' => 'News', 'link' => '/blog/news/']),
    ]]),
]);

$menu->activeRoute = '/blog/news/';

$tree = $menu->setMenu()->toTemplate();
// $tree is a nested array; the "Blog" and "News" nodes are marked active.
```

## The item contract

`prepareItems()` must return an array of objects (e.g. `stdClass`) exposing these public properties — `appendItems()` reads them directly:

| Property      | Type     | Notes                                              |
|---------------|----------|----------------------------------------------------|
| `id`          | int\|string |                                                 |
| `title`       | string   |                                                    |
| `link`        | string   | `#`, `http(s)://…` and protocol-relative `//…` links are external; stored HTML-encoded (`&` → `&amp;`) |
| `component`   | string   | the key of the per-component parser callbacks (see *Callbacks*) |
| `class`       | string   | space-separated CSS classes                        |
| `icon`        | string   |                                                    |
| `target`      | string   | `blank` / `self` / `parent`; rendered as given, `MenuNode::getAttrTarget()` gives `_blank` etc. |
| `slug`        | string   |                                                    |
| `modal`       | string   | non-empty marks the node as a modal trigger        |
| `params`      | array    |                                                    |
| `separator`   | bool     | `true` renders a divider (title/class only)        |
| `children`    | array    | nested items, same shape                           |

## Rendered output

`toTemplate()` returns an array of items, each shaped like:

```php
[
    'route'     => '/blog/',   // null when link is '#' or empty; HTML-encoded (`&amp;`)
    'separator' => false,
    'active'    => true,
    'modal'     => false,
    'slug'      => '',
    'icon'      => '',
    'target'    => '',
    'id'        => 2,
    'class'     => '',
    'title'     => 'Blog',
    // 'containerAttrs' => [...]  // present if formatContainerAttributes() returns any, or the node is a dropdown
    // 'linkAttrs'      => [...]  // present if formatLinkAttributes() returns any, or the node is a dropdown
    'children'  => [ /* same shape, only if the node has rendered children */ ],
]
```

Nested nodes carry their `route` too. A node some of whose children rendered is a **dropdown** when `$dropdown` is true (the default): `$dropdownClass` (`dropdown` by default) is added to its `containerAttrs['class']` and `<dropdownClass>-toggle` to its `linkAttrs['class']`, once, next to whatever the attribute formatters returned.

Add your own keys per node by overriding `extraNodeData(MenuNode $node): array`.

`toTemplate()` builds the menu itself when `setMenu()` was not called.

The `route` keeps the link as stored, HTML-encoded (`/a?x=1&amp;y=2`): an auto-escaping view encodes it a second time (`&amp;amp;`), and `$activeRoute` only matches such a link in the same encoded form. Whether 2.0.0 stores the raw link is not decided yet.

A node is active when its link equals `$activeRoute`, or when the active callback says so. On the home page (`$activeRoute === '/'`) every node with an empty link is active too, a link-less dropdown parent included.

## MenuNode

`JDZ\Menu\Tree\MenuNode` is the tree node. Useful methods when writing callbacks or attribute formatters:

- `getId() / getTitle() / getLink() / getClass() / getIcon() / getTarget() / getSlug() / getComponent() / getModal() / getParams() / getParam($key) / getRoute()`
- `isActive() / isSeparator() / isModal() / isRoot() / isIgnored() / isInternal() / hasChildren() / hasParent() / hasClass($classes)`
- `getChildren()` (keyed by `spl_object_id()`) / `getParent()` / `getAttrTarget()` (`_blank`, `_parent`, `_self` or `null`) / `getAnchorAttributes()`
- `setId() / setTitle() / setLink() / setClass() / setIcon() / setTarget() / setSlug() / setComponent() / setModal() / setParams() / setSeparator() / setIgnore()`, each returning the node
- `addClass(string $value, bool $merge = false)` — **replaces** the classes unless `$merge` is true / `setActive()` (propagates to ancestors) / `setAnchorAttribute($key, $value)`
- `defRoute()` — sets the route from the link (`null` for `#` or an empty link); call it after `setLink()` in a route callback

## Callbacks

Register closures before calling `setMenu()`:

```php
$menu
    // Decide active state yourself (return bool). Runs when the default
    // link === activeRoute check doesn't already match.
    ->setNodeActiveCallback(fn (MenuNode $n) => str_starts_with($n->getLink(), '/blog/'))

    // Rewrite the displayed title (return string).
    ->setNodeTitleCallback(fn (MenuNode $n) => strtoupper($n->getTitle()))

    // Change the route just before render: the callback changes the node
    // itself, what it returns is ignored.
    ->setNodeRouteCallback(function (MenuNode $n): void {
        $n->setLink('/fr' . $n->getLink())->defRoute();
    })

    // Per-component item parsing ('_' is the fallback for any component).
    // Not run by the package: your subclass calls $this->nodeParser($item)
    // in prepareItems(). 2.0.0 runs it from appendItems().
    ->setNodeParserCallback('blog', fn (\stdClass $item) => $item)

    // Inject extra children onto a node as it's appended.
    ->setNodeAppendChildrenCallback(fn (MenuNode $n) => null);
```

Public tuning properties:

- `$activeRoute` — the current path; defaults to the config's `requestUri` when one is set
- `$showChildren` — `false` renders the top level only
- `$dropdown` / `$dropdownClass` — the dropdown marks on nodes with rendered children (see *Rendered output*)
- `$ignoreClasses` — nodes carrying any listed class are skipped during render

`$onlyClasses` (render only the nodes carrying one of the listed classes, at every level) is protected: set it in your subclass.

## Configuration

`JDZ\Menu\Config\MenuConfig` (extends `JDZ\Utils\Data`) carries render-time context to your subclass via `setConfig()`:

```php
use JDZ\Menu\Config\MenuConfig;

$config = (new MenuConfig())
    ->set('publicPath', '/var/www/site/public')
    ->set('language', 'fr');

$menu->setConfig($config);
// inside your subclass: $this->config->getPublicPath(), getLanguage(), getCacheThumbs(), getBaseUrl()...
```

Two keys drive the rendering: `requestUri` is the active route when `$activeRoute` was left empty, and `baseUrl` is put in front of the internal routes that start with `/` (`/blog/` → `https://www.example.com/blog/`). The getters cast: an int path reads as a string, `language: false` as `null`.

## Changelog

See [CHANGELOG.md](CHANGELOG.md); [UPGRADE.md](UPGRADE.md) lists what 2.0.0 changes.

## Not included

This package builds and renders the **tree only**. It deliberately ships no database access, entities, or repositories — provide your items however you like by implementing `prepareItems()`.

## Testing

```bash
composer test
# or
vendor/bin/phpunit
```

## License

This project is licensed under the MIT License — see the [LICENSE](LICENSE) file for details.