# Upgrade Guide

## From 1.x to 2.0.0

2.0.0 requires **PHP 8.5**. Until you move, stay on `^1.2`: it runs on PHP 8.2 to 8.6 without a deprecation and keeps receiving fixes on the `1.2` branch.

### Requirements

- PHP 8.5 or later.
- jdz/data 3.0.
- PHPUnit 13 for the package's own tests.

### Removed

`MenuNode::set(string $name, mixed $value)`, deprecated. Use the typed setters:

| `set()` call | Use |
|---|---|
| `set('id', $v)`, `set('title', $v)`, `set('link', $v)`, `set('icon', $v)`, `set('target', $v)`, `set('slug', $v)`, `set('component', $v)`, `set('modal', $v)` | `setId()`, `setTitle()`, `setLink()`, `setIcon()`, `setTarget()`, `setSlug()`, `setComponent()`, `setModal()` |
| `set('class', $v)` | `setClass()` (or `addClass($v)`, which `set()` called) |
| `set('separator', $v)`, `set('ignore', $v)` | `setSeparator((bool) $v)`, `setIgnore((bool) $v)` |
| `set('active', true)` | `setActive()` — it also flags the ancestors, which `set()` did not; a node starts inactive, so `set('active', false)` has no replacement |
| `set('params', $v)` | `setParams(array_merge($node->getParams(), $v))` — `set()` merged, `setParams()` replaces |

The typed setters do not cast: pass the right type (`set()` cast database values).

### Changed

- `AbstractMenu::render()` is declared `array|false` (it was `array|bool`; it never returned `true`). An override declaring `array|bool` must narrow its return type.
- `AbstractMenu::appendItems()` runs the per-component parser callbacks (`setNodeParserCallback()`) on a copy of each item before building its node, and `nodeParser()` takes and returns an `object`. A subclass that calls `nodeParser()` itself must stop doing so, or its callbacks run twice. Its callbacks then receive the item in its final shape: one that added to a `classes` list, joined afterwards, adds to `class`.
- Links are not HTML-encoded any more, in `getLink()`, `getRoute()` and the rendered `route`. A view that escapes (Twig's default, or `mergeHtmlAttributes()` of jdz/template) needs no change; one that prints `route` or `linkAttrs.href` raw must escape it. Code that compared a link with an encoded route compares it with the plain one.
