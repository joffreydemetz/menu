<?php

declare(strict_types=1);

namespace JDZ\Menu\Tree;

use JDZ\Menu\Contract\MenuConfigInterface;
use JDZ\Menu\Contract\MenuTreeInterface;

/**
 * Base class of a menu: builds a MenuNode tree from the items a subclass returns
 * in prepareItems(), marks the nodes matching the active route and renders the
 * tree as nested arrays for a template.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
abstract class AbstractMenu implements MenuTreeInterface
{
    protected ?MenuConfigInterface $config = null;

    /**
     * The current route, compared with the node links; setMenu() fills it from the
     * config's request URI when it is empty.
     */
    public string $activeRoute = '';
    /**
     * Whether a node with rendered children gets the dropdown classes.
     */
    public bool $dropdown = true;
    /**
     * The class added to the container of a dropdown node (`<class>-toggle` on its
     * link); '' adds none.
     */
    public string $dropdownClass = 'dropdown';
    /**
     * Whether render() includes the children; false renders the top level only.
     */
    public bool $showChildren = true;
    protected MenuNode $_root;
    protected MenuNode $_current;
    /**
     * Render only the nodes carrying one of these classes, at every level; null or
     * empty for no filter.
     *
     * @var list<string>|null
     */
    protected ?array $onlyClasses = null;
    /**
     * Skip at render the nodes carrying one of these classes, and their children;
     * null or empty for no filter.
     *
     * @var list<string>|null
     */
    public ?array $ignoreClasses = null;
    /**
     * Item parsers keyed by component, `_` being the fallback; see nodeParser().
     *
     * @var array<string, \Closure>
     */
    protected array $nodeParserCallbacks = [];
    /**
     * Callbacks run on each appended node, in the order they were added.
     *
     * @var list<\Closure>
     */
    protected array $nodeAppendChildrenCallbacks = [];
    protected ?\Closure $nodeTitleCallback = null;
    protected ?\Closure $nodeActiveCallback = null;
    protected ?\Closure $nodeRouteCallback = null;

    /**
     * Sets the configuration: its request URI becomes the active route when none
     * was set, and its base URL prefixes the rendered internal routes.
     */
    public function setConfig(MenuConfigInterface $config): static
    {
        $this->config = $config;
        return $this;
    }

    /**
     * Creates a new root node. setMenu() calls it, so each build starts from an
     * empty tree.
     */
    public function init(): void
    {
        $this->_root = $this->createNode();
        $this->_root->setRoot();
    }

    /**
     * Creates an empty node; override it to build the tree from a MenuNode subclass.
     */
    protected function createNode(): MenuNode
    {
        return new MenuNode();
    }

    /**
     * Extra keys for the rendered item of a node, merged after the standard keys
     * (a key of the same name replaces the standard one). The base adds none.
     *
     * @return array<string, mixed>
     */
    protected function extraNodeData(MenuNode $node): array
    {
        return [];
    }

    /**
     * Registers the item parser of a component, replacing any previous one; the
     * `_` component is the fallback for the components without their own. The
     * parsers run only through nodeParser(), which this package does not call.
     *
     * @param \Closure(\stdClass): \stdClass $callback Receives the item, returns the parsed item.
     */
    public function setNodeParserCallback(string $component, \Closure $callback): static
    {
        $this->nodeParserCallbacks[$component] = $callback;
        return $this;
    }

    /**
     * Adds a callback run on each non-separator node once the node and its
     * children are appended. Callbacks accumulate and run in the order they were
     * added; what they return is ignored.
     *
     * @param \Closure(MenuNode): mixed $callback
     */
    public function setNodeAppendChildrenCallback(\Closure $callback): static
    {
        $this->nodeAppendChildrenCallbacks[] = $callback;
        return $this;
    }

    /**
     * Sets the callback asked last whether an internal, non-separator node is
     * active, when the link checks did not already mark it; its answer is cast to
     * bool.
     *
     * @param \Closure(MenuNode): mixed $callback
     */
    public function setNodeActiveCallback(\Closure $callback): static
    {
        $this->nodeActiveCallback = $callback;
        return $this;
    }

    /**
     * Sets the callback that gives the rendered title of each node in place of
     * its title.
     *
     * @param \Closure(MenuNode): string $callback
     */
    public function setNodeTitleCallback(\Closure $callback): static
    {
        $this->nodeTitleCallback = $callback;
        return $this;
    }

    /**
     * Sets the callback run on each node at render, after defRoute(). It changes
     * the node itself (for instance setLink()->defRoute()); what it returns is
     * ignored.
     *
     * @param \Closure(MenuNode): mixed $callback
     */
    public function setNodeRouteCallback(\Closure $callback): static
    {
        $this->nodeRouteCallback = $callback;
        return $this;
    }

    /**
     * Builds the tree: a new root, the items of prepareItems() appended under it,
     * then the active nodes marked against $activeRoute (the config's request URI
     * when $activeRoute is empty). Calling it again rebuilds the tree.
     */
    public function setMenu(): static
    {
        $this->init();
        $items = $this->prepareItems();

        $this->_current = $this->_root;
        $this->appendItems($items);

        $this->_current = $this->_root;

        // the config's request URI is the active route when none was set
        if ('' === $this->activeRoute && null !== $this->config) {
            $this->activeRoute = $this->config->getRequestUri();
        }

        $this->setActiveItems();

        return $this;
    }

    /**
     * Renders the top-level nodes and their children as nested arrays, building
     * the menu first when setMenu() was not called. The nodes render() skips are
     * left out.
     *
     * @return list<array<string, mixed>>
     */
    public function toTemplate(): array
    {
        // built on demand (it used to be an uninitialised-property Error before setMenu())
        if (!isset($this->_root)) {
            $this->setMenu();
        }

        $items = [];

        foreach ($this->_root->getChildren() as $node) {
            if ($item = $this->render($node)) {
                $items[] = $item;
            }
        }

        return $items;
    }

    /**
     * The items to build the tree from; override it, the base returns none. Each
     * item is an object with the public properties id, title, link, component,
     * class, icon, target, slug, modal, params, separator and children (a list of
     * items of the same shape).
     *
     * @return list<object>
     */
    protected function prepareItems(): array
    {
        return [];
    }

    /**
     * Appends the items as nodes under the current node, recursing into their
     * children. A separator item becomes a separator node with only its title and
     * class; every other node then goes through the append-children callbacks.
     *
     * @param list<object> $items Items shaped as prepareItems() returns them.
     */
    protected function appendItems(array $items = []): void
    {
        foreach ($items as $item) {
            if (true === $item->separator) {
                $node = $this->createNode();
                $node->addClass($item->class)
                     ->setTitle($item->title)
                     ->setSeparator(true);
                $this->_current->addChild($node);
                continue;
            }

            $node = $this->createNode();
            $node->setId($item->id)
                 ->setTitle($item->title)
                 ->setIcon($item->icon)
                 ->setTarget($item->target)
                 ->setSlug($item->slug)
                 ->setComponent($item->component)
                 ->setModal($item->modal)
                 ->setLink($item->link)
                 ->addClass($item->class)
                 ->setParams($item->params);

            $this->_current->addChild($node);

            if (count($item->children)) {
                $this->_current = $node;
                $this->appendItems($item->children);
                $this->_current = $this->_current->getParent();
            }

            $this->nodeChildrenAppend($node);
        }
    }

    /**
     * Marks the active nodes under the current node, depth first; setActive()
     * also marks their ancestors.
     */
    protected function setActiveItems(): void
    {
        foreach ($this->_current->getChildren() as $node) {
            if ($node->hasChildren()) {
                $this->_current = $node;
                $this->setActiveItems();
                $this->_current = $node->getParent();
            }

            if ($this->isActiveItem($node)) {
                $node->setActive();
            }
        }
    }

    /**
     * Whether a node is active. An external link never is; an internal node is
     * when its link equals $activeRoute, or, unless it is a separator, when its
     * link is empty on the home page (`/`) or the active callback answers true.
     */
    protected function isActiveItem(MenuNode $node): bool
    {
        if (!$node->isInternal()) {
            return false;
        }

        if ($node->getLink() && $node->getLink() === $this->activeRoute) {
            return true;
        }

        if ($node->isSeparator()) {
            return false;
        }

        if ('' === $node->getLink() && $this->activeRoute === '/') {
            return true;
        }

        if (null !== $this->nodeActiveCallback) {
            return (bool) call_user_func($this->nodeActiveCallback, $node);
        }

        return false;
    }

    /**
     * Renders a node: defines its route, runs the route callback, builds its
     * attributes and item keys, then, when $showChildren is true, renders its
     * children and adds the dropdown classes when some of them rendered.
     *
     * @return array<string, mixed>|false The item, or false when the node is
     *                                    ignored or filtered out by $onlyClasses
     *                                    or $ignoreClasses.
     */
    protected function render(MenuNode $node): array|bool
    {
        if ($this->onlyClasses) {
            if (!$node->hasClass($this->onlyClasses)) {
                return false;
            }
        }

        if ($this->ignoreClasses) {
            if ($node->hasClass($this->ignoreClasses)) {
                return false;
            }
        }

        if (true === $node->ignoreIt()) {
            return false;
        }

        // every node defines its route (only the top level did: nested routes were null)
        $node->defRoute();
        $this->nodeRoute($node);

        list($containerAttrs, $linkAttrs) = $this->nodeParseAttributes($node);

        $node->toAnchorAttributes($linkAttrs);

        $item = [];

        if (!empty($containerAttrs)) {
            $item['containerAttrs'] = $containerAttrs;
        }

        if (!empty($linkAttrs)) {
            $item['linkAttrs'] = $linkAttrs;
        }

        $item['route']     = $this->nodeRenderedRoute($node);
        $item['separator'] = $node->isSeparator();
        $item['active']    = $node->isActive();
        $item['modal']     = $node->isModal();
        $item['slug']      = $node->getSlug();
        $item['icon']      = $node->getIcon();
        $item['target']    = $node->getTarget();
        $item['id']        = $node->getId();
        $item['class']     = $node->getClass();
        $item['title']     = $this->nodeTitle($node);

        $item = array_merge($item, $this->extraNodeData($node));

        // the children (showChildren keeps the top level only), then the dropdown
        // marks on a node some of whose children rendered: dropdownClass on the
        // container, dropdownClass-toggle on the link, ahead of the other keys
        if (true === $this->showChildren && $node->hasChildren()) {
            $children = [];

            foreach ($node->getChildren() as $child) {
                if ($_item = $this->render($child)) {
                    $children[] = $_item;
                }
            }

            if ($children) {
                if (true === $this->dropdown && '' !== $this->dropdownClass) {
                    $attrs = [
                        'containerAttrs' => $this->withClass($containerAttrs, $this->dropdownClass),
                        'linkAttrs' => $this->withClass($linkAttrs, $this->dropdownClass . '-toggle'),
                    ];
                    $item = $attrs + $item;
                }

                $item['children'] = $children;
            }
        }

        return $item;
    }

    /**
     * The route as rendered: the node's, behind the config's base URL when it
     * is an internal path.
     *
     * A route already under the base URL (the base URL itself, or followed by
     * `/`, `?` or `#`) is left as it is: with the base URL `/fr`, `/fr/blog/`
     * stays, `/fruits/` becomes `/fr/fruits/`.
     *
     * @return string|null The route, null when the node has none (link `#` or empty).
     */
    protected function nodeRenderedRoute(MenuNode $node): ?string
    {
        $route = $node->getRoute();

        if (null === $route || null === $this->config || !$node->isInternal() || !str_starts_with($route, '/')) {
            return $route;
        }

        $baseUrl = rtrim($this->config->getBaseUrl(), '/');

        if ('' === $baseUrl || preg_match('#^' . preg_quote($baseUrl, '#') . '(?:[/?\#]|$)#', $route)) {
            return $route;
        }

        return $baseUrl . $route;
    }

    /**
     * The attributes with a class added once (the formatters may have put it
     * there already, as a string or a list).
     */
    private function withClass(array $attrs, string $class): array
    {
        $current = $attrs['class'] ?? '';
        $list = is_array($current)
            ? array_values(array_map('strval', $current))
            : preg_split('/\s+/', trim((string) $current), -1, PREG_SPLIT_NO_EMPTY);

        if (!in_array($class, $list, true)) {
            $list[] = $class;
        }

        $attrs['class'] = implode(' ', $list);

        return $attrs;
    }

    /**
     * Runs the parser callback of the item's component, or the `_` fallback, and
     * returns the parsed item; the item is returned unchanged when neither is set.
     * The package never calls it: a subclass does, for instance in prepareItems().
     */
    protected function nodeParser(\stdClass $item): \stdClass
    {
        if (isset($this->nodeParserCallbacks[$item->component]) && \is_callable($this->nodeParserCallbacks[$item->component])) {
            $item = \call_user_func($this->nodeParserCallbacks[$item->component], $item);
        } elseif (isset($this->nodeParserCallbacks['_']) && \is_callable($this->nodeParserCallbacks['_'])) {
            $item = \call_user_func($this->nodeParserCallbacks['_'], $item);
        }

        return $item;
    }

    /**
     * Runs the append-children callbacks on a node, in the order they were added.
     */
    protected function nodeChildrenAppend(MenuNode $node): void
    {
        foreach ($this->nodeAppendChildrenCallbacks as $callback) {
            if (\is_callable($callback)) {
                \call_user_func($callback, $node);
            }
        }
    }

    /**
     * The rendered title: the title callback's answer when one is set, else the
     * node's title.
     */
    protected function nodeTitle(MenuNode $node): string
    {
        if (\is_callable($this->nodeTitleCallback)) {
            $title = \call_user_func($this->nodeTitleCallback, $node);
        } else {
            $title = $node->getTitle();
        }
        return $title;
    }

    /**
     * Runs the route callback on a node; see setNodeRouteCallback().
     */
    protected function nodeRoute(MenuNode $node): void
    {
        // the callback changes the node itself; what it returns is ignored
        if (\is_callable($this->nodeRouteCallback)) {
            \call_user_func($this->nodeRouteCallback, $node);
        }
    }

    /**
     * The container and link attributes of a node, from the two formatters.
     *
     * @return array{0: array<string, mixed>, 1: array<string, mixed>} The container
     *         attributes, then the link attributes.
     */
    protected function nodeParseAttributes(MenuNode $node): array
    {
        $linkAttrs = $this->formatLinkAttributes($node);
        $containerAttrs = $this->formatContainerAttributes($node);
        return [$containerAttrs, $linkAttrs];
    }

    /**
     * The HTML attributes of a node's link; override it to add some, the base adds
     * none. The node's anchor attributes are copied over them at render.
     *
     * @return array<string, mixed>
     */
    protected function formatLinkAttributes(MenuNode $node): array
    {
        return [];
    }

    /**
     * The HTML attributes of a node's container (the element around the link);
     * override it to add some, the base adds none.
     *
     * @return array<string, mixed>
     */
    protected function formatContainerAttributes(MenuNode $node): array
    {
        return [];
    }
}
