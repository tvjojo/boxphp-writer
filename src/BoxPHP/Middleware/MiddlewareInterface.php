<?php

namespace BoxPHP\Middleware;

interface MiddlewareInterface
{
    public function handle(array $request, callable $next): mixed;
}
