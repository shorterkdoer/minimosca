<?php
namespace Middlewares;

use Http\Request;
use Http\Response;

interface MiddlewareInterface {
    public function handle(Request $request, Response $response, callable $next);
}