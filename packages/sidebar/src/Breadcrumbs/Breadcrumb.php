<?php

declare(strict_types=1);

namespace Shopper\Sidebar\Breadcrumbs;

final readonly class Breadcrumb
{
    public ?string $url;

    /**
     * @param  list<BreadcrumbLink>|null  $links
     */
    public function __construct(
        public string $text,
        ?string $url = null,
        public ?string $icon = null,
        public ?array $links = null,
        public bool $spa = true,
    ) {
        $this->url = UrlSanitizer::sanitize($url);
    }
}
