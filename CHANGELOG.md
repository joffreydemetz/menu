# Changelog

## 2.0.0 — 2026-12-28

Requires PHP 8.5 (tested on 8.5 and 8.6) and `jdz/data ^3.0`. Read [UPGRADE.md](UPGRADE.md) before moving from 1.x.

- `MenuNode::setLink()` stores the link as it is; it HTML-encoded each `&`. A link with two parameters is now marked active when it is the current route, and an auto-escaping view no longer prints `&amp;amp;`. A link given encoded (`&amp;`) is read as `&`. The placeholders of the old encoding are gone (`/a*-*b` became `/a&#b`).
- The parser callbacks (`setNodeParserCallback()`) run: `appendItems()` calls `nodeParser()` on a copy of each item, separators included. They were registered and never called.
- `nodeParser()` takes and returns an `object`, and an item without a `component` gets the `_` parser.
- `AbstractMenu::render()` returns `array|false`.
- Removed: `MenuNode::set()`, deprecated since 1.2.0.
- PHPUnit 13.

## 1.2.0 — 2026-12-20

PHP 8.2 to 8.6 compatibility; still `php >=8.2`. Read [UPGRADE.md](UPGRADE.md) for what 2.0.0 changes.

- `MenuNode::getChildren()` is keyed by `spl_object_id()` (an int) instead of `spl_object_hash()` (a string), which PHP 8.6 deprecates. The order and the rendered output do not change.
- `MenuNode::setParent()` detaches the node from its previous parent: a re-parented node stayed in both `children` lists and rendered twice.
- `MenuNode::isInternal()` looks at the start of the link only. `/go?to=https://example.com/` is internal (it was taken for an external link, so it got no base URL and the active callback never saw it); a protocol-relative link (`//cdn.example.com/x`) and an upper-case scheme (`HTTPS://…`) are external, so `baseUrl` is no longer glued in front of them (`https://www.example.com//cdn.example.com/x`).
- The active callback's answer is cast to bool: a callback returning `preg_match()`'s int was a `TypeError`.
- The route callback's return value is ignored, as it always was; the README says so, and the code no longer pretends to use it. The callback changes the node itself.
- `hasClass()` and `getAttrTarget()` compare strictly (`hasClass('1e1')` matched the class `10`). `hasClass('0')` matched every node, and a node whose class is `0` matched nothing.
- A path base URL (`/fr`) only counts as already present when the route continues with `/`, `?` or `#`: `/fruits/` rendered as `/fruits/`, it renders as `/fr/fruits/`.
- `MenuNode::set()` is `@deprecated` until its removal in 2.0.0: use the typed setters.
- composer.json: `jdz/data ^2.0.1`, since 2.0.0 has no `DataInterface`, which `MenuConfigInterface` extends (with 2.0.0 installed, `MenuConfig` failed with an `Interface not found` error). Keywords. PHPUnit fails on a deprecation.
- Docblocks on the public API. README: the per-component parser callbacks run only when a subclass calls `nodeParser()`; links are stored HTML-encoded (`&` → `&amp;`); `target` renders raw (`getAttrTarget()` gives `_blank`); `$onlyClasses` is protected; the home-page active rule; the missing `MenuNode` methods; the changelog moved to this file.

## 1.1.0 — 2026-10-11

- `$showChildren`, `$dropdown` + `$dropdownClass` and `MenuConfig` (`requestUri`, `baseUrl`) drive `render()` (they were never read); nested nodes render their `route` (it was `null`); the route callback sees every node; `toTemplate()` builds the menu when `setMenu()` was not called (uninitialised-property Error); `MenuNode::getRoute()` defines the route itself; `MenuConfig` path getters cast (an int was a TypeError), `language: false` reads as `null`.

## 1.0.1 — 2026-10-10

- An ignored node is hidden without `$ignoreClasses`; `set()` casts database values. First test suite.

## 1.0.0 — 2026-06-03

- First release, extracted from Callisto.
