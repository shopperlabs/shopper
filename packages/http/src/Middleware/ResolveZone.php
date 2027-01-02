<?php

declare(strict_types=1);

namespace Shopper\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Shopper\Http\Contracts\ZoneResolver;
use Shopper\Http\Support\Vary;
use Symfony\Component\HttpFoundation\Response;

final readonly class ResolveZone
{
    public function __construct(private ZoneResolver $resolver) {}

    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set('shopper_zone', $this->resolver->resolve($request));

        $response = $next($request);

        Vary::add($response, (string) config('shopper.http.zone.header', 'X-Shopper-Zone'));

        return $response;
    }
}
