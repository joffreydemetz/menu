<?php

declare(strict_types=1);

namespace JDZ\Menu\Contract;

use JDZ\Utils\DataInterface;

/**
 * The settings a menu reads. AbstractMenu uses the request URI and the base URL;
 * the other settings are not read by this package and are there for subclasses.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
interface MenuConfigInterface extends DataInterface
{
    /**
     * The public (web root) directory path. Not read by this package.
     */
    public function getPublicPath(): string;
    /**
     * The thumbnail cache setting, 0 when unset. Not read by this package.
     */
    public function getCacheThumbs(): int;
    /**
     * The language code. Not read by this package.
     *
     * @return string|null The language, null when none is set.
     */
    public function getLanguage(): ?string;
    /**
     * The application root directory path. Not read by this package.
     */
    public function getRootPath(): string;
    /**
     * The current request URI: AbstractMenu::setMenu() uses it as the active route
     * when $activeRoute is empty.
     */
    public function getRequestUri(): string;
    /**
     * The base URL put in front of the internal routes starting with `/` when a
     * menu renders them; '' for none.
     */
    public function getBaseUrl(): string;
}
