<?php

declare(strict_types=1);

namespace Shopper\Sidebar;

use Shopper\Sidebar\Contracts\Builder\Menu;

final class SidebarBuilder
{
    public function __construct(private readonly Menu $menu) {}

    public function add(Menu $menu): void
    {
        $this->menu->add($menu);
    }

    public function getMenu(): Menu
    {
        return $this->menu;
    }
}
