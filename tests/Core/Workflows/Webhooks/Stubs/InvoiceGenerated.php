<?php

declare(strict_types=1);

namespace Tests\Core\Workflows\Webhooks\Stubs;

final readonly class InvoiceGenerated
{
    public function __construct(
        public string $number,
    ) {}
}
