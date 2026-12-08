<?php

declare(strict_types=1);

namespace Tests\Admin;

use Tests\Admin\Security\Stubs\RestrictToOfficeNetwork;

abstract class OfficeNetworkTestCase extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['router']->aliasMiddleware('office-network', RestrictToOfficeNetwork::class);
        $app['config']->set('shopper.routes.middleware', ['office-network']);
    }
}
