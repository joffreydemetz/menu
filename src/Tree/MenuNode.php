<?php

declare(strict_types=1);

namespace JDZ\Menu\Tree;

/**
 * One menu entry: its display data (title, link, classes, icon, target...), its
 * place in the tree (parent and children) and its active state. A root node
 * holds the top-level entries.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class MenuNode
{
    protected string|int $id = '';
    protected string $title = '';
    protected string $link = '';
    protected string $class = '';
    protected string $icon = '';
    /**
     * The target without its leading underscore (`blank`, `parent`, `self`); see
     * getAttrTarget().
     */
    protected string $target = '';
    protected string $slug = '';
    protected string $component = '';
    /**
     * A non-empty value marks the node as a modal trigger.
     */
    protected string $modal = '';
    /** @var array<string, mixed> */
    protected array $params = [];
    /** @var array<string, string> */
    protected array $anchorAttributes = [];
    /**
     * The direct children, keyed by spl_object_id().
     *
     * @var array<int, MenuNode>
     */
    protected array $children = [];
    protected bool $root = false;
    protected bool $ignore = false;
    protected bool $separator = false;
    protected bool $active = false;
    /**
     * The route defined from the link by defRoute(); null for a `#` or empty link.
     */
    protected ?string $route = null;
    protected ?self $parent = null;

    // -- Getters ---------------------------------------------------------------

    /**
     * The id: '' when unset, `root` for a root node.
     */
    public function getId(): string|int
    {
        return $this->id;
    }

    /**
     * The title as set; `ROOT` for a root node.
     */
    public function getTitle(): string
    {
        return $this->title;
    }

    /**
     * The link as stored by setLink(), with each bare `&` encoded as `&amp;`.
     */
    public function getLink(): string
    {
        return $this->link;
    }

    /**
     * The CSS classes, space-separated.
     */
    public function getClass(): string
    {
        return $this->class;
    }

    /**
     * The icon as set, '' when none.
     */
    public function getIcon(): string
    {
        return $this->icon;
    }

    /**
     * The target as set, without the leading underscore; getAttrTarget() gives the
     * HTML value.
     */
    public function getTarget(): string
    {
        return $this->target;
    }

    /**
     * The slug as set, '' when none.
     */
    public function getSlug(): string
    {
        return $this->slug;
    }

    /**
     * The component name, the key of the parser callbacks of AbstractMenu.
     */
    public function getComponent(): string
    {
        return $this->component;
    }

    /**
     * The modal value; a non-empty one marks the node as a modal trigger.
     */
    public function getModal(): string
    {
        return $this->modal;
    }

    /**
     * Whether the modal value is non-empty.
     */
    public function isModal(): bool
    {
        return $this->modal !== '';
    }

    /**
     * All the params.
     *
     * @return array<string, mixed>
     */
    public function getParams(): array
    {
        return $this->params;
    }

    /**
     * Whether setRoot() made this a root node.
     */
    public function isRoot(): bool
    {
        return $this->root;
    }

    /**
     * Whether the node renders as a divider.
     */
    public function isSeparator(): bool
    {
        return $this->separator;
    }

    /**
     * Whether setActive() marked the node, directly or from a descendant.
     */
    public function isActive(): bool
    {
        return $this->active;
    }

    /**
     * Whether render() skips the node, and its children with it.
     */
    public function isIgnored(): bool
    {
        return $this->ignore;
    }

    /**
     * The direct children, keyed by spl_object_id(), in the order they were first
     * attached.
     *
     * @return array<int, MenuNode>
     */
    public function getChildren(): array
    {
        return $this->children;
    }

    /**
     * The parent node, null for a root or a detached node.
     */
    public function getParent(): ?self
    {
        return $this->parent;
    }

    // -- Setters ---------------------------------------------------------------

    /**
     * Sets the id.
     */
    public function setId(string|int $id): static
    {
        $this->id = $id;
        return $this;
    }

    /**
     * Sets the title.
     */
    public function setTitle(string $title): static
    {
        $this->title = $title;
        return $this;
    }

    /**
     * Replaces the CSS classes with a space-separated string, kept as is (no
     * de-duplication, unlike addClass()).
     */
    public function setClass(string $class): static
    {
        $this->class = $class;
        return $this;
    }

    /**
     * Sets the icon.
     */
    public function setIcon(string $icon): static
    {
        $this->icon = $icon;
        return $this;
    }

    /**
     * Sets the target without the leading underscore (`blank`, `parent`, `self`);
     * getAttrTarget() gives the HTML value.
     */
    public function setTarget(string $target): static
    {
        $this->target = $target;
        return $this;
    }

    /**
     * Sets the slug.
     */
    public function setSlug(string $slug): static
    {
        $this->slug = $slug;
        return $this;
    }

    /**
     * Sets the component name, the key of the parser callbacks of AbstractMenu.
     */
    public function setComponent(string $component): static
    {
        $this->component = $component;
        return $this;
    }

    /**
     * Sets the modal value; a non-empty one makes the node a modal trigger.
     */
    public function setModal(string $modal): static
    {
        $this->modal = $modal;
        return $this;
    }

    /**
     * Sets whether the node renders as a divider.
     */
    public function setSeparator(bool $separator): static
    {
        $this->separator = $separator;
        return $this;
    }

    /**
     * Sets whether render() skips the node, and its children with it.
     */
    public function setIgnore(bool $ignore): static
    {
        $this->ignore = $ignore;
        return $this;
    }

    /**
     * Replaces all the params.
     *
     * @param array<string, mixed> $params
     */
    public function setParams(array $params): static
    {
        $this->params = $params;
        return $this;
    }

    // -- Existing methods ------------------------------------------------------

    /**
     * Writes one field by name, casting database values; other names are ignored.
     *
     * @deprecated since 1.2.0, removed in 2.0.0: use the typed setters (setTitle(), setLink(), setClass(), setParams(), setActive()…)
     */
    public function set(string $name, mixed $value): void
    {
        if ('params' === $name) {
            foreach ($value as $k => $v) {
                $this->params[$k] = $v;
            }
            return;
        }

        if ('link' === $name) {
            $this->setLink((string) $value);
            return;
        }

        if ('class' === $name) {
            $this->addClass((string) $value);
            return;
        }

        switch ($name) {
            case 'title':
            case 'icon':
            case 'target':
            case 'slug':
            case 'component':
            case 'modal':
                $value = (string) $value;
                break;

            case 'ignore':
            case 'separator':
            case 'active':
                $value = (bool) $value;
                break;

            case 'id':
                break;

            default:
                return;
        }

        $this->{$name} = $value;
    }

    /**
     * Whether render() skips the node; same as isIgnored().
     */
    public function ignoreIt(): bool
    {
        return true === $this->ignore;
    }

    /**
     * Attaches a child, detaching it from its previous parent; see setParent().
     */
    public function addChild(MenuNode $child): void
    {
        $child->setParent($this);
    }

    /**
     * Makes this a root node, with the id `root` and the title `ROOT`. setActive()
     * does not propagate to a root node.
     */
    public function setRoot(): static
    {
        $this->root = true;
        $this->id = 'root';
        $this->title = 'ROOT';
        return $this;
    }

    /**
     * Sets the link, HTML-encoding each bare `&` as `&amp;`. An `&amp;` already
     * there stays as it is, and so do `&&`, numeric entities (`&#...`) and named
     * entities such as `&quot;`. The route is not updated: call defRoute().
     */
    public function setLink(string $value): static
    {
        $value = str_replace('&&', '*--*', $value);
        $value = str_replace('&#', '*-*', $value);
        $value = str_replace('&amp;', '&', $value);
        $value = preg_replace('|&(?![\w]+;)|', '&amp;', $value);
        $value = str_replace('*-*', '&#', $value);
        $value = str_replace('*--*', '&&', $value);

        $this->link = $value;

        return $this;
    }

    /**
     * Sets the CSS classes from a space-separated string: replaces the current ones
     * when $merge is false, adds to them when true. Duplicates are dropped in both
     * cases; an empty $value without $merge clears the classes.
     */
    public function addClass(string $value, bool $merge = false): static
    {
        $classes = [];
        if (true === $merge) {
            if ('' !== $this->class) {
                $classes = explode(' ', $this->class);
            }
        }

        if ('' !== $value) {
            $_classes = explode(' ', $value);
            $classes = array_merge($classes, $_classes);
        }
        $classes = array_unique($classes);
        $value = implode(' ', $classes);

        $this->class = $value;

        return $this;
    }

    /**
     * Sets an HTML attribute of the node's link; at render it replaces the
     * attribute of the same name from AbstractMenu::formatLinkAttributes().
     */
    public function setAnchorAttribute(string $key, string $value): static
    {
        $this->anchorAttributes[$key] = $value;
        return $this;
    }

    /**
     * Marks the node active, and its ancestors up to the root, the root itself
     * excluded.
     */
    public function setActive(): static
    {
        $this->active = true;

        if ($this->hasParent() && false === $this->parent->root) {
            $this->parent->setActive();
        }

        return $this;
    }

    /**
     * Attaches the node to a parent, detaching it from its previous parent.
     * The node is stored in the parent's children under its spl_object_id().
     */
    public function setParent(MenuNode $parent): static
    {
        $key = \spl_object_id($this);

        if (null !== $this->parent && $this->parent !== $parent) {
            unset($this->parent->children[$key]);
        }

        $parent->children[$key] = $this;
        $this->parent = $parent;
        return $this;
    }

    /**
     * Whether the node has at least one child.
     */
    public function hasChildren(): bool
    {
        return count($this->children) > 0;
    }

    /**
     * Whether the node is attached to a parent.
     */
    public function hasParent(): bool
    {
        return null !== $this->parent;
    }

    /**
     * The HTML attributes set with setAnchorAttribute().
     *
     * @return array<string, string>
     */
    public function getAnchorAttributes(): array
    {
        return $this->anchorAttributes;
    }

    /**
     * One param, null when it is not set.
     */
    public function getParam(string $key): mixed
    {
        return $this->params[$key] ?? null;
    }

    /**
     * Whether the link stays on the site: false for `#` and for a link starting
     * with `http://`, `https://` or the protocol-relative `//` (case-insensitive),
     * true otherwise, an empty link included.
     */
    public function isInternal(): bool
    {
        return '#' !== $this->link && !preg_match('#^(?:https?:)?//#i', $this->link);
    }

    /**
     * Whether the node carries at least one of the classes; true when $classes is
     * empty.
     *
     * @param list<string>|string $classes One class or a list of classes.
     */
    public function hasClass(array|string $classes): bool
    {
        if ([] === $classes || '' === $classes) {
            return true;
        }

        if (!is_array($classes)) {
            $classes = [$classes];
        }

        $list = '' !== $this->class ? explode(' ', $this->class) : [];

        foreach ($list as $class) {
            if (in_array($class, array_map('strval', $classes), true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The HTML target value.
     *
     * @return string|null `_blank`, `_parent` or `_self` for the targets `blank`,
     *                     `parent` and `self`, null for any other target.
     */
    public function getAttrTarget(): ?string
    {
        if (in_array($this->target, ['blank', 'parent', 'self'], true)) {
            $target = '_' . $this->target;
        } else {
            $target = null;
        }
        return $target;
    }

    /**
     * Sets the route from the link: the link itself, or null when the link is `#`
     * or empty.
     */
    public function defRoute(): static
    {
        if ($this->link && '#' !== $this->link) {
            $this->route = $this->link;
        } else {
            $this->route = null;
        }
        return $this;
    }

    /**
     * The route, defined from the link first when it is null.
     *
     * @return string|null The route, null for a `#` or empty link.
     */
    public function getRoute(): ?string
    {
        // defined from the link when defRoute() was not called (this branch was unreachable)
        if (null === $this->route) {
            $this->defRoute();
        }
        return $this->route;
    }

    /**
     * Copies the anchor attributes into $attrs, replacing the keys of the same name.
     *
     * @param array<string, mixed> $attrs
     */
    public function toAnchorAttributes(array &$attrs): void
    {
        foreach ($this->anchorAttributes as $key => $value) {
            $attrs[$key] = $value;
        }
    }
}
