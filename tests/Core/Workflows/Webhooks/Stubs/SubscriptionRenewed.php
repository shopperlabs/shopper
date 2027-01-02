<?php

declare(strict_types=1);

namespace Tests\Core\Workflows\Webhooks\Stubs;

final readonly class SubscriptionRenewed
{
    public function __construct(
        public string $plan,
    ) {}
}
