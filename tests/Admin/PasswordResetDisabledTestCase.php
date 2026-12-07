<?php

declare(strict_types=1);

namespace Tests\Admin;

abstract class PasswordResetDisabledTestCase extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('shopper.auth.password_reset', false);
    }
}
