<?php

namespace App\Core\Navigation;

final class NavItem
{
    /**
     * @param  string  $label  translation key
     * @param  string  $route  route name the item links to
     * @param  string  $icon  Lucide icon name
     * @param  list<string>  $permissions  user needs ANY of these
     * @param  string|null  $active  route-name pattern(s) that mark the item active, "|" separated
     */
    public function __construct(
        public readonly string $label,
        public readonly string $route,
        public readonly string $icon,
        public readonly array $permissions,
        public readonly ?string $active = null,
    ) {}

    public function isActive(): bool
    {
        $patterns = explode('|', $this->active ?? $this->route);

        return request()->routeIs(...$patterns);
    }
}
