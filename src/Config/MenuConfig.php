<?php

declare(strict_types=1);

namespace JDZ\Menu\Config;

use JDZ\Menu\Contract\MenuConfigInterface;
use JDZ\Utils\Data;

/**
 * The menu settings over a Data bag: each getter reads one key (publicPath,
 * cacheThumbs, language, rootPath, requestUri, baseUrl). A missing or non-scalar
 * string setting reads as ''.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class MenuConfig extends Data implements MenuConfigInterface
{
    /**
     * The `publicPath` setting, '' when unset.
     */
    public function getPublicPath(): string
    {
        return $this->string('publicPath');
    }

    /**
     * The `cacheThumbs` setting as an int, 0 when unset.
     */
    public function getCacheThumbs(): int
    {
        return $this->getInt('cacheThumbs', 0);
    }

    /**
     * The `language` setting.
     *
     * @return string|null The language, null when unset or empty.
     */
    public function getLanguage(): ?string
    {
        $lang = $this->string('language');
        return '' !== $lang ? $lang : null;
    }

    /**
     * The `rootPath` setting, '' when unset.
     */
    public function getRootPath(): string
    {
        return $this->string('rootPath');
    }

    /**
     * The `requestUri` setting, '' when unset.
     */
    public function getRequestUri(): string
    {
        return $this->string('requestUri');
    }

    /**
     * The `baseUrl` setting, '' when unset.
     */
    public function getBaseUrl(): string
    {
        return $this->string('baseUrl');
    }

    /**
     * A setting as a string: a scalar is cast (an int was a TypeError on the
     * getters' return type, false read as ''), anything else is ''.
     */
    private function string(string $key): string
    {
        $value = $this->get($key);
        return is_scalar($value) ? (string) $value : '';
    }
}
