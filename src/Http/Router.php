<?php
namespace Http;

use Closure;

class Router {
    private $routes = [];
    private $middlewares = [];
    private $groupMiddleware = [];
    private $groupPrefix = '';

    public function get($path, $handler) {
        return $this->addRoute('GET', $path, $handler);
    }

    public function post($path, $handler) {
        return $this->addRoute('POST', $path, $handler);
    }

    public function put($path, $handler) {
        return $this->addRoute('PUT', $path, $handler);
    }

    public function delete($path, $handler) {
        return $this->addRoute('DELETE', $path, $handler);
    }

    public function resource($path, $controller) {
        $this->get($path, $controller . '@index');
        $this->get($path . '/create', $controller . '@create');
        $this->post($path, $controller . '@store');
        $this->get($path . '/{id}', $controller . '@show');
        $this->get($path . '/{id}/edit', $controller . '@edit');
        $this->put($path . '/{id}', $controller . '@update');
        $this->delete($path . '/{id}', $controller . '@destroy');
    }

    public function group($options, Closure $callback) {
        $previousPrefix = $this->groupPrefix;
        $previousMiddleware = $this->groupMiddleware;

        if (isset($options['prefix'])) {
            $this->groupPrefix = $previousPrefix . $options['prefix'];
        }
        if (isset($options['middleware'])) {
            $this->groupMiddleware = array_merge($previousMiddleware, (array)$options['middleware']);
        }

        $callback($this);

        $this->groupPrefix = $previousPrefix;
        $this->groupMiddleware = $previousMiddleware;
    }

    private function addRoute($methods, $path, $handler) {
        $methods = (array)$methods;
        $fullPath = $this->groupPrefix . $path;

        foreach ($methods as $method) {
            $this->routes[] = [
                'method' => $method,
                'path' => $fullPath,
                'handler' => $handler,
                'middleware' => $this->groupMiddleware
            ];
        }
        return $this;
    }

    public function middleware($middleware) {
        $this->middlewares[] = $middleware;
        return $this;
    }

    public function dispatch($method, $uri) {
        $request = new Request($method, $uri);
        $response = new Response();

        try {
            $route = $this->findRoute($method, $uri);
            if (!$route) {
                return $this->notFound($response);
            }

            $request->setRouteParams($route['params']);
            $middlewareStack = array_merge($this->middlewares, $route['middleware']);
            $handler = function ($request, $response) use ($route) {
                return $this->callHandler($route['handler'], $request, $response);
            };

            $result = $this->executeMiddlewareStack($middlewareStack, $request, $response, $handler);
            
            if ($result instanceof Response) {
                $result->send();
            } else {
                $response->setContent($result)->send();
            }

        } catch (\Exception $e) {
            $this->handleException($e, $response);
        }
    }

    private function findRoute($method, $uri) {
        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) continue;

            $pattern = $this->convertToRegex($route['path']);
            if (preg_match($pattern, $uri, $matches)) {
                $params = [];
                foreach ($matches as $key => $value) {
                    if (is_string($key)) $params[$key] = $value;
                }
                return [
                    'handler' => $route['handler'],
                    'params' => $params,
                    'middleware' => $route['middleware']
                ];
            }
        }
        return null;
    }

    private function convertToRegex($path) {
        $pattern = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '(?P<$1>[^/]+)', $path);
        return '#^' . $pattern . '$#';
    }

    private function executeMiddlewareStack($middlewares, $request, $response, $finalHandler) {
        if (empty($middlewares)) return $finalHandler($request, $response);

        $middleware = array_shift($middlewares);
        $next = function ($request, $response) use ($middlewares, $finalHandler) {
            return $this->executeMiddlewareStack($middlewares, $request, $response, $finalHandler);
        };

        $middlewareInstance = $this->resolveMiddleware($middleware);
        return $middlewareInstance->handle($request, $response, $next);
    }

    private function resolveMiddleware($middleware) {
        if (is_string($middleware)) return new $middleware();
        if (is_object($middleware)) return $middleware;
        throw new \Exception("Middleware no válido");
    }

    private function callHandler($handler, $request, $response) {
        if ($handler instanceof Closure) return $handler($request, $response);

        if (is_string($handler) && strpos($handler, '@') !== false) {
            list($controller, $method) = explode('@', $handler);
            $controller = "Controllers\\" . $controller;
            
            if (class_exists($controller)) {
                $controllerInstance = new $controller();
                if (method_exists($controllerInstance, $method)) {
                    return $controllerInstance->$method($request, $response);
                }
            }
        }
        throw new \Exception("Handler no válido");
    }

    private function notFound($response) {
        $response->setStatusCode(404)
                 ->setContent('Página no encontrada')
                 ->send();
    }

    private function handleException($e, $response) {
        error_log($e->getMessage());
        $response->setStatusCode(500)
                 ->setContent('Error interno del servidor')
                 ->send();
    }
}