<?php

declare(strict_types=1);

namespace Tests\Admin\Security\Stubs;

use Closure;
use Illuminate\Http\Request;

final class RestrictToOfficeNetwork
{
    public function handle(Request $request, Closure $next): mixed
    {
        abort_unless($request->ip() === '127.0.0.1', 403);

        return $next($request);
    }
}
