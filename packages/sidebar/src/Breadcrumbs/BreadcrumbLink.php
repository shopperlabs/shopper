<?php

declare(strict_types=1);

namespace Shopper\Sidebar\Breadcrumbs;

final readonly class BreadcrumbLink
{
    public string $url;

    public function __construct(
        public string $text,
        string $url,
        public ?string $icon = null,
        public bool $spa = true,
    ) {
        $this->url = UrlSanitizer::sanitize($url) ?? '#';
    }
}
