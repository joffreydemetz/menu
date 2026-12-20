<?php

declare(strict_types=1);

namespace JDZ\Menu\Contract;

/**
 * A menu tree that builds itself from its items and renders as nested arrays for
 * a template.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
interface MenuTreeInterface
{
    /**
     * Builds the tree from the items and marks the active nodes.
     */
    public function setMenu(): static;
    /**
     * Renders the tree as nested arrays, one per top-level node, each with its
     * rendered children.
     *
     * @return list<array<string, mixed>>
     */
    public function toTemplate(): array;
}
