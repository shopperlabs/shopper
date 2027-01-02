<?php

declare(strict_types=1);

namespace Shopper\Sidebar\Domain\Events;

use Illuminate\Contracts\Container\Container;
use Shopper\Sidebar\SidebarManager;

final class FlushesSidebarCache
{
    public function __construct(
        private Container $container,
        private SidebarManager $manager
    ) {}

    public function handle(): void
    {
        $this->container->call([$this->manager, 'flush']);
    }
}
